<?php

namespace App\Filament\Resources\BeeTheWord\WordBenches\Schemas;

use App\Services\FreeDictionaryService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class WordBenchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('word')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(100)
                    ->suffixAction(
                        Action::make('autofill')
                            ->label('Autofill')
                            ->icon('heroicon-m-sparkles')
                            ->color('warning')
                            ->action(function (Get $get, Set $set, FreeDictionaryService $dictionary) {
                                $word = trim((string) $get('word'));

                                if ($word === '') {
                                    Notification::make()
                                        ->title('Enter a word first')
                                        ->warning()
                                        ->send();

                                    return;
                                }

                                $data = $dictionary->lookup($word, fresh: true);

                                if (! $data) {
                                    Notification::make()
                                        ->title("No dictionary entry found for \"{$word}\"")
                                        ->body('You can still fill in the definition and record your voice manually.')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                if (filled($data['part_of_speech'])) {
                                    $set('part_of_speech', $data['part_of_speech']);
                                }
                                if (filled($data['definition'])) {
                                    $set('definition', $data['definition']);
                                }
                                if (filled($data['example_sentence'])) {
                                    $set('example_sentence', $data['example_sentence']);
                                }
                                if (filled($data['audio_url'])) {
                                    $set('audio_url', $data['audio_url']);
                                }
                                if (filled($data['syllables'])) {
                                    $set('syllables', $data['syllables']);
                                }
                                if (filled($data['origin'])) {
                                    $set('origin', $data['origin']);
                                }

                                Notification::make()
                                    ->title("Autofilled \"{$word}\"")
                                    ->success()
                                    ->send();
                            })
                    ),

                Select::make('difficulty')
                    ->options([
                        'beginner' => 'Beginner',
                        'intermediate' => 'Intermediate',
                        'advanced' => 'Advanced',
                    ])
                    ->required()
                    ->default('beginner'),

                TextInput::make('part_of_speech'),

                Textarea::make('definition')
                    ->columnSpanFull(),

                Textarea::make('example_sentence')
                    ->columnSpanFull(),

                // Pop-Brutalist Voice Recorder (handles TemporaryUploadedFile directly)
                ViewField::make('audio_path')
                    ->label('Voice Pronunciation Recorder')
                    ->view('wordbench.voice-recorder')
                    ->dehydrated(true)
                    ->dehydrateStateUsing(function ($state) {
                        if ($state instanceof TemporaryUploadedFile) {
                            $filename = $state->getClientOriginalName();
                            $state->storeAs('', $filename, 'audio');

                            return $filename;
                        }

                        return is_string($state) && filled($state) ? $state : null;
                    })
                    ->columnSpanFull(),

                TextInput::make('audio_uri')
                    ->label('Fallback Dictionary Audio URL')
                    ->url(),

                TextInput::make('syllables')
                    ->label('Phonetics / Syllables'),

                Textarea::make('origin')
                    ->columnSpanFull(),
            ]);
    }
}