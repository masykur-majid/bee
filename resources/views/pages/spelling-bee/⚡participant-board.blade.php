<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div>
    <div class="flex flex-col items-center">
        <img src="{{ asset('storage/spellingbee.png') }}"  class="h-48 w-80 object-contain pb-0">
        Detail Siswa
        <div class="flex flex-row">
            <div class="border-2">Avatar Siswa</div>
            <div class="border-2">
                <div>Nama Siswa</div>
                <div>Asal Kelas</div>
                <div>Score Siswa</div>
            </div>
        </div>
        <div>
            <button>Correct</button>
            <button>Incorrect</button>
        </div>
    </div>
</div>