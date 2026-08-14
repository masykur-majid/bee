<?php

use App\Models\WordJunior;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{

    #[Validate('required|Unique:words,word')]
    public string $search = '';

     #[Validate('required')]
    public string $common_meaning = '';

    #[Computed]
    public function searchParticipant()
    {
        if (strlen($this->search) < 2) {
            return null;
        }

        return WordJunior::where('bee_code', '=', strtoupper($this->search))
                ->orWhere('word', 'LIKE', "%".strtolower($this->search)."%")->first();
    }

    public function store()
    {

        WordJunior::create([
            'word' => strtolower($this->search),
            'common_meaning' => strtolower($this->common_meaning),
        ]);

        session()->flash('success', 'Word added successfully!');

        $this->search = '';
        $this->common_meaning = '';
    }
};
?>


<div class="absolute w-full h-full left-0 right-0 top-0 bottom-0 pt-20 bg-amber-200">
   <input
            type="text"
            wire:model.live="search"
            placeholder="Type the code to show the challenged word..."
            class="w-full px-4 py-3 border border-amber-300 rounded-xl shadow-sm bg-white
                   focus:outline-none focus:ring-2 focus:ring-amber-400 text-gray-800"
    />
</div>
