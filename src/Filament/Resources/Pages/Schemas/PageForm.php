<?php

namespace Celios\Core\Filament\Resources\Pages\Schemas;

use Celios\Core\Enums\PageType;
use Celios\Core\Filament\Helpers\SeoSchemaHelper;
use Celios\Core\Models\Page;
use Celios\Core\Services\ModuleManager;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label(fn () => __('fields.page_type'))
                    ->options(collect(PageType::cases())->mapWithKeys(fn (PageType $type) => [
                        $type->value => $type->label(),
                    ]))
                    ->default(PageType::STANDARD->value)
                    ->required()
                    ->visible(fn (string $operation) => $operation === 'create')
                    ->live()
                    ->disableOptionWhen(function (string $value, ?Page $record) {
                        if ($value === PageType::STANDARD->value) {
                            return false;
                        }

                        return Page::where('type', $value)
                            ->when($record?->exists, fn ($q) => $q->where('id', '!=', $record->id))
                            ->exists();
                    })
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        $typeVal = $state instanceof PageType ? $state->value : $state;
                        $pageType = PageType::tryFrom((string) $typeVal);

                        if ($pageType && $pageType->isSystem()) {
                            foreach ($pageType->standardSlugs() as $lang => $stdSlug) {
                                $set("slug.{$lang}", $stdSlug);
                            }
                            foreach ($pageType->defaultTitles() as $lang => $defTitle) {
                                if (empty($get("title.{$lang}"))) {
                                    $set("title.{$lang}", $defTitle);
                                }
                            }
                        }
                    }),

                Grid::make(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('parent_id')
                            ->label(fn () => __('fields.parent_page'))
                            ->placeholder(fn () => __('fields.root_level'))
                            ->searchable()
                            ->nullable()
                            ->hidden(function (?Page $record, callable $get): bool {
                                $pageType = $record ? $record->type : PageType::tryFrom((string) $get('type'));

                                return $pageType?->isSystem() ?? false;
                            })
                            ->options(function (?Page $record): array {
                                $excludedIds = [];
                                if ($record?->exists) {
                                    $excludedIds = self::descendantAndSelfIds($record);
                                }

                                return Page::query()
                                    ->standard()
                                    ->when($excludedIds !== [], fn ($q) => $q->whereNotIn('id', $excludedIds))
                                    ->orderBy('id')
                                    ->get()
                                    ->mapWithKeys(fn (Page $p): array => [
                                        $p->id => $p->displayTitle().' (/'.$p->getNestedSlug().')',
                                    ])
                                    ->all();
                            }),

                        Toggle::make('is_visible')
                            ->label(fn () => __('fields.visible_on_site'))
                            ->default(true)
                            ->inline(false),
                    ]),

                Grid::make(2)
                    ->columnSpanFull()
                    ->schema([
                        DateTimePicker::make('published_at')
                            ->label(fn () => __('fields.published_at'))
                            ->helperText(fn () => __('fields.published_at_helper'))
                            ->seconds(false)
                            ->nullable(),

                        DateTimePicker::make('unpublished_at')
                            ->label(fn () => __('fields.unpublished_at'))
                            ->helperText(fn () => __('fields.unpublished_at_helper'))
                            ->seconds(false)
                            ->nullable()
                            ->after('published_at'),
                    ]),

                Section::make(__('fields.translations'))
                    ->icon('heroicon-o-language')
                    ->columnSpanFull()
                    ->schema([
                        Tabs::make('translations_tabs')
                            ->tabs(
                                collect(active_locales())
                                    ->map(fn (string $label, string $lang) => self::getLocaleTab($lang, $label))
                                    ->values()
                                    ->all()
                            ),
                    ]),

                Builder::make('draft_content')
                    ->label(fn () => __('fields.page_content_blocks'))
                    ->blocks(ModuleManager::getAvailablePageBlocks())
                    ->cloneable()
                    ->collapsed()
                    ->blockIcons()
                    ->blockPickerColumns(['default' => 1, 'sm' => 2, 'lg' => 3])
                    ->columnSpanFull(),

                SeoSchemaHelper::make(
                    fallbackTitleField: 'title',
                    directory: 'seo/pages',
                ),
            ]);
    }

    protected static function getLocaleTab(string $lang, string $label): Tabs\Tab
    {
        return Tabs\Tab::make(strtoupper($lang)." ({$label})")
            ->id($lang)
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextInput::make("title.{$lang}")
                            ->label(__('fields.title').' ('.strtoupper($lang).')')
                            ->required($lang === config('locales.default', 'sr'))
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, callable $get, ?Page $record, string $operation) use ($lang) {
                                $pageType = $record ? $record->type : PageType::tryFrom((string) $get('type'));
                                if ($operation === 'create' && (! $pageType || ! $pageType->isSystem())) {
                                    $set("slug.{$lang}", str($state)->slug());
                                }
                            }),

                        TextInput::make("slug.{$lang}")
                            ->label(__('fields.url_slug').' ('.strtoupper($lang).')')
                            ->required($lang === config('locales.default', 'sr'))
                            ->disabled(function (?Page $record, callable $get) {
                                $pageType = $record ? $record->type : PageType::tryFrom((string) $get('type'));

                                return $pageType?->isSystem() ?? false;
                            })
                            ->dehydrated()
                            ->unique(
                                table: 'pages',
                                column: "slug->{$lang}",
                                ignoreRecord: true,
                                modifyRuleUsing: fn ($rule, callable $get) => $rule
                                    ->whereNull('deleted_at')
                                    ->where('parent_id', $get('parent_id') ?: null),
                            )
                            ->helperText(function (?Page $record, callable $get) {
                                $pageType = $record ? $record->type : PageType::tryFrom((string) $get('type'));
                                if ($pageType && $pageType->isSystem()) {
                                    return __('fields.system_page_slug_locked');
                                }

                                return __('fields.slug_helper');
                            }),
                    ]),
            ]);
    }

    /**
     * Collect this page's ID and all descendant page IDs to prevent circular parent selection.
     *
     * @return array<int, int>
     */
    protected static function descendantAndSelfIds(Page $page): array
    {
        $ids = [(int) $page->getKey()];
        $frontier = [(int) $page->getKey()];

        while ($frontier !== [] && count($ids) < 500) {
            $childIds = Page::withTrashed()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $frontier = [];
            foreach ($childIds as $cid) {
                if (! in_array($cid, $ids, true)) {
                    $ids[] = $cid;
                    $frontier[] = $cid;
                }
            }
        }

        return $ids;
    }
}
