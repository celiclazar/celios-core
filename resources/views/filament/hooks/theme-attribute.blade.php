@php
    $rawAdminTheme = (string) setting('admin_theme', \Celios\Core\Support\Themes\ThemePaletteRegistry::DEFAULT_THEME);
    $adminTheme = preg_replace('/[^a-zA-Z0-9_-]/', '', $rawAdminTheme) ?: \Celios\Core\Support\Themes\ThemePaletteRegistry::DEFAULT_THEME;
    $registry = app(\Celios\Core\Support\Themes\ThemePaletteRegistry::class);
    $isDarkDefault = $registry->isAdminDarkDefault($adminTheme);
    $isForceDark = $registry->isAdminForceDark($adminTheme);
@endphp
<script @nonce>
    const adminTheme = '{{ $adminTheme }}';
    const isForceDark = @json($isForceDark);
    const isDarkDefault = @json($isDarkDefault);

    document.documentElement.setAttribute('data-admin-theme', adminTheme);
    if (isForceDark) {
        document.documentElement.classList.add('dark');
        document.documentElement.style.colorScheme = 'dark';
        try { localStorage.setItem('theme', 'dark'); } catch (e) {}
    } else if (isDarkDefault) {
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            document.documentElement.classList.remove('dark');
            document.documentElement.style.colorScheme = 'light';
        } else {
            document.documentElement.classList.add('dark');
            document.documentElement.style.colorScheme = 'dark';
            try { localStorage.setItem('theme', 'dark'); } catch (e) {}
        }
    } else {
        document.documentElement.classList.remove('dark');
        document.documentElement.style.colorScheme = 'light';
        try { localStorage.setItem('theme', 'light'); } catch (e) {}
    }
</script>
