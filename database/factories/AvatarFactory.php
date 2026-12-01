<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Anagrafe\Persona\Models\Avatar;
use App\Anagrafe\Persona\Models\Persona;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Avatar>
 */
final class AvatarFactory extends Factory
{
    protected $model = Avatar::class;

    public function definition(): array
    {
        return [
            'persona_id' => fn (): Factory => Persona::factory(),
            'avatar_path' => fn (array $attributes): string => "persone/{$attributes['persona_id']}.jpg",
            'photo_id' => null,
            'scattata_il' => null,
        ];
    }
}
