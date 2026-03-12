<?php

namespace Database\Factories;

use App\Models\ElectoralRecord;
use App\Models\Table;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ElectoralRecord>
 */
class ElectoralRecordFactory extends Factory
{
    protected $model = ElectoralRecord::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $women_votes = rand(1000, 5000);
        $men_votes = rand(1000, 5000);
        $women_array = $this->divideIntoRandomParts($women_votes, 4); // 0=Validos 1=Blancos 2=Nulos 3=Sin usar
        $men_array = $this->divideIntoRandomParts($men_votes, 4); // 0=Validos 1=Blancos 2=Nulos 3=Sin usar

        return [
<<<<<<< Updated upstream
            'table_id' => $this->faker->unique()->randomElement(Table::pluck('id')->toArray()),
            'image' => 'images/storage/uploads/acta-electoral-test.png',
            //'code' => $this->faker->unique()->word(),
            'qualified_electors' => $women_votes + $men_votes,
            'ballots_in_departmental_amphora' => $women_array[0] + $women_array[1] + $women_array[2] + $men_array[0] + $men_array[1] + $men_array[2],
            'departmental_unused_ballots' => $women_array[3] + $men_array[3],

            'valid_votes_women' => $women_array[0],
            'blank_votes_women' => $women_array[1],
            'null_votes_women' => $women_array[2],

            'valid_votes_men' => $men_array[0],
            'blank_votes_men' => $men_array[1],
            'null_votes_men' => $men_array[2],

            'verified' => 1, //$this->faker->numberBetween(0, 1),
=======
            'table_id' => Table::inRandomOrder()->value('id'),
            'image' => $this->faker->imageUrl(),
            'code' => $this->faker->unique()->word(),
            'qualified_electors' => $this->faker->numberBetween(1000, 5000),
            'ballots_in_national_amphora' => $this->faker->numberBetween(500, 2000),
            'ballots_in_departmental_amphora' => $this->faker->numberBetween(500, 2000),
            'national_unused_ballots' => $this->faker->numberBetween(10, 100),
            'departmental_unused_ballots' => $this->faker->numberBetween(10, 100),
            'verified' => $this->faker->boolean(),
>>>>>>> Stashed changes
            'state' => 'ACTIVO',
            'slug' => Str::uuid(),  // Genera un UUID único
        ];
    }

    private function divideIntoRandomParts(int $total, int $partsCount): array
    {
        $parts = [];
        $remaining = $total;

        for ($i = 0; $i < $partsCount - 1; $i++) {
            $max = $remaining - ($partsCount - $i - 1);
            $part = rand(1, $max);
            $parts[] = $part;
            $remaining -= $part;
        }

        $parts[] = $remaining; // Asegurar que el total se divida correctamente

        return $parts;
    }
}
