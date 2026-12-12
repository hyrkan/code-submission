<?php

namespace Database\Seeders;

use App\Models\Year;
use App\Models\Section;
use Illuminate\Database\Seeder;

class YearSectionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $years = [
            '1st Year',
            '2nd Year',
            '3rd Year',
            '4th Year',
        ];

        $sections = ['A', 'B', 'C', 'D'];

        foreach ($years as $yearName) {
            $year = Year::firstOrCreate(
                ['name' => $yearName],
                ['is_archived' => false]
            );

            foreach ($sections as $sectionName) {
                Section::firstOrCreate(
                    [
                        'name' => "Section {$sectionName}",
                        'year_id' => $year->id,
                    ],
                    ['is_archived' => false]
                );
            }
        }
    }
}