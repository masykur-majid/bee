<?php

use App\Models\BeeParticipant;
use App\Models\BeeWordJunior;
use App\Models\BeeWordSenior;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;

new class extends Component
{

    #[Validate('required|Unique:bee_word_seniors,word')]
    public string $search = '';

    public string $grade = '';

    #[Validate('required')]
    public string $common_meaning = '';


    public $selectedParticipantId = null; 
    public $selectedParticipant = null;

    public function SelectParticipant($id)
    {
        // Mengamankan ID agar sinkron dengan radio group
        $this->selectedParticipantId = $id; 
        $this->selectedParticipant = BeeParticipant::findOrFail($id);
        $this->search = '';
    }

    public function selectGrade($grade)
    {
        $this->grade = $grade;
        $this->search = '';
        $this->selectedParticipant = null;
        $this->selectedParticipantId = null;
    }

    #[Computed]
    public function participants()
    {
        return BeeParticipant::query()
                                ->select('id','name')
                                ->where('jenjang', '=', $this->grade)
                                ->orderBy('name', 'asc')
                                ->get();
    }

    #[Computed]
    public function result()
    {
        if (strlen($this->search) < 2) {
            return null;
        }
        if ($this->grade == 'SMK') {
            return BeeWordSenior::where('bee_code', '=', strtoupper($this->search))
                ->orWhere('word', 'LIKE', "%".strtolower($this->search)."%")->first();
        }
        if ($this->grade == 'SMP') {
            return BeeWordJunior::where('bee_code', '=', strtoupper($this->search))
                ->orWhere('word', 'LIKE', "%".strtolower($this->search)."%")->first();
        }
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
        <img src="{{ asset('storage/b3.png') }}"  class="h-48 w-full object-contain mb-10">
         
        <!-- DROPDOWN PILIH JENJANG PESERTA -->
        <div class="w-full flex flex-row">

            <!-- 1. Dropdown Grade (Kiri) - Hard-coded dengan Tampilan Baru -->
            <div class="w-full basis-1/6 relative" x-data="{ open: false }">
                <button 
                    @click="open = !open" 
                    @click.away="open = false"
                    type="button"
                    class="w-full h-full px-4 py-3 flex items-center justify-between bg-zinc-700 text-white rounded-l-2xl focus:outline-none">
                    <span class="text-left flex-1">{{ $grade ? $grade : 'Grade' }}</span>
                    <svg class="w-4 h-4 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>

                <div x-show="open" x-cloak class="absolute left-0 mt-1 w-full bg-white border border-gray-200 shadow-lg z-50 rounded-none p-1">
                    
                    <!-- Pilihan SMK -->
                    <button 
                        @click="open = false"
                        wire:click="selectGrade('SMK')" 
                        type="button" 
                        class="w-full flex items-center justify-between px-4 py-2.5 text-sm hover:bg-zinc-50 text-gray-800 rounded-none text-left transition-colors">
                        
                        <span>SMK</span>

                        <!-- Tanda Ceklis Statis untuk SMK -->
                        @if($grade === 'SMK')
                            <svg class="w-4 h-4 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                            </svg>
                        @endif
                    </button>

                    <!-- Pilihan SMP -->
                    <button 
                        @click="open = false"
                        wire:click="selectGrade('SMP')" 
                        type="button" 
                        class="w-full flex items-center justify-between px-4 py-2.5 text-sm hover:bg-zinc-50 text-gray-800 rounded-none text-left transition-colors">
                        
                        <span>SMP</span>

                        <!-- Tanda Ceklis Statis untuk SMP -->
                        @if($grade === 'SMP')
                            <svg class="w-4 h-4 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                            </svg>
                        @endif
                    </button>

                </div>
            </div>


            <!-- DROPDOWN PILIH SISWA -->
            <div class="w-full basis-4/6 relative" x-data="{ open: false }">
                <!-- Tombol Utama Amber -->
                <button 
                    @click="open = !open" 
                    @click.away="open = false"
                    type="button"
                    class="w-full h-full px-6 py-3 flex items-center justify-between bg-amber-400 text-slate-900 font-medium rounded-none focus:outline-none">
                    <span class="text-left flex-1">
                        {{ $selectedParticipant ? $selectedParticipant['name'] : 'Select The Participant'}}
                    </span>
                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>

                <!-- Menu Dropdown Murni Tailwind (w-full left-0 mengunci ke basis-2/5) -->
                <div 
                    x-show="open" 
                    x-cloak
                    class="absolute left-0 mt-1 w-full bg-white border border-gray-200 shadow-xl z-50 rounded-none p-1 max-h-60 overflow-y-auto">
                    
                    @foreach ($this->participants as $participant)
                        <button 
                            wire:click="SelectParticipant({{ $participant->id }})"
                            @click="open = false"
                            type="button"
                            class="w-full flex items-center justify-between px-4 py-2.5 text-sm hover:bg-amber-50 text-gray-800 rounded-none text-left transition-colors">
                            
                            <span>{{ $participant->name }}</span>

                            <!-- Tanda Ceklis Otomatis Menggunakan Logika PHP Blade Statis -->
                            @if($selectedParticipant && $selectedParticipant['id'] == $participant->id)
                                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                </svg>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="basis-1/6">
                <input
                    type="text"
                    wire:model.live="search"
                    placeholder="Bee Code"
                    class="w-full px-4 py-3 m-0 border-2 border-l-0 border-amber-300  bg-white rounded-r-2xl text-center text-gray-800"
                />
            </div>
        </div>
        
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

     <div x-data="{ 
        showCorrect: false, 
        showWrong: false,
        triggerCorrect() {
            this.showCorrect = true;
            this.$refs.audioCorrect.currentTime = 0;
            this.$refs.audioCorrect.play();
            setTimeout(() => { this.showCorrect = false; }, 2000);
        },
        triggerWrong() {
            this.showWrong = true;
            this.$refs.audioWrong.currentTime = 0;
            this.$refs.audioWrong.play();
            setTimeout(() => { this.showWrong = false; }, 2000);
        }
     }"
     @keydown.window.prevent.c="triggerCorrect()"
     @keydown.window.prevent.w="triggerWrong()"
     class="relative w-full flex flex-col items-center justify-center min-h-screen select-none">

    <!-- Elemen Audio tersembunyi -->
    <audio x-ref="audioCorrect" src="{{ asset('storage/correct.mp3') }}"></audio>
    <audio x-ref="audioWrong" src="{{ asset('storage/answer-wrong.mp3') }}"></audio>

    <!-- OVERLAY LOGO CEK (BENAR) - MEMENUHI LAYAR -->
    <div x-show="showCorrect" 
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="display: none;"
        class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-green-600 pointer-events-none">
        
        <!-- Animasi Pop-up untuk Logo -->
        <div x-show="showCorrect"
            x-transition:enter="transition transform cubic-bezier(0.175, 0.885, 0.32, 1.275) duration-500 delay-100"
            x-transition:enter-start="scale-50 opacity-0"
            x-transition:enter-end="scale-100 opacity-100"
            class="flex items-center justify-center w-64 h-64 bg-white rounded-full shadow-2xl animate-bounce">
            <svg class="w-40 h-40 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>
        <span class="mt-8 text-7xl font-black text-white tracking-wider drop-shadow-md">CORRECT!</span>
    </div>


    <!-- OVERLAY LOGO SILANG (SALAH) - EFEK ENTER & KEDIP CEPAT KEMBALI NORMAL -->
    <div x-show="showWrong" 
        x-transition:enter="transition opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition opacity ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="display: none;"
        class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-red-600 pointer-events-none">
        
        <!-- Lingkaran Putih: Menggunakan transisi masuk (pop-up) yang bersih -->
        <!-- Efek kedip cepat dipasang menggunakan utilitas kelas CSS kustom langsung di style internal agar tidak bentrok -->
        <div x-show="showWrong"
            x-transition:enter="transition transform cubic-bezier(0.175, 0.885, 0.32, 1.275) duration-500 delay-100"
            x-transition:enter-start="scale-50 opacity-0"
            x-transition:enter-end="scale-100 opacity-100"
            class="flex items-center justify-center w-64 h-64 bg-white rounded-full shadow-2xl"
            style="animation: pulse-fast-pure 1s ease-in-out infinite; animation-delay: 400ms;">
            
            <svg class="w-40 h-40 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </div>
        
        <span class="mt-8 text-7xl font-black text-white tracking-wider drop-shadow-md">INCORRECT!</span>
    </div>

    <!-- Taruh style keyframes ini di bagian mana saja di dalam file Blade Anda (Aman dari reset Tailwind) -->
    <style>
        @keyframes pulse-fast-pure {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(0.93); opacity: 0.4; }
        }
    </style>

</div>
