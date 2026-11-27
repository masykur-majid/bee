<?php

use App\Livewire\BeeParticipantController;
use App\Models\BeeParticipant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends BeeParticipantController
{
    public int $duration = 45;
    public string $stageWord = '';
    public string $stageStatus = '';
    
    #[On('echo:participant,.ParticipantUpdate')]
    public function refreshData()
    {
        //
    }

    #[On('echo:judgement,.JudgementSubmitted')]
    public function showJudgedWord($event)
    {
        $this->stageWord = $event['word'];
        $this->stageStatus = $event['status'];
        $this->dispatch('judgement-received', status: $this->stageStatus);

    }

    #[Computed()]
    public function participant(){
        return BeeParticipant::query()->where('is_active', '=', true)->first();
    }
}; 
?>

<div class="pt-5">
    @if ($this->participant)
    <div x-data="{ 
        showCorrect: false, 
        showWrong: false,
        totalTime: {{ $duration }},
        timeLeft: {{ $duration }},
        timer: null,
        showNowSpelling: false,
        showSpelledWord: false,

        get percentage() {
            if (!this.totalTime) return 0;
            return Math.round((this.timeLeft / this.totalTime) * 100);
        },

        get isWarning() {
            return this.timeLeft <= 10 && this.timeLeft > 0;
        },

        init() {
            // Listen for Livewire's dispatched event
            window.addEventListener('judgement-received', (e) => {
                const status = e.detail.status;
                this.showSpelledWord = true;
                this.showNowSpelling = false;

                if (status === 'correct') {
                    this.triggerCorrect();
                } else if (status === 'incorrect' || status === 'wrong') {
                    this.triggerWrong();
                }
            });

            // Timer Broadcast
            Echo.channel('spelling-time')
                .listen('.SpellingTimer', (e) => {
                    if (e.action === 'start') this.startTimer();
                    if (e.action === 'pause') this.stopTimer();
                    if (e.action === 'reset') this.resetTimer(e.duration);
                });
        },

        startTimer() {
            if (this.timer) return;
            this.timer = setInterval(() => {
                this.showNowSpelling = true;
                if (this.timeLeft > 0) {
                    this.timeLeft--;
                } else {
                    this.stopTimer();
                    this.triggerTimeUp();
                    this.showNowSpelling = false;
                }
            }, 1000);
        },

        stopTimer() {
            clearInterval(this.timer);
            this.timer = null;
        },

        resetTimer(newDuration) {
            this.stopTimer();
            if (newDuration) this.totalTime = newDuration;
            this.timeLeft = this.totalTime;
        },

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
        },
        triggerTimeUp() {
            this.showTimeUp = true;
            this.$refs.audioTimeUp.currentTime = 0;
            this.$refs.audioTimeUp.play();
            setTimeout(() => { this.showTimeUp = false; }, 5000);
        }
     }"
     wire:key="participant-container-{{ $this->participant->id }}"
     @keydown.window.prevent.c="triggerCorrect()"
     @keydown.window.prevent.w="triggerWrong()"
     @status-received.window="showSpelledWord = true;"
     class="relative pb-0 w-full flex flex-col items-center justify-center select-none pt-10">

        <!-- STAGE TIMER WITH CENTERED CONTESTANT AVATAR -->
        <div class="relative flex items-center justify-center mb-5">
            <x-progress-radial 
                :value="0" 
                ::style="`--value: ${percentage}; --size: 21rem; --thickness:.3rem;`" 
                ::class="isWarning ? 'text-warning' : (timeLeft === 0 ? 'text-error' : 'text-warning')"
            />
            <div class="absolute w-[20rem] h-[20rem] rounded-full border-4 border-amber-400/80 shadow-[0_0_15px_rgba(251,191,36,0.3)] pointer-events-none"></div>            <!-- CENTERED OVERLAY CONTAINER -->
            <div class="absolute flex flex-col items-center justify-center pointer-events-none">
                
                <!-- Avatar Contestant -->
                <div class="relative w-72 h-72 flex items-center justify-center mb-2">
                    <!-- Outer Audio Ripple Layer 1 -->
                    <div class="absolute inset-0 rounded-full bg-warning/50 animate-wave-1"></div>

                    <!-- Inner Audio Ripple Layer 2 -->
                    <div class="absolute inset-0 rounded-full bg-warning/40 animate-wave-2"></div>

                    <!-- Speaking Glow Ring -->
                    <div class="absolute inset-2 rounded-full border-4 border-warning animate-pulse opacity-90 shadow-[0_0_20px_rgba(59,130,246,0.6)]"></div>

                    <!-- Main Avatar -->
                    <div class="relative z-10 w-72 h-72 flex items-center justify-center">
                        <x-avatar
                            :placeholder="$this->getInitials($this->participant->name)" 
                            class="!w-72 [&_span]:!text-9xl !font-black !p-0 shadow-xl !bg-amber-400 !text-black" 
                        />
                    </div>
                </div>

                

            </div>
        </div>

        <!-- CONTESTANT DETAILS BELOW TIMER -->
        <div class="mt-5 text-center">
            <div class="text-7xl mb-5 font-semibold">{{ strtoupper($this->participant->name) }}</div>
            <span class="badge badge-md badge-primary badge-soft badge-outline mx-2">from: <b>{{ $this->participant->come_from }}</b></span>
            {{-- <span class="badge badge-md badge-secondary badge-soft badge-outline">Scrore: <b>{{ $this->participant->score }}pts</b></span> --}}
        </div>


        <div style="display:none" x-show="showNowSpelling">
            <div class="flex flex-inline justify-center items-center gap-2 mt-10" >
                <span class="w-3 h-3 mt-2 rounded-full bg-amber-600 animate-bounce [animation-delay:0ms]"></span>
                <span class="w-3 h-3 mt-2 rounded-full bg-amber-500 animate-bounce [animation-delay:150ms]"></span>
                <span class="w-3 h-3 mt-2 rounded-full bg-amber-400 animate-bounce [animation-delay:300ms]"></span>
                <span class="w-3 h-3 mt-2 rounded-full bg-amber-300 animate-bounce [animation-delay:450ms]"></span> 
            </div>
            <div class="text-2xl h-5 text-amber-600 font-black italic pb-2 animate-pulse">now spelling</div>
        </div>
        
        <hr />


        <div class="h-32 mt-10 flex flex-col items-center justify-center"> 
            <div x-show="showSpelledWord"
                 style="display: none;"
                 class="text-center">
               
                 <div>
                    @if($stageStatus == 'correct')
                     <span class=' text-slate-500 font-bold text-md m-10'>Your spelling was spot on!</span>
                    <div class=" text-green-700 font-extrabold text-5xl">
                        {{ strtolower($stageWord) }}
                    </div>
                    @else
                    <span class='text-slate-500 font-bold text-md m-10'>Your spelling is was little bit off</span>
                    <div class=" text-red-700 font-extrabold text-5xl">
                        {{ strtolower($stageWord) }}
                    </div>
                    @endif
                </div>
                
            </div>
        </div>

    



        <!-- CORRECT OVERLAY -->
        <div x-show="showCorrect" 
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            style="display: none;"
            class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-green-600 pointer-events-none">
            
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

        <!-- INCORRECT OVERLAY -->
        <div x-show="showWrong" 
            x-transition:enter="transition opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition opacity ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            style="display: none;"
            class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-red-600 pointer-events-none" >
            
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

        <div x-show="showTimeUp" 
            x-transition:enter="transition opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition opacity ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            style="display: none;"
            class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-red-600 pointer-events-none">
            
            <div x-show="showTimeUp"
                x-transition:enter="transition transform cubic-bezier(0.175, 0.885, 0.32, 1.275) duration-500 delay-100"
                x-transition:enter-start="scale-50 opacity-0"
                x-transition:enter-end="scale-100 opacity-100"
                class="flex items-center justify-center w-64 h-64 bg-white rounded-full shadow-2xl"
                style="animation: pulse-fast-pure 1s ease-in-out infinite; animation-delay: 400ms;">
                
                <svg class="w-40 h-40 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <!-- Clock Circle & Hands -->
                    <circle cx="12" cy="13" r="8" stroke-width="2" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4l2.5 2.5" />
                    <!-- Alarm Bells -->
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3L2 6M19 3l3 3" />
                </svg>
                    
            </div>
            
            <span class="mt-8 text-7xl font-black text-white tracking-wider drop-shadow-md">TIME'S UP!</span>
        </div>

        <!-- Hidden Audio Elements -->
        <div wire:ignore>
            <audio x-ref="audioCorrect" src="{{ asset('storage/correct.mp3') }}"></audio>
            <audio x-ref="audioWrong" src="{{ asset('storage/answer-wrong.mp3') }}"></audio>
            <audio x-ref="audioTimeUp" src="{{ asset('storage/ringing.mp3') }}"></audio>
        </div>

        <style>
            @keyframes pulse-fast-pure {
                0%, 100% { transform: scale(1); opacity: 1; }
                50% { transform: scale(0.93); opacity: 0.4; }
            }
        </style>
    </div>
    @else
        <div class="min-h-screen max-h-screen flex items-center justify-center">
            <img src="{{ asset('storage/bee2.png') }}"  class="h-100 object-contain pb-0">
        </div>
    @endif

    
</div>