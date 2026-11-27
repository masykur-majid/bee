<?php

use App\Events\ParticipantsUpdate;
use App\Livewire\BeeParticipantController;
use App\Models\BeeParticipant;
use Livewire\Attributes\On;

new class extends BeeParticipantController
{
    #[On('echo:participant,.ParticipantsUpdate')]
    public function refreshData()
    {
        //
    }
    #[On('echo:judgement,.JudgementSubmitted')]
    public function handleJudgement()
    {
        //
    }

    public function nextSpeller($id){
        try {
            //reset all the active
            BeeParticipant::query()->update(['is_active' => false]);

            //get the current speller
            $currentSpeller = BeeParticipant::query()->where('id', '=', $id)->first();

            //get the next speller
            $next = $currentSpeller::query()
                                ->where('stage_number', '>', $currentSpeller->stage_number)
                                ->where('is_eliminated', '=', false)
                                ->orderBy('stage_number', 'asc')
                                ->first();
            if($next){
                $next->update(['is_active' => true]);
            }
            else{
                $first = BeeParticipant::query()->where('is_eliminated', '=', false)
                                            ->orderBy('stage_number', 'asc')
                                            ->first();

                $first->update(['is_active' => true]);
            }
            broadcast(new ParticipantsUpdate());
           
        } catch (\Throwable $th) {
            dd($th);
        }
    }

    public function prevSpeller($id){
        
            //reset all the active
            BeeParticipant::query()->update(['is_active' => false]);

            //get the current speller
            $currentSpeller = BeeParticipant::query()->where('id', '=', $id)->first();

            //get the next speller
            $prev = $currentSpeller::query()
                                ->where('stage_number', '<', $currentSpeller->stage_number)
                                ->where('is_eliminated', '=', false)
                                ->orderBy('stage_number', 'desc')
                                ->first();
            if($prev){
                $prev->update(['is_active' => true]);
            }
            else{
                $first = BeeParticipant::query()
                                            ->where('is_eliminated', '=', false)
                                            ->orderBy('stage_number', 'asc')
                                            ->first();
                $first->update(['is_active' => true]);
            }
            broadcast(new ParticipantsUpdate());
           
        
    }

    

};
?>

<div class="bg-base mb-3 py-5 px-5 bg-base-100 shadow-xl rounded-xl" >
@if($this->activeParticipant)
<div class="flex justify-between items-start w-full">
    <div class="badge badge-secondary badge-soft badge-outline ml-3">
        <h1 class=>{{ $this->activeParticipant->stage_number }}</h1>

        </div>
    <x-toggle
        :checked="$this->activeParticipant->is_active"
        wire:change="switchActiveParticipant({{ $this->activeParticipant->id }}, $event.target.checked)"
        class="relative {{ $this->activeParticipant->is_active ? 'toggle-success' : 'toggle-neutral' }}"
        :disabled="$this->activeParticipant->is_eliminated"
    />
</div>
<div class="w-full pt-0 pb-3 flex text-center justify-center items-center">
    <div class="relative w-20 h-20 flex items-center justify-center">

        <!-- Outer Audio Ripple Layer 1 -->
        <div class="absolute inset-0 rounded-full bg-warning/60 animate-wave-1"></div>

        <!-- Inner Audio Ripple Layer 2 -->
        <div class="absolute inset-0 rounded-full bg-warning/50 animate-wave-2"></div>

        <!-- Speaking Glow Ring -->
        <div class="absolute inset-2 rounded-full border-4 border-warning animate-pulse opacity-90 shadow-[0_0_20px_rgba(59,130,246,0.6)]"></div>

        <!-- Main Avatar (Stays completely still in center) -->
        <div class="relative z-10 w-20 h-20 flex items-center justify-center">
            <x-avatar
                :placeholder="$this->getInitials($this->activeParticipant->name)" 
                class="!w-20 [&_span]:!text-5xl !font-black !p-0 shadow-xl  !bg-amber-400 !text-black" />
        </div>
    </div>
    
</div>
<div class="text-2xl font-bold text-center">{{ $this->activeParticipant->name }}</div>
<div class="text-center items-center">
    <span class="badge badge-sm badge-primary badge-soft badge-outline mx-2">from: <b>{{ $this->activeParticipant->come_from }}</b></span>
    <span class="badge badge-sm badge-secondary badge-soft badge-outline" >Score: <b>{{ $this->activeParticipant->score }}pts</b></span>
</div>
<div class="flex justify-between items-start w-full">
<x-button icon="fas.arrow-left-long" class="mx-4" wire:click="prevSpeller({{ $this->activeParticipant->id }})" />
<x-button icon="fas.arrow-right-long" class="mx-4" wire:click="nextSpeller({{ $this->activeParticipant->id }})" />
</div>

@else
 <div class="text-sm italic text-slate-500 text-center">
    <div>
             <span class="text-sm font-bold pl-1" >Choose Group Level</span>
             <x-group 
            wire:model.live='selectedLevel'
            :options="$educationLevel"
            class="[&:checked]:!btn- btn-md" />
        </div>
 </div>
@endif
</div>