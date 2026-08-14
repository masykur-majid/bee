<?php


use App\Models\BeeParticipant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Validate('required|string|max:255')]
    public string $name = '';

    public string $orderColumn = 'name';
    public string $orderDirection = 'asc';

    #[Computed]
    public function index()
    {
        return BeeParticipant::query()
                ->where('jenjang', 'SMP')
                ->orderBy($this->orderColumn, $this->orderDirection)->paginate(10);
    }

    public function sortByScore()
    {
        if($this->orderColumn === 'score')
        {
            $this->orderDirection = $this->orderDirection === 'asc' ? 'desc' : 'asc';
        }
        else{
            $this->orderColumn = 'score';
            $this->orderDirection = 'desc';
        }
    }

    public function sortByName()
    {
        if($this->orderColumn === 'name')
        {
            $this->orderDirection = $this->orderDirection === 'asc' ? 'desc' : 'asc';
        }
        else{
            $this->orderColumn = 'name';
            $this->orderDirection = 'asc';
        }
    }

    public function resetScore()
    {
        BeeParticipant::query()->where('jenjang', 'SMP')->update(['score'=>0]);
    }
    
    public function addParticipant()
    {
        $this->validate();
        BeeParticipant::create([
            'name' => $this->name,
            'jenjang' => 'SMP'
        ]);
        $this->name = '';
    }

    public function addPoint($id)
    {
        $find = BeeParticipant::query()->where('id', $id)->increment('score');
    }

    public function removeParticipant($id)
    {
        $find = BeeParticipant::findOrFail($id);
        $find->delete();
        
    }
};
?>

<div wire:key='component-bee-participant-SMP'>
    <flux:heading size="xl" class="pb-5"> Spelling Bee Participant </flux:heading>
    <div class="pb-8">
        <form wire:submit.prevent='addParticipant' id='form-add-smp' wire:key="form-smp">
            <flux:input.group>
                <flux:input placeholder="Participant Name" wire:model="name" id='input-name-smp' wire:key='"input-smp'></flux:input>
                <flux:button  icon="plus" variant="primary" 
                            color="amber"
                            type="submit"
                            id="btn-submit-smp"
                            wire:key="submit-smp"
                            >
                    Add Participant
                </flux:button>
            </flux:input.group>
        </form>
    </div>
    <div class="pb-5 text-right">
        <flux:button variant="primary" color="sky" icon="{{ $this->orderDirection == 'asc' ? 'bars-arrow-up' : 'bars-arrow-down' }}" wire:click.prevent="sortByScore">
            Order by Score
        </flux:button>

        <flux:button variant="primary" color="indigo" icon="{{ $this->orderDirection == 'asc' ? 'bars-arrow-up' : 'bars-arrow-down' }}" wire:click.prevent="sortByName">
            Order by Name
        </flux:button>

        <flux:button variant="danger" icon="arrow-path" wire:click.prevent="resetScore">
            Reset Score
        </flux:button>
    </div>

    <flux:table :paginate="$this->index">
        <flux:table.columns>
            <flux:table.column>id</flux:table.column>
            <flux:table.column>Participant Name</flux:table.column>
            <flux:table.column>Score</flux:table.column>
            <flux:table.column>Action</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            <div hidden>{{ $i=0 }}</div>
            @foreach ($this->index as $participant)
            <flux:table.row wire:key="{{ $participant->id }}">
                <flux:table.cell> {{ ++$i }} </flux:table.cell>
                <flux:table.cell> {{ $participant->name }} </flux:table.cell>
                <flux:table.cell> {{ $participant->score }} </flux:table.cell>
                <flux:table.cell> 
                    <flux:button size='sm' variant="primary" color="teal" wire:click.prevent='addPoint({{ $participant->id }})'><flux:icon.plus-circle /></flux:button>
                    <flux:button size='sm' variant="danger" wire:click="removeParticipant({{ $participant->id }})"><flux:icon.trash /></flux:button>
                </flux:table.cell>
            </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
    
   
</div>