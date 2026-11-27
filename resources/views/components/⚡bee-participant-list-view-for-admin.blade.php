<?php

use App\Livewire\BeeParticipantController;
use App\Models\BeeParticipant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

new class extends BeeParticipantController
{
    #[On('echo:participant,ParticipantsUpdate')]
    public function refreshData()
    {
        //
    }
    
    public ?string $selectedLevel=null;
    #[Computed]
    public function participants()
    {
        $query = BeeParticipant::query();

        if ($this->selectedLevel != 'ALL') {
            $query->where('jenjang', '=', $this->selectedLevel);
                                
        }
        if(strlen($this->searchByName) > 1){
            $query->where('name', 'LIKE', '%'.$this->searchByName.'%');
        }
             
        return $query->orderBy('name', 'asc')
                     ->paginate(50);
        
    }

    public array $stageNumbers = [];
    
    public function mount()
    {
        $this->stageNumbers = BeeParticipant::pluck('stage_number', 'id')->toArray();
    }

    public function addParticipantNumber (int $participantId, string $jenjang)
    {   

        $value = trim($this->stageNumbers[$participantId]);
        $inputtedNumber = empty($value) ? null : $value;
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

        if($isDuplicate && $isDuplicate===null){
            $this->stageNumbers[$participantId] = $participantNumberinDB->stage_number;
            $this->error('the stage number was already assign. Change to another number');
        }else{
            $participantNumberinDB->update(['stage_number' => $inputtedNumber]);
        }
       
    }
};
?>

<div class=" bg-base-100 rounded-xl shadow-2xl px-5 py-5 w-full max-w-full">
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
    @if($this->participants)

        @foreach ($this->participants as $participant)
        <div wire:key="participant-row-{{ $participant->id }}"
                x-data="{ show: true }" 
                x-show="show"

                wire:transition='sidebar'>

                <x-list-item :item="$participant">
                
                <x-slot:avatar class="transition-all duration-[500ms] {{ $participant->is_eliminated ? 'grayscale opacity-40' : '' }}">
                    <div class="avatar indicator inline-flex w-12">   
                        @if($participant->is_active)
                            <div class="absolute inset-0 animate-ping opacity-80">
                                    <x-avatar
                                    :placeholder="$this->getInitials($participant->name)" 
                                    class="!w-12 [&_span]:!text-xl !font-bold !p-0 bg-neutral" 
                                    :style="$this->setColour()" /> 
                            </div>
                            <x-avatar
                                :placeholder="$this->getInitials($participant->name)" 
                                class="!w-12 [&_span]:!text-xl !font-bold !p-0 bg-primary" />  
                        @else                       
                            <x-avatar
                                :placeholder="$this->getInitials($participant->name)" 
                                class="!w-12 [&_span]:!text-xl !font-bold !p-0 bg-zinc-700" />
                        @endif 
                    </div>
                </x-slot:avatar>

                <x-slot:value class="flex items-center transition-all duration-[500ms] {{ $participant->is_eliminated ? 'grayscale opacity-40' : '' }}">
                    @if (strstr($participant->come_from, '-', true) == 'RPL')
                        <x-badge value="{{ $participant->come_from }}" class="badge badge-soft badge-outline text-teal-600 bg-teal-100 text-teal-800 badge-xs px-2" />
                    @elseif (strstr($participant->come_from, '-', true)  == 'MP')
                        <x-badge value="{{ $participant->come_from }}" class="badge badge-outline badge-soft text-amber-400 bg-amber-100 text-amber-700 badge-xs px-2" />
                    @else
                        <x-badge value="{{ $participant->come_from }}" class="badge badge-outline badge-soft badge-info text-blue-600 bg-blue-100 badge-xs px-2" />
                    @endif
                    <div class="px-2">{{$participant->nickname}}</div>
                </x-slot:value>

                <x-slot:sub-value class="transition-all duration-[500ms] {{ $participant->is_eliminated ? 'grayscale opacity-40' : '' }}">
                    {{$participant->name}} 
                    
                </x-slot:sub-value>

                <x-slot:actions>
                    <!-- TOGGLE FOR ACTIVATE PARTICIPANT -->
                    <x-toggle
                            :checked="$participant->is_active"
                            wire:change="switchActiveParticipant({{ $participant->id }}, $event.target.checked)"
                            class="{{ $participant->is_active ? 'toggle-success' : 'toggle-neutral' }}"
                            :disabled="$participant->is_eliminated"
                        />
                    <div wire:key="stage-number-container-{{ $participant->id }}">
                    <x-input 
                        wire:model.defer="stageNumbers.{{ $participant->id }}"
                        placeholder="#num" 
                        class=" max-w-16" 
                        wire:keydown.enter="addParticipantNumber({{ $participant->id }}, '{{ $participant->jenjang }}' )" 
                        wire:blur="addParticipantNumber({{ $participant->id }}, '{{ $participant->jenjang }}' )"
                        inline />
                    </div>    
                    <!-- removing participant -->
            
                    <x-button   type="button" 
                                class="btn-sm {{ $participant->is_eliminated ? 'btn-info' : 'btn-error' }}"
                                icon="{{ $participant->is_eliminated ? 'fas.user-check' : 'fas.user-slash' }}" 
                                wire:click.prevent="eliminateParticipant({{ $participant->id }})" />

                    <button type="button"
                            class="btn btn-sm btn-error text-white"
                            wire:confirm="Are you sure you want to delete this post?"
                            wire:click="removeParticipant({{ $participant->id }})">
                        <x-icon name="o-trash" class="w-4 h-4" />
                    </button>
                </x-slot:actions>

            </x-list-item>
        </div>
        @endforeach

    @elseif(strlen($searchByName) >= 1)
        <div class="mt-6 text-center text-gray-400 text-sm py-8">
            No chunk found for "<span class="text-gray-600">{{ $searchByName }}</span>"
        </div>
    @endif
</div>