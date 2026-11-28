<?php

namespace Database\Seeders;

use App\Models\BeeWord;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use League\Csv\Reader;

class BeeWordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csv = Reader::from(storage_path('app/public/words2.csv'), 'r');
        $csv->setHeaderOffset(0); // baris pertama = header

        foreach ($csv->getRecords() as $row) {
            BeeWord::updateOrCreate(
                ['word' => $row['word']], // cek duplikat berdasarkan SKU
                [
                    'word'  => $row['word'],
                    'ipa_uk'  => $row['ipa_uk'],
                    'ipa_us'  => $row['ipa_us'],
                    'pronunciation'  => $row['pronunciation'],
                    'common_meaning' => $row['common_meaning'],
                    'level'  => $row['level'],
                    'bee_code' => $row['rand_code'],
                ]
            );
        }
    }
}
