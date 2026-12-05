<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
use App\Models\AgenteInmobiliario;
use Faker\Generator as FakerGenerator;

$factory->define(AgenteInmobiliario::class, function (FakerGenerator $faker): array {
    return [
        'user_id' => 1,
        'nombre' => $faker->name,
        'identificacion' => $faker->bothify('#########'),
        'telefono' => $faker->bothify('#######'),
    ];
});