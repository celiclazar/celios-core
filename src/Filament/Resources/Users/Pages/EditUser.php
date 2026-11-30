<?php

namespace Celios\Core\Filament\Resources\Users\Pages;

use Celios\Core\Filament\Resources\Users\UserResource;
use Celios\Core\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected bool $passwordWasUpdated = false;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label(fn () => __('actions.delete')),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var User $record */
        $record = $this->getRecord();
        $isSelf = (int) $record->getKey() === (int) auth()->id();

        if ($isSelf && array_key_exists('status', $data) && ! $data['status']) {
            $data['status'] = true;
        }

        $this->passwordWasUpdated = ! empty($data['password']);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var User $record */
        $record = $this->getRecord();

        if ($this->passwordWasUpdated || ! $record->isActive()) {
            $record->tokens()->delete();
        }
    }
}
