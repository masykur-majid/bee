<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body>
        <div class="fixed top-0 left-0 z-50 w-full bg-white border-b-2 border-b-amber-400 ">
            <flux:navbar class="justify-center">
                <flux:navbar.item href="/bee/word-smk" wire:navigate>Word Finder (SMK)</flux:navbar.item>
                 <flux:navbar.item href="/bee/word-smp" wire:navigate>Word Finder (SMP)</flux:navbar.item>
                <flux:navbar.item href="/bee/participant-smk" wire:navigate>Standing Score (SMK)</flux:navbar.item>
                <flux:navbar.item href="/bee/participant-smp" wire:navigate>Standing Score (SMP)</flux:navbar.item>
            </flux:navbar>
        </div>
        <div class="min-h-screen bg-gray-50 flex flex-col items-center pt-24 px-4">
            
            <div class="w-full max-w-2xl">
                <div wire:key="{{ request()->path() }}">
                    {{ $slot }}
                </dive
            </div>
        </div>
        @livewireScripts
    </body>
</html>
