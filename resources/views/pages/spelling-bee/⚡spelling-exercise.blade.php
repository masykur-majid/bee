<?php

use App\Models\BeeWordJunior;
use Livewire\Component;

new class extends Component
{
    public $currentIndex = 0;
    public $words = [];

    public function mount()
    {
        $this->words = BeeWordJunior::query()->select('id', 'word', 'common_meaning')->get()->toArray();
    }

    public function currentWord(): string
    {
        return $this->words[$this->currentIndex]['word'] ?? 'No words found';
    }
    public function currentMeaning(): string
    {
        return $this->words[$this->currentIndex]['common_meaning'] ?? 'No words found';
    }

    public function nextCard()
    {
        if (count($this->words) > 0) {
            $this->currentIndex = ($this->currentIndex + 1) % count($this->words);
        }
    }

    public function previousCard()
    {
        if (count($this->words) > 0) {
            $this->currentIndex = ($this->currentIndex - 1 + count($this->words)) % count($this->words);
        }
    }

    public function shuffleButton(): void
    {
        if (count($this->words) > 0) {
            shuffle($this->words);
            $this->currentIndex = 0; // Reset ke kartu pertama hasil acakan baru
        }
    }

    
};
?>

<div 
    x-data="{
        speak(text) {
            if (!text) return;
            // Batalkan suara sebelumnya jika pengguna klik dengan cepat
            window.speechSynthesis.cancel(); 
            
            let utterance = new SpeechSynthesisUtterance(text);
            
            // Mengatur bahasa suara (contoh 'en-US' untuk Bahasa Inggris Amerika)
            // Anda bisa menggantinya ke 'id-ID' untuk Bahasa Indonesia jika isi databasenya bahasa Indonesia
            utterance.lang = 'en-UK'; 
            utterance.rate = 1; // Mengatur kecepatan bicara (0.1 sampai 10)
            
            window.speechSynthesis.speak(utterance);
        }
    }"

    class="max-w-xl mx-auto bg-white rounded-xl shadow-md overflow-hidden p-6 text-center border border-gray-100"
    wire:keydown.window.arrow-right="nextCard"
    wire:keydown.window.arrow-left="previousCard"
    wire:keydown.window.space="shuffleButton"
>
    <!-- Word Display Area -->
    <div class="py-12 bg-slate-50 rounded-lg border border-dashed border-slate-200 mb-6">
        <h1 class="text-4xl font-extrabold text-slate-800 tracking-wide">
            {{ $this->currentWord() }}
        </h1>
        <h2 class="text-sm pt-2"><i>( {{ $this->currentMeaning() }} )</i></h2>   
        
        @if($this->currentWord())
            <button 
                {{-- Menggunakan Alpine @click untuk memicu suara secara instan tanpa loading --}}
                @click="speak('{{ addslashes($this->currentWord()) }}')"
                class="absolute top-3 right-3 p-2 bg-white hover:bg-slate-100 text-slate-600 hover:text-indigo-600 rounded-full shadow-sm border border-slate-200 transition"
                title="Dengarkan Pengucapan"
            >
                🔊
            </button>
        @endif
    </div>
    
    
    <!-- Navigation Actions -->
    <div class="flex flex-col gap-3">
        <div class="flex justify-between gap-4">
            <button 
                wire:click="previousCard" 
                class="w-full py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg transition"
                @if(count($words) <= 1) disabled @endif
            >
                Previous (←)
            </button>
            
            <button 
                wire:click="nextCard" 
                class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition shadow-sm"
                @if(count($words) <= 1) disabled @endif
            >
                Next (→)
            </button>
        </div>

        <!-- BUTTON SHUFFLE -->
        <button 
            wire:click="shuffleButton" 
            class="w-full py-2 px-4 bg-amber-400 hover:bg-amber-600 text-black text-sm font-medium rounded-lg transition shadow-sm flex items-center justify-center gap-2"
            @if(count($words) <= 1) disabled @endif
        >
            🔄 Shuffle Cards (Spacebar)
        </button>
    </div>
</div>