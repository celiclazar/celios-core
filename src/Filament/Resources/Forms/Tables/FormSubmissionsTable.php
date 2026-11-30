<?php

namespace Celios\Core\Filament\Resources\Forms\Tables;

use Celios\Core\Models\Form;
use Celios\Core\Models\FormSubmission;
use Celios\Core\Services\ModuleRegistry;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class FormSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('form.title')
                    ->label(__('forms.form_single'))
                    ->state(fn (FormSubmission $record): string => $record->form
                        ? $record->form->displayTitle()
                        : '-'
                    )
                    ->badge()
                    ->color('info')
                    ->searchable(),

                TextColumn::make('summary')
                    ->label(__('forms.submission_details'))
                    ->state(function (FormSubmission $record): string {
                        $data = $record->data ?? [];
                        $snippets = [];
                        foreach ($data as $key => $val) {
                            if (is_array($val)) {
                                $val = implode(', ', $val);
                            }
                            $snippets[] = str($key)->headline().': '.str($val)->limit(30);
                            if (count($snippets) >= 2) {
                                break;
                            }
                        }

                        return ! empty($snippets) ? implode(' | ', $snippets) : '-';
                    })
                    ->wrap()
                    ->limit(80),

                IconColumn::make('has_files')
                    ->label(__('forms.files_attached'))
                    ->state(fn (FormSubmission $record): bool => ! empty($record->files))
                    ->boolean()
                    ->trueIcon('heroicon-o-paper-clip')
                    ->falseIcon('')
                    ->alignCenter(),

                ...ModuleRegistry::resolveFormSubmissionTableColumns(),

                IconColumn::make('is_read')
                    ->label(__('forms.status'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-envelope')
                    ->trueColor('success')
                    ->falseColor('warning')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(__('forms.submitted_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('form_id')
                    ->label(__('forms.form_single'))
                    ->options(function () {
                        $locale = app()->getLocale();
                        $user = auth()->user();

                        return Form::query()
                            ->get()
                            ->filter(fn (Form $f) => $user ? $f->canUserViewSubmissions($user) : true)
                            ->mapWithKeys(fn (Form $f) => [
                                $f->id => $f->getTranslation('title', $locale, true) ?: $f->slug,
                            ])
                            ->all();
                    })
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('is_read')
                    ->label(__('forms.status'))
                    ->placeholder(__('fields.all') ?? 'All')
                    ->trueLabel(__('forms.read'))
                    ->falseLabel(__('forms.unread')),
            ])
            ->recordActions([
                ViewAction::make()
                    ->after(function (FormSubmission $record) {
                        if (! $record->is_read) {
                            $record->update(['is_read' => true]);
                        }
                    }),

                ...ModuleRegistry::resolveFormSubmissionTableActions(),

                Action::make('toggle_read')
                    ->label(fn (FormSubmission $record) => $record->is_read ? __('forms.mark_as_unread') : __('forms.mark_as_read'))
                    ->icon(fn (FormSubmission $record) => $record->is_read ? 'heroicon-o-envelope' : 'heroicon-o-check-circle')
                    ->color(fn (FormSubmission $record) => $record->is_read ? 'warning' : 'success')
                    ->authorize('update')
                    ->action(fn (FormSubmission $record) => $record->update(['is_read' => ! $record->is_read])),

                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('mark_as_read')
                        ->label(__('forms.mark_as_read'))
                        ->icon('heroicon-o-check-circle')
                        ->authorizeIndividualRecords('update')
                        ->action(fn (Collection $records) => $records->each->update(['is_read' => true])),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
