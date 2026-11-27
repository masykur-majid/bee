<?php

use App\Events\JudgementSubmitted;
use App\Events\SpellingTimer;
use App\Livewire\BeeParticipantController;
use App\Models\SpellingLog;
use Livewire\Attributes\On; 

new class extends BeeParticipantController
{
    #[On('echo:participant,.ParticipantsUpdate')]
    public function refreshData()
    {
        //
    }

    /* TIMER */
    public int $duration = 90; 

    public function startTimer()
    {
        broadcast(new SpellingTimer('start'))->toOthers();
    }

    public function pauseTimer()
    {
        broadcast(new SpellingTimer('pause'))->toOthers();
    }

    public function resetTimer()
    {
        broadcast(new SpellingTimer('reset', $this->duration))->toOthers();
    }
    
    public function setDuration(int $seconds)
    {
        $this->duration = $seconds;
        $this->resetTimer();
    }

    /* MARKING ANSWER */
    public function markAnswer(string $word, int $id, string $status)
    {   
        if($status == 'correct'){
            $this->addPoint($id);
            SpellingLog::create([
                'bee_participant_id' => $id,
                'bee_word' => $word,
                'is_correct' => true
            ]);
            
        }
        elseif($status == 'incorrect'){
            SpellingLog::create([
                'bee_participant_id' => $id,
                'bee_word' => $word,
                'is_correct' => false
            ]);
        }
        broadcast(new JudgementSubmitted($word, $status));
        $this->resetTimer();
    }
};
?>

<div x-data="{ decisionControl: false }" class='flex flex-col space-x-0 speace-y-3 lg:flex-row lg:space-x-3  w-full'>
   @if ($this->activeParticipant())
    <div 
         x-show="decisionControl"   
         class="bg-base-100 shadow-xl rounded-xl space-y-6 border border-slate-300 text-center justify-center mb-4">

        <h2 class="text-2xl font-black text-center">JURY DECISION</h2>
        
        <div @send-the-word.window="$wire.markAnswer($event.detail.word, {{ $this->activeParticipant->id }}, $event.detail.spelled)" class="space-y-5">
                <x-button 
                    label="CORRECT"
                    icon="fas.circle-check"
                    class="btn-success btn-md w-full" 
                    @click="$dispatch('request-current-word', {spelled: 'correct'}); decisionControl= false"
                />
                <x-button 
                    label="INCORRECT" 
                    icon="fas.circle-xmark"
                    class="btn-error btn-md w-full" 
                    @click="$dispatch('request-current-word', {spelled: 'incorrect'}); decisionControl= false"
                />
        </div>
      
    </div>

    <div class="flex-1 p-6 bg-base-100 shadow-xl rounded-xl space-y-6 border border-slate-300 text-center justify-center mb-4">
        <h2 class="text-2xl font-black text-center tracking-wide">TIMER CONTROLS</h2>
        <div class="space-y-5">
        <!-- Preset Duration Selection -->
        <div class="flex justify-center gap-2">
            <x-button label="3s" wire:click="setDuration(3)" class="btn-md {{ $duration === 3 ? 'btn-primary' : '' }}" />
            <x-button label="45s" wire:click="setDuration(45)" class="btn-md {{ $duration === 45 ? 'btn-primary' : '' }}" />
            <x-button label="90s" wire:click="setDuration(90)" class="btn-md {{ $duration === 90 ? 'btn-primary' : '' }}" />
        </div>

        <!-- Main Action Buttons -->
        <div class="grid grid-cols-3 gap-2">
            <x-button wire:click="startTimer" @click="decisionControl = !decisionControl" class="btn-success btn-md" icon="fas.play" />
            <x-button wire:click="pauseTimer" class="btn-warning btn-md" icon="fas.pause" />
            <x-button wire:click="resetTimer" class="btn-error btn-md" icon="fas.refresh" />
        </div>
        </div>
    </div>
      @endif

</div>
