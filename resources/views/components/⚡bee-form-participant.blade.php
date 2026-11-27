<?php

use App\Livewire\BeeParticipantController;

new class extends BeeParticipantController
{
    //
};
?>

<div'>
<div class=" bg-base-100 rounded-2xl shadow-xl py-5 px-5 mb-10">
    <x-dropdown>
    {{-- This slot triggers the dropdown when clicked --}}
    <x-slot:trigger>
        <x-button icon="o-ellipsis-vertical" class="btn-ghost btn-sm" />
    </x-slot:trigger>

    {{-- The menu items shown inside the dropdown --}}
    <x-menu-item title="Edit" wire:click="edit" />
    <x-menu-item title="Share" wire:click="share" />
    <x-menu-item title="Delete" wire:click="delete" class="text-error" />
</x-dropdown>
    <x-header title='Add Participant' size="text-xl" icon="fas.users" icon-classes="bg-warning rounded-full p-1 w-8 h-8"  class="!mb-3" separator />
    <x-form wire:submit.prevent='addParticipant()'>
        <x-input label="Participant Name" wire:model='name' class="input input-warning" />
        <x-group 
            label="Choose Group" 
            wire:model.live='selectedLevel'
            :options="$educationLevel"
            class="[&:checked]:!btn- btn-sm " />
        @if($selectedLevel)
        <x-group 
            label="Choose Class" 
            wire:model.live='selectedClass'
            :options="$this->availableClasses()"
            class="{{ $selectedLevel == 'SMP' ? '[&:checked]:!btn-info  btn-sm' : '[&:checked]:!btn-warning btn-sm' }}" />
        @else
        <x-alert title="Please choose the level first" icon="o-exclamation-triangle" class="alert-info alert-soft" />
        @endif
        <x-slot:actions>
            <x-button label="Cancel" type="reset" />
            <x-button label="Add Participant" class="btn-warning bg-linear-to-r from-amber-200 to-yellow-500" type="submit" spinner="save" />
        </x-slot:actions>
        
    </x-form> 
</div>

    <livewire:bee-participant-list-view-for-admin />
</div>