<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'Title' => fake()->sentence(4),
            'Types' => 'Internal Memo (Informational)',
            'Description' => fake()->paragraph(),
            'File_Path' => null,
            'Status' => 'Pending',
            'Uploaded_By' => User::factory(),
        ];
    }
}
