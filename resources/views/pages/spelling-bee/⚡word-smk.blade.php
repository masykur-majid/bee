<?php

use App\Models\BeeWordSenior;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;

new class extends Component
{

    #[Validate('required|Unique:bee_word_seniors,word')]
    public string $search = '';

     #[Validate('required')]
    public string $common_meaning = '';

    #[Computed]
    public function result()
    {
        if (strlen($this->search) < 2) {
            return null;
        }

        return BeeWordSenior::where('bee_code', '=', strtoupper($this->search))
                ->orWhere('word', 'LIKE', "%".strtolower($this->search)."%")->first();
    }

    public function store()
    {
        $this->validate();

        BeeWordSenior::create([
            'word' => strtolower($this->search),
            'common_meaning' => strtolower($this->common_meaning),
        ]);

        session()->flash('success', 'Word added successfully!');

        $this->search = '';
        $this->common_meaning = '';
    }
};
?>


<div class="relative">
    <div class="flex flex-col items-center">
        <img src="{{ asset('storage/spellingbee.png') }}"  class="h-48 w-80 object-contain pb-0">

        <input
            type="text"
            wire:model.live="search"
            placeholder="Type the code to show the challenged word..."
            class="w-full px-4 py-3 border border-amber-300 rounded-xl shadow-sm bg-white
                   focus:outline-none focus:ring-2 focus:ring-amber-400 text-gray-800"
        />
    </div>

    @if (session()->has('success'))
        <div class="mt-4 text-center text-green-600">
            {{ session('success') }}
        </div>
    @endif

    <div style="display:flex; justify-content:center; gap:12px;">
        <span
            wire:loading
            wire:target="search"
            class="w-3 h-3 mt-6 rounded-full bg-amber-400 animate-bounce [animation-delay:0ms]"
        ></span>
        <span
            wire:loading
            wire:target="search"
            class="w-3 h-3 mt-6 rounded-full bg-amber-300 animate-bounce [animation-delay:150ms]"
        ></span>
        <span
            wire:loading
            wire:target="search"
            class="w-3 h-3 mt-6 rounded-full bg-amber-200 animate-bounce [animation-delay:300ms]"
        ></span>
    </div>


    <div wire:loading.remove wire:target="search">
    @if($this->result)
        <div class="mt-5 bg-white border border-gray-100 rounded-xl p-6 shadow-sm">

            <div class="relative flex justify-between items-start mb-4">
                <div class="min-w-full">
                    <div class="justify-end items-end min-w-full">
                        <span class="py-1 text-gray-600 text-xs">CEFR Level: </span>
                        <span class="px-2 py-1 bg-teal-100 text-teal-800 text-xs font-semibold rounded-lg">{{ $this->result->level }}</span>
                        <span class="px-3 text-gray-300"> | </span>
                        <span class="py-1 text-gray-600 text-xs">Bee Code: </span>
                        <span class="px-2 py-1 bg-amber-100 text-amber-800 text-xs font-semibold rounded-lg">{{ $this->result->bee_code }}</span>
                        <hr class="h-px mt-2 mb-3 bg-gray-300 border-0">
                    </div>

                    <h2 class="text-6xl text-gray-900 mb-2 pb-1">
                        {{ $this->result->word }}
                    </h2>

                    <div class="flex flex-wrap gap-2 ">
                        <div class="absolute top-0 right-0">

                        </div>
                        <span class="font-semibold">UK:</span> {{ $this->result->ipa_uk }}
                        <span class="text-gray-500 px-1"> | </span>
                        <span class="font-semibold">US:</span> {{ $this->result->ipa_us}}

                    </div>
                </div>
            </div>

            <div class="border-t border-gray-300 pt-3 pb-3">
                <div>
                    <p class="text-xs text-gray-400 uppercase tracking-wide mb-1">Definition</p>
                    <p class="text-gray-800 text-sm leading-relaxed">{{ $this->result->common_meaning }}</p>
                </div>

            </div>
        </div>

    @elseif(strlen($search) >= 1)
        <div class="mt-6 text-center text-gray-400 text-sm py-8">
            No chunk found for "<span class="text-gray-600">{{ $search }}</span>"
                <input type="hidden" name="word" value="{{ $search }}">
                
                <input  type="text" 
                        name="common_meaning" 
                        wire:model.live="common_meaning"
                        placeholder="Enter the meaning of this word" 
                        required class="px-4 py-2 border border-gray-300 rounded-lg w-full mb-2">
                
                <button type="submit" 
                        class="px-4 py-2 bg-amber-400 text-white rounded-lg hover:bg-amber-500 transition"
                        wire:click.prevent="store()">
                    Add this word
                </button>
        </div>
    @endif
    </div>
</div>
