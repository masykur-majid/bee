<?php

use App\Events\SpellingTimer;
use App\Livewire\BeeParticipantController;
use App\Models\BeeParticipant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends BeeParticipantController
{
    #[On('echo:participant,.ParticipantUpdate')]
    public function refreshData()
    {
        //
    }
    public string $tabSelected = 'find-bee-code';
};
?>

<div>
    <x-tabs 
        wire:model="tabSelected"
        active-class="before:h-1 before:text-primary"
        class="bg-slate-50 border border-slate-300 pt-2"
        >
        
        <x-tab name="input-participant" label="New Participant" icon="o-plus">
            <livewire:bee-form-participant />
        </x-tab>

        <x-tab name="find-bee-code" label="Bee Code Finder" icon="o-magnifying-glass-circle">
            <div class="grid grid-cols-5 min-h-dvh w-full layout-fixed"> 
                <div class="col-span-3 ">
                    <livewire:bee-code-finder />
                </div>

                <div class="col-span-2">

                    <livewire:bee-active-participant />


                    <livewire:bee-judgement-control />
                    
                </div>
            </div>
        </x-tab>
        <x-tab name="bee-scoreboard" label="Score Board" icon="fas.chart-bar">
            <livewire:bee-scoreboard />
            
        </x-tab>
    </x-tabs>
</div>
    
