<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Guarded('id')]
class BeeWordJunior extends Model
{
    /** @use HasFactory<\Database\Factories\BeeWordJuniorFactory> */
    use HasFactory;
    
    // protected static function booted()
    // {
    //     static::creating(function (BeeWordJunior $word){
    //         //hitung jumlah huruf dari kata yang diinput
    //         $length = mb_strlen(trim($word->word));

    //         $category = '';
    //         if($length >= 3 && $length <= 4){
    //             $category = 'A';
    //         }
    //         elseif($length >= 5 && $length <= 6){
    //             $category = 'B';
    //         }
    //         elseif($length >= 7 && $length <= 8){
    //             $category = 'C';
    //         }
    //         elseif($length >= 9 && $length <= 10){
    //             $category = 'D';
    //         }
    //         elseif($length >= 11 && $length <= 12){
    //             $category = 'E';
    //         }
    //         elseif($length > 12 ){
    //             $category = 'F';
    //         }
    //         else{
    //             $category = 'X';
    //         }

    //         $lastWordInACategory = $word::query()->where('bee_code', 'like', $category.'%')
    //                                         ->selectRaw('MAX(CAST(SUBSTRING(bee_code, 2) AS INTEGER)) as max_number')
    //                                         ->value('max_number');

    //         $nextNumber = $lastWordInACategory ? $lastWordInACategory + 1 : 1;

    //         $word->bee_code = $category.$nextNumber;
    //     });
    // }
}
