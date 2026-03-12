<?php

namespace Database\Factories;

use App\Models\Candidate;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\ElectoralRecord;
use App\Models\Vote;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vote>
 */
class VoteFactory extends Factory
{
    protected $model = Vote::class;
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $candidates = [0, 1, 2, 3, 4, 5];
        $votes = [];
        foreach (ElectoralRecord::all() as $id => $er) {
            $quantity = $this->divideIntoRandomParts($er->qualified_electors, 6);
            foreach ($candidates as $candidate) {
                array_push($votes, [
                    'candidate_id' => $candidate,
                    'electoral_record_id' => $er->id,
                    'quantity' => $quantity[$candidate],
                    'state' => 'ACTIVO',
                    'slug' => Str::uuid()
                ]);
            }
        }
        return $votes;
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
