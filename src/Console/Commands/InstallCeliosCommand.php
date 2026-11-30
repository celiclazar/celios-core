<?php

namespace Celios\Core\Console\Commands;

use Celios\Core\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class InstallCeliosCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'celios:install
                            {--force : Overwrite existing configuration and theme files}
                            {--migrate : Automatically run migrations without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install Celios CMS core configuration, admin theme, migrations, and superadmin setup';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->components->info('Installing Celios CMS Core Platform...');
        $failed = false;

        // 1. Publish Configuration
        $configOk = false;
        $this->components->task('Publishing Celios configuration', function () use (&$configOk) {
            $configOk = $this->callSilent('vendor:publish', [
                '--tag' => 'celios-config',
                '--force' => (bool) $this->option('force'),
            ]) === Command::SUCCESS;

            return $configOk;
        });
        if (! $configOk) {
            $failed = true;
        }

        // 2. Publish Admin & Frontend Theme CSS stubs and generate Celios entry points
        $assetsOk = false;
        $this->components->task('Publishing Celios CSS stubs & generating asset entry points', function () use (&$assetsOk) {
            $pub = $this->callSilent('vendor:publish', [
                '--tag' => 'celios-theme',
                '--force' => (bool) $this->option('force'),
            ]);
            $assets = $this->callSilent('celios:assets', [
                '--no-build' => true,
            ]);
            $assetsOk = ($pub === Command::SUCCESS) && ($assets === Command::SUCCESS);

            return $assetsOk;
        });
        if (! $assetsOk) {
            $failed = true;
        }

        // 3. Storage Symlink
        $this->components->task('Ensuring storage symlink exists', function () {
            return $this->callSilent('storage:link') === Command::SUCCESS;
        });

        // 4. Run Migrations (only when explicitly requested via --migrate or interactively confirmed)
        $shouldMigrate = (bool) $this->option('migrate')
            || ($this->input->isInteractive() && $this->confirm('Would you like to run database migrations now?', true));

        if ($shouldMigrate) {
            $migrateOk = false;
            $this->components->task('Running migrations', function () use (&$migrateOk) {
                $migrateOk = $this->call('migrate', ['--force' => true]) === Command::SUCCESS;

                return $migrateOk;
            });

            if (! $migrateOk) {
                $this->components->error('Database migrations failed. Aborting installation.');

                return Command::FAILURE;
            }

            // Ensure core roles exist without clobbering customized permissions
            $this->components->task('Verifying system roles', function () {
                $this->seedDefaultRoles();

                return true;
            });
        }

        // 5. Create Superadmin User
        if ($this->input->isInteractive()) {
            if ($this->confirm('Would you like to create a Superadmin user now?', true)) {
                $this->createSuperAdminUser();
            }
        }

        if ($failed) {
            $this->newLine();
            $this->components->error('Celios CMS installation finished with errors. Please review the output above.');

            return Command::FAILURE;
        }

        $this->newLine();
        $this->components->info('Celios CMS installation complete! Access your admin panel at: '.url('/admin'));

        return Command::SUCCESS;
    }

    /**
     * Seed default system roles safely without overwriting existing customized role permissions.
     */
    protected function seedDefaultRoles(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'panel_user', 'guard_name' => 'web']);

        if (Schema::hasTable('permissions')) {
            $panelPermName = (string) config('celios.panel_access_permission', 'Access:AdminPanel');
            if ($panelPermName !== '') {
                Permission::firstOrCreate(['name' => $panelPermName, 'guard_name' => 'web']);
            }

            // Only seed default permissions when the admin role was newly created (never wipe custom permissions)
            if ($admin->wasRecentlyCreated) {
                $restricted = [
                    'ViewAny:Role', 'View:Role', 'Create:Role', 'Update:Role', 'Delete:Role', 'DeleteAny:Role',
                    'View:BackupManager', 'View:ManageModules',
                ];
                $permissions = Permission::query()
                    ->where('guard_name', 'web')
                    ->whereNotIn('name', $restricted)
                    ->get();

                if ($permissions->isNotEmpty()) {
                    $admin->syncPermissions($permissions);
                }
            }
        }
    }

    /**
     * Prompt and create a Superadmin user (never silently overwrite an existing user).
     */
    protected function createSuperAdminUser(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('roles')) {
            $this->components->warn('Database tables not ready yet. Please run php artisan migrate first.');

            return;
        }

        $name = trim((string) $this->ask('Superadmin Name', 'Admin'));
        $email = strtolower(trim((string) $this->ask('Superadmin Email', 'admin@example.com')));
        $username = trim((string) $this->ask('Superadmin Username', 'superadmin'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('Invalid email address. Superadmin creation skipped.');

            return;
        }

        // Resolve user model
        $userModel = config('auth.providers.users.model', User::class);

        $existingUser = $userModel::where('email', $email)->first();
        if ($existingUser !== null) {
            if (! $this->confirm("A user with email [{$email}] already exists. Promote to super_admin and reset their password?", false)) {
                $this->components->warn('Existing user left untouched.');

                return;
            }
        }

        $password = (string) $this->secret('Superadmin Password (min. 8 characters)');

        if (strlen($password) < 8) {
            $this->components->error('Password must be at least 8 characters. Superadmin creation skipped.');

            return;
        }

        /** @var User $user */
        $user = $existingUser ?? new $userModel;
        $user->email = $email;
        $user->name = $name;
        $user->username = $username;
        $user->password = Hash::make($password);
        $user->status = 'active';
        $user->save();

        // Assign super_admin role
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        if (! $user->hasRole('super_admin')) {
            $user->assignRole($role);
        }

        $this->components->info("Superadmin user [{$email}] configured successfully!");
    }
}
