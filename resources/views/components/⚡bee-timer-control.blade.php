<?php

use App\Events\SpellingTimer;
use App\Livewire\BeeParticipantController;
use Livewire\Component;

new class extends BeeParticipantController
{
    public int $duration = 60; 


    
};
?>

<div class="flex-1 w-full p-6 h-full bg-base-100 shadow-xl rounded-xl space-y-6 border border-slate-300 text-center justify-center mb-4">
    <h2 class="text-2xl font-black text-center tracking-wide">TIMER CONTROLS</h2>
    <div class="space-y-5">
    <!-- Preset Duration Selection -->
    <div class="flex justify-center gap-2">
        <x-button label="3s" wire:click="setDuration(3)" class="btn-md {{ $duration === 3 ? 'btn-primary' : '' }}" />
        <x-button label="45s" wire:click="setDuration(45)" class="btn-md {{ $duration === 45 ? 'btn-primary' : '' }}" />
        <x-button label="60s" wire:click="setDuration(60)" class="btn-md {{ $duration === 60 ? 'btn-primary' : '' }}" />
    </div>

    <!-- Main Action Buttons -->
    <div class="grid grid-cols-3 gap-2">
        <x-button wire:click="startTimer" class="btn-success btn-md" icon="fas.play" />
        <x-button wire:click="pauseTimer" class="btn-warning btn-md" icon="fas.pause" />
        <x-button wire:click="resetTimer" class="btn-error btn-md" icon="fas.refresh" />
    </div>
    </div>
</div>