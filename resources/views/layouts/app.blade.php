<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
        @fluxAppearance
        @stack('styles')
        
    </head>
    <body>
        <div class="fixed bottom-0 left-0 z-50 w-full bg-accent-foreground  ">
            <flux:navbar class="justify-center">
                <flux:navbar.item href="/" wire:navigate>Dashboard</flux:navbar.item>
                <flux:navbar.item href="/bee/word-smk" wire:navigate>Word Finder (SMK)</flux:navbar.item>
                <flux:navbar.item href="/bee/participant-smk" wire:navigate>Standing Score (SMK)</flux:navbar.item>
                <flux:navbar.item href="/bee/participant-smp" wire:navigate>Standing Score (SMP)</flux:navbar.item>
            </flux:navbar>
        </div>
        <div class="min-h-screen flex flex-col items-center pt-24 px-4">
            
            <div class="w-full max-w-3xl">
                <div wire:key="{{ request()->path() }}">
                    {{ $slot }}
                </dive
            </div>
        </div>
        @livewireScripts
        @fluxScripts
    </body>
</html>
