<?php

namespace Celios\Core\Filament\Blocks;

use Celios\Core\Filament\Helpers\BlockLabelHelper;
use Celios\Core\Filament\Helpers\TranslatableTabs;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;

class InteractiveShowcaseBlock
{
    public static function make(): Block
    {
        return Block::make('interactive_showcase')
            ->label(fn (?array $state) => BlockLabelHelper::make(__('blocks.interactive_showcase_title') ?? 'Interactive Layout Showcase', $state, ['section_title', 'section_tag']))
            ->icon('heroicon-o-cursor-arrow-rays')
            ->schema([
                Tabs::make(fn () => __('blocks.translations'))
                    ->tabs(
                        TranslatableTabs::make(fn ($lang) => [
                            TextInput::make("section_title.{$lang}")
                                ->label('Section Title ('.strtoupper($lang).')')
                                ->required($lang === default_locale())
                                ->default($lang === 'sr'
                                    ? 'Sve što ti treba da vodiš sajt iz dana u dan.'
                                    : 'Everything you need to run your site day to day.'),
                        ])
                    ),

                Repeater::make('tabs')
                    ->label('Bento kartice mogućnosti (5 preporučeno)')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('span')
                                ->label('Širina kartice u mreži')
                                ->options([
                                    3 => 'Polovina (3 / 6 kolona)',
                                    2 => 'Trećina (2 / 6 kolona)',
                                    6 => 'Puna širina (6 / 6 kolona)',
                                ])
                                ->default(3),

                            Select::make('preview_type')
                                ->label('Tip pregleda u kartici')
                                ->options([
                                    'rows' => 'Lista redova (Label + Status)',
                                    'document' => 'Dokument mockup (Naslov + linije)',
                                ])
                                ->default('rows'),
                        ]),

                        Tabs::make('tab_translations')
                            ->tabs(
                                TranslatableTabs::make(fn ($lang) => [
                                    TextInput::make("title.{$lang}")->label('Naslov kartice ('.strtoupper($lang).')'),
                                    Textarea::make("text.{$lang}")->label('Kratak opis ('.strtoupper($lang).')')->rows(2),
                                    TextInput::make("preview_heading.{$lang}")->label('Naslov dokumenta u pregledu ('.strtoupper($lang).')'),
                                ])
                            ),

                        Repeater::make('rows')
                            ->label('Redovi u pregledu')
                            ->schema([
                                Tabs::make('row_translations')
                                    ->tabs(
                                        TranslatableTabs::make(fn ($lang) => [
                                            TextInput::make("label.{$lang}")->label('Leva kolona ('.strtoupper($lang).')'),
                                            TextInput::make("meta.{$lang}")->label('Desna kolona / status ('.strtoupper($lang).')'),
                                        ])
                                    ),
                            ])
                            ->collapsible()
                            ->defaultItems(0),
                    ])
                    ->collapsible()
                    ->defaultItems(0),
            ]);
    }
}
