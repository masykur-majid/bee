<?php

use App\Livewire\BeeParticipantController;
use Livewire\Attributes\On;

new class extends BeeParticipantController
{
    #[On('echo:participant,ParticipantsUpdate')]
    public function refreshData()
    {
        //
    }
};
?>

<div>


<x-button label="refresh" class="btn btn-xs btn-secondary" wire:click="$refresh" />
@foreach ($this->participants() as $participant)
<div wire:key="participant-row-{{ $participant->id }}"
    x-data="{ show: true }" 
    x-show="show"
    class="transition-all duration-[500ms] {{ $participant->is_active ? '' : 'grayscale opacity-40' }}"
    x-transition:leave="transform transition ease-in duration-300"
    x-transition:leave-start="opacity-100 scale-100 max-h-[200px]"
    x-transition:leave-end="opacity-0 scale-95 max-h-0 p-0 m-0 overflow-hidden">

    
    <x-list-item :item="$participant">
        
        <x-slot:avatar>
            <div class="avatar indicator inline-flex w-12">   
                @if($participant->is_active)
                    <div class="absolute inset-0 animate-ping opacity-80">
                            <x-avatar
                            :placeholder="$this->getInitials($participant->name)" 
                            class="!w-12 [&_span]:!text-xl !font-bold !p-0 bg-neutral" 
                            :style="$this->setColour()" /> 
                    </div>
                @endif                         
                
                <x-avatar
                    :placeholder="$this->getInitials($participant->name)" 
                    class="!w-12 [&_span]:!text-xl !font-bold !p-0 bg-neutral" />  
            </div>
        </x-slot:avatar>

        <x-slot:value>
            {{$participant->name}} 
        </x-slot:value>

        <x-slot:sub-value>
            @if (strstr($participant->come_from, '-', true) == 'RPL')
                <x-badge value="{{ $participant->come_from }}" class="badge badge-soft badge-outline text-teal-600 bg-teal-100 text-teal-800 badge-xs" />
            @elseif (strstr($participant->come_from, '-', true)  == 'MP')
                <x-badge value="{{ $participant->come_from }}" class="badge badge-outline badge-soft text-amber-400 bg-amber-100 text-amber-700 badge-xs" />
            @else
                <x-badge value="{{ $participant->come_from }}" class="badge badge-outline badge-soft badge-info text-blue-600 bg-blue-100 badge-xs" />
            @endif
        </x-slot:sub-value>

        <x-slot:actions>
            <!-- TOGGLE FOR ACTIVATE PARTICIPANT -->
            <x-toggle
                    :checked="$participant->is_active"
                    wire:change="switchActiveParticipant({{ $participant->id }}, $event.target.checked)"
                    class="{{ $participant->is_active ? 'toggle-success' : 'toggle-neutral' }}"
                />
        </x-slot:actions>

    </x-list-item>
</div>
@endforeach
</div>