<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches\Tables;

use App\Filament\Imports\WordBenchImporter;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class WordBenchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->columns([
                TextColumn::make('word')
                    ->searchable(),
                TextColumn::make('difficulty')
                    ->searchable(),
                TextColumn::make('part_of_speech')
                    ->searchable(),
                TextColumn::make('audio_path')
                    ->label('Audio')
                    ->alignCenter()
                    ->disabledClick()
                    ->formatStateUsing(function (?string $state, $record): HtmlString {
                        $word = e($record->word);
                        $url = e($record->playable_audio_url ?? '');
                        $hasLocal = filled($state);
                        $hasAudio = filled($url);

                        $badgeClass = $hasLocal
                            ? 'bg-success-50 text-success-700 ring-success-600/20 hover:bg-success-100 dark:bg-success-950 dark:text-success-400'
                            : ($hasAudio
                                ? 'bg-primary-50 text-primary-700 ring-primary-600/20 hover:bg-primary-100 dark:bg-primary-950 dark:text-primary-400'
                                : 'bg-gray-50 text-gray-600 ring-gray-500/20 hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-400');

                        $title = $hasLocal ? 'Local server audio' : ($hasAudio ? 'External audio URL' : 'TTS fallback');
                        $label = $hasLocal ? 'Local' : ($hasAudio ? 'Stream' : 'TTS');

                        return new HtmlString(<<<HTML
                            <button
                                type="button"
                                x-data="{ playing: false }"
                                x-on:click.prevent.stop="
                                    playing = true;
                                    const playTts = () => {
                                        if ('speechSynthesis' in window) {
                                            window.speechSynthesis.cancel();
                                            const u = new SpeechSynthesisUtterance('{$word}');
                                            u.lang = 'en-US';
                                            u.onend = () => playing = false;
                                            u.onerror = () => playing = false;
                                            window.speechSynthesis.speak(u);
                                        } else {
                                            playing = false;
                                        }
                                    };
                                    if ('{$url}') {
                                        const audio = new Audio('{$url}');
                                        audio.onended = () => playing = false;
                                        audio.onerror = () => playTts();
                                        audio.play().catch(() => playTts());
                                    } else {
                                        playTts();
                                    }
                                "
                                class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset transition {$badgeClass}"
                                title="{$title}"
                            >
                                <span x-text="playing ? '🔊' : '▶️'"></span>
                                <span>{$label}</span>
                            </button>
                        HTML);
                    }),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->headerActions([
                 
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
