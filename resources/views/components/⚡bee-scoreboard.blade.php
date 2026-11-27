<?php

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

    public ?string $selectedLevel = '';
    public array $stageNumbers = [];
    
    /* Getting and Setting Stage Number */   
    public function mount()
    {
        $this->stageNumbers = BeeParticipant::pluck('stage_number', 'id')->toArray();
    }

    public function addParticipantNumber (int $participantId, string $jenjang)
    {
        $inputtedNumber = trim($this->stageNumbers[$participantId] ?? '');
        $participantNumberinDB = BeeParticipant::query()
                                                 ->where('id', '=', $participantId)
                                                 ->first();

        if($inputtedNumber == $participantNumberinDB->stage_number){
            return ;
        }

        $isDuplicate = BeeParticipant::query()
                                        ->where('jenjang', '=', $jenjang)
                                        ->where('id', '!=', $participantId)
                                        ->where('stage_number', $inputtedNumber)
                                        ->exists();
        if($isDuplicate){
            $this->stageNumbers[$participantId] = $participantNumberinDB->stage_number;
            $this->error('the stage number was already assign. Change to another number');
        }else{
            $participantNumberinDB->update(['stage_number' => $inputtedNumber]);
        }
       
    }
};
?>


<div class="border border-slate-300 bg-slate-50 p-5">
    <div class="grid">
        <div>
             <span class="text-sm font-bold pl-1" >Choose Group Level</span>
             <x-group 
            wire:model.live='selectedLevel'
            :options="$educationLevel"
            class="[&:checked]:!btn- btn-md" />
        </div>
    </div>

    <x-hr />

    <!-- participant list -->
     @php
        $i=1;
     @endphp
    @foreach ($this->participantScore as $participant)
    <div wire:key="participant-row-{{ $participant->id }}"
            x-data="{ show: true }" 
            x-show="show"
            x-transition:leave="transform transition ease-in duration-300"
            x-transition:leave-start="opacity-100 scale-100 max-h-[200px]"
            x-transition:leave-end="opacity-0 scale-95 max-h-0 p-0 m-0 overflow-hidden">

            <x-list-item :item="$participant">
            
            <x-slot:avatar class="transition-all duration-[500ms] {{ $participant->is_eliminated ? 'grayscale opacity-40' : '' }}">
                <div class="text-4xl font-thin opacity-80 tabular-nums">{{ $i }}</div>
                
            </x-slot:avatar>

            <x-slot:value class="transition-all duration-[500ms] {{ $participant->is_eliminated ? 'grayscale opacity-40' : '' }}">
                {{$participant->name}} 
            </x-slot:value>

            <x-slot:sub-value class="transition-all duration-[500ms] {{ $participant->is_eliminated ? 'grayscale opacity-40' : '' }}">
                @if (strstr($participant->come_from, '-', true) == 'RPL')
                    <x-badge value="{{ $participant->come_from }}" class="badge badge-soft badge-outline text-teal-600 bg-teal-100 text-teal-800 badge-xs" />
                @elseif (strstr($participant->come_from, '-', true)  == 'MP')
                    <x-badge value="{{ $participant->come_from }}" class="badge badge-outline badge-soft text-amber-400 bg-amber-100 text-amber-700 badge-xs" />
                @else
                    <x-badge value="{{ $participant->come_from }}" class="badge badge-outline badge-soft badge-info text-blue-600 bg-blue-100 badge-xs" />
                @endif
            </x-slot:sub-value>

            <x-slot:actions>
                @if ($i ==1)
                    <div class="text-primary text-5xl">
                    @php $i++ @endphp
                @elseif ($i==2)
                    <div class=" text-teal-600 text-4xl">
                    @php $i++ @endphp
                @elseif ($i==3)
                    <div class=" text-amber-600 text-3xl">
                    @php $i++ @endphp
                @else
                    <div class=" text-zink text-2xl">
                    @php $i++ @endphp
                @endif
                    <div class="font-black space-x-0">{{ $participant->score }}<span class=" text-sm font-medium space-x-0 italic">pts</span></div>
                    
                </div>
      
                    <x-button   type="button" 
                                    class="btn-sm {{ $participant->is_eliminated ? 'btn-info' : 'btn-ghost' }}"
                                    icon="{{ $participant->is_eliminated ? 'fas.user-check' : 'fas.user-slash' }}" 
                                    wire:click.prevent="eliminateParticipant({{ $participant->id }})" />
                
            </x-slot:actions>

        </x-list-item>
    </div>
    @endforeach
        
</div>