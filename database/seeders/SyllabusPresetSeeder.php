<?php

namespace Database\Seeders;

use App\Models\SyllabusPreset;
use App\Support\Documents\PupSyllabusTemplate;
use Illuminate\Database\Seeder;

class SyllabusPresetSeeder extends Seeder
{
    public function run(): void
    {
        SyllabusPreset::updateOrCreate(
            ['key' => SyllabusPreset::DEFAULT_KEY],
            [
                'name' => 'PUP Course Syllabus',
                'course_code' => null,
                'program_key' => null,
                'structure' => PupSyllabusTemplate::structure(),
                'version' => 1,
                'is_default' => true,
            ],
        );
    }
}
