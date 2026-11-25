<?php

namespace Celios\Core\Filament\Blocks;

use Celios\Core\Filament\Helpers\BlockLabelHelper;
use Celios\Core\Filament\Helpers\TranslatableTabs;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;

class AuthorBioBlock
{
    public static function make(): Block
    {
        return Block::make('author_bio')
            ->label(fn (?array $state) => BlockLabelHelper::make(__('blocks.author_bio_title') ?? 'Author Bio & Story', $state, ['author_name', 'section_heading', 'author_role']))
            ->icon('heroicon-o-user')
            ->schema([
                TextInput::make('photo_url')
                    ->label('Author Photo URL')
                    ->placeholder('https://example.com/images/author.jpg')
                    ->url(),

                TextInput::make('author_name')
                    ->label('Author Name')
                    ->placeholder('Jane Doe')
                    ->required(),

                TextInput::make('author_role')
                    ->label('Role / Title')
                    ->placeholder('Lead Engineer'),

                TextInput::make('author_location')
                    ->label('Location')
                    ->placeholder('Remote'),

                TextInput::make('author_email')
                    ->label('Email Address')
                    ->email()
                    ->placeholder('author@example.com'),

                TextInput::make('github_url')
                    ->label('GitHub Profile URL')
                    ->placeholder('https://github.com/...'),

                TextInput::make('linkedin_url')
                    ->label('LinkedIn Profile URL')
                    ->placeholder('https://linkedin.com/in/...'),

                TextInput::make('twitter_url')
                    ->label('X / Twitter Profile URL')
                    ->placeholder('https://x.com/...'),

                TextInput::make('tech_stack')
                    ->label('Technology Stack (comma-separated)')
                    ->placeholder('Laravel, Filament, Tailwind CSS, Alpine.js'),

                Tabs::make(fn () => __('blocks.translations'))
                    ->tabs(
                        TranslatableTabs::make(fn ($lang) => [
                            TextInput::make("section_tag.{$lang}")
                                ->label('Section Tag ('.strtoupper($lang).')'),

                            TextInput::make("section_heading.{$lang}")
                                ->label('Section Heading ('.strtoupper($lang).')')
                                ->required($lang === default_locale()),

                            Textarea::make("story_paragraph_1.{$lang}")
                                ->label('Bio Paragraph 1 ('.strtoupper($lang).')')
                                ->rows(3),

                            Textarea::make("story_paragraph_2.{$lang}")
                                ->label('Bio Paragraph 2 ('.strtoupper($lang).')')
                                ->rows(3),
                        ])
                    ),
            ]);
    }
}
