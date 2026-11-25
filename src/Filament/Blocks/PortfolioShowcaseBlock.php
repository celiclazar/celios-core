<?php

namespace Celios\Core\Filament\Blocks;

use Celios\Core\Filament\Helpers\BlockLabelHelper;
use Celios\Core\Filament\Helpers\TranslatableTabs;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;

class PortfolioShowcaseBlock
{
    public static function make(): Block
    {
        return Block::make('portfolio_showcase')
            ->label(fn (?array $state) => BlockLabelHelper::withCount(__('blocks.portfolio_showcase_title') ?? 'Portfolio Showcase', $state, 'projects', 'projekat', 'projekata'))
            ->icon('heroicon-o-briefcase')
            ->schema([
                Tabs::make(fn () => __('blocks.translations'))
                    ->tabs(
                        TranslatableTabs::make(fn ($lang) => [
                            TextInput::make("section_tag.{$lang}")
                                ->label('Section Tag ('.strtoupper($lang).')'),

                            TextInput::make("section_title.{$lang}")
                                ->label('Section Title ('.strtoupper($lang).')')
                                ->required($lang === default_locale()),

                            Textarea::make("section_desc.{$lang}")
                                ->label('Section Description ('.strtoupper($lang).')')
                                ->rows(2),

                            TextInput::make("count_label.{$lang}")
                                ->label('Project Count Badge ('.strtoupper($lang).')'),
                        ])
                    ),

                Repeater::make('projects')
                    ->label('Portfolio Projects')
                    ->schema([
                        TextInput::make('image_url')
                            ->label('Project Image URL')
                            ->placeholder('https://example.com/images/project.jpg')
                            ->url(),

                        TextInput::make('client_year')
                            ->label('Client & Year')
                            ->placeholder('Acme Corp • 2026'),

                        TextInput::make('category')
                            ->label('Category')
                            ->placeholder('Architecture'),

                        TextInput::make('languages_badge')
                            ->label('Languages Badge')
                            ->placeholder('EN / SR'),

                        Tabs::make(fn () => __('blocks.translations'))
                            ->tabs(
                                TranslatableTabs::make(fn ($lang) => [
                                    TextInput::make("title.{$lang}")
                                        ->label('Project Title ('.strtoupper($lang).')')
                                        ->required($lang === default_locale()),

                                    Textarea::make("description.{$lang}")
                                        ->label('Short Description ('.strtoupper($lang).')')
                                        ->rows(2),

                                    TextInput::make("case_study_note.{$lang}")
                                        ->label('Case Study Note ('.strtoupper($lang).')'),
                                ])
                            ),

                        TextInput::make('project_url')
                            ->label('Project / Case Study URL')
                            ->placeholder('/en/case-study'),

                        TextInput::make('tags')
                            ->label('Tags (comma-separated)')
                            ->placeholder('Laravel, Filament, Tailwind CSS'),
                    ])
                    ->collapsible()
                    ->defaultItems(1),
            ]);
    }
}
