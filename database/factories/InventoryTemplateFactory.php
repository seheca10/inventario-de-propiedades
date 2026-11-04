<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
use App\Models\InventoryTemplate;
use Faker\Generator as FakerGenerator;

$factory->define(InventoryTemplate::class, function (FakerGenerator $faker): array {
    return [
        'nombre' => $faker->word,
        'condominio_id' => $faker->numberBetween(1, 10),
        'tipo_de_propiedad' => $faker->randomElement(['Apartamento', 'Casa']),
        'numero_habitaciones' => $faker->numberBetween(1, 5),
        'numero_banos' => $faker->numberBetween(1, 3),
    ];
});