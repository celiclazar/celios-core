<?php

namespace Celios\Core\Filament\Resources\Redirects\Schemas;

use Celios\Core\Models\Redirect;
use Celios\Core\Services\Redirects\RedirectService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('redirects.section_title'))
                    ->description(fn () => __('redirects.section_description'))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('source_path')
                                    ->label(fn () => __('redirects.source_path'))
                                    ->helperText(fn () => __('redirects.source_path_helper'))
                                    ->placeholder('/old-page')
                                    ->required()
                                    ->maxLength(500)
                                    ->dehydrateStateUsing(fn (?string $state): string => Redirect::normalizeSourcePath($state))
                                    ->rule(function (?Redirect $record): \Closure {
                                        return function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                                            $normalized = Redirect::normalizeSourcePath(is_string($value) ? $value : null);

                                            if ($normalized === '') {
                                                $fail(__('redirects.error_invalid_source'));

                                                return;
                                            }

                                            if (Redirect::isReservedSourcePath($normalized)) {
                                                $fail(__('redirects.error_reserved_source'));

                                                return;
                                            }

                                            $exists = Redirect::query()
                                                ->where('source_path', $normalized)
                                                ->when($record?->exists, fn ($q) => $q->where('id', '!=', $record->id))
                                                ->exists();

                                            if ($exists) {
                                                $fail(__('redirects.error_duplicate_source'));
                                            }
                                        };
                                    }),

                                Select::make('status_code')
                                    ->label(fn () => __('redirects.status_code'))
                                    ->options(fn (): array => [
                                        Redirect::STATUS_PERMANENT => __('redirects.status_301'),
                                        Redirect::STATUS_TEMPORARY => __('redirects.status_302'),
                                        Redirect::STATUS_GONE => __('redirects.status_410'),
                                    ])
                                    ->default(Redirect::STATUS_PERMANENT)
                                    ->required()
                                    ->native(false)
                                    ->live(),
                            ]),

                        TextInput::make('target_url')
                            ->label(fn () => __('redirects.target_url'))
                            ->helperText(fn () => __('redirects.target_url_helper'))
                            ->placeholder('/new-page')
                            ->maxLength(2048)
                            ->hidden(fn (callable $get): bool => (int) $get('status_code') === Redirect::STATUS_GONE)
                            ->required(fn (callable $get): bool => (int) $get('status_code') !== Redirect::STATUS_GONE)
                            ->rule(function (callable $get, ?Redirect $record): \Closure {
                                return function (string $attribute, mixed $value, \Closure $fail) use ($get, $record): void {
                                    $statusCode = (int) ($get('status_code') ?: Redirect::STATUS_PERMANENT);
                                    if ($statusCode === Redirect::STATUS_GONE) {
                                        return;
                                    }

                                    $sourcePath = is_string($get('source_path')) ? $get('source_path') : '';
                                    $targetUrl = is_string($value) ? $value : null;

                                    $error = app(RedirectService::class)->validateRule(
                                        sourcePath: $sourcePath,
                                        targetUrl: $targetUrl,
                                        statusCode: $statusCode,
                                        ignoreId: $record?->exists ? (int) $record->id : null,
                                    );

                                    if ($error !== null) {
                                        $fail($error);
                                    }
                                };
                            }),

                        Grid::make(2)
                            ->schema([
                                Toggle::make('is_active')
                                    ->label(fn () => __('redirects.is_active'))
                                    ->helperText(fn () => __('redirects.is_active_helper'))
                                    ->default(true)
                                    ->inline(false),

                                Toggle::make('is_automatic')
                                    ->label(fn () => __('redirects.is_automatic'))
                                    ->helperText(fn () => __('redirects.is_automatic_helper'))
                                    ->default(false)
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->inline(false),
                            ]),
                    ]),
            ]);
    }
}
