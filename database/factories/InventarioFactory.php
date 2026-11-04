<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
use App\Models\Inventario;
use Faker\Generator as FakerGenerator;

$factory->define(Inventario::class, function (FakerGenerator $faker) {
    return [
        'user_id' => 1,
        'tipo_de_propiedad' => $faker->randomElement(['Apartamento', 'Casa']),
        'fecha' => $faker->date('Y-m-d'),
        'condominio' => '',
        'numero_contrato' => $faker->bothify('CON-###'),
        'arrendatario' => $faker->name,
        'nombre_asesor' => $faker->name,
        'direccion' => 'Anillo Vial Km 12 / Anillo vial Km 8',
        'garaje' => $faker->randomElement(['Sí', 'No']),
        'deposito' => $faker->randomElement(['Sí', 'No']),
        'inmueble' => $faker->randomElement(['Apartamento', 'Casa', 'Local']),
        'alcobas' => $faker->numberBetween(1, 5),
        'banos' => $faker->numberBetween(1, 3),
        'patio' => $faker->randomElement(['Sí', 'No']),
        'jardin' => $faker->randomElement(['Sí', 'No']),
        'metros' => $faker->numberBetween(50, 500),
        'tipo_de_contrato' => $faker->randomElement(['Arrendamiento', 'Venta']),
        'fmi' => $faker->bothify('FMI-###'),
        'numero_identificacion_arrendatario' => $faker->bothify('#######'),
        'corre_electronico_arrendatario' => $faker->safeEmail,
        'torre' => $faker->randomElement(['A', 'B', 'C', '']),
        'numero_apartamento' => $faker->randomElement(['101', '202', '303', '']),
        'alcoba_de_servicio' => $faker->randomElement(['Sí', 'No']),
        'bano_de_servicio' => $faker->randomElement(['Sí', 'No']),
        'sala_de_tv' => $faker->randomElement(['Sí', 'No']),
        'aires_acondicinados' => $faker->numberBetween(0, 5),
        'controles_aires_acondicinados' => $faker->numberBetween(0, 5),
        'ventiladores' => $faker->numberBetween(0, 10),
        'calentador_de_agua' => $faker->randomElement(['Sí', 'No']),
        'calentador_de_gas' => $faker->randomElement(['Sí', 'No']),
        'numero_de_llaves' => $faker->numberBetween(1, 20),
        'numero_de_llaves_depositos' => $faker->numberBetween(0, 10),
        'numero_de_llaves_habitaciones' => $faker->numberBetween(0, 10),
        'lectura_medidor_luz' => $faker->numberBetween(0, 10000),
        'lectura_medidor_agua' => $faker->numberBetween(0, 10000),
        'lectura_medidor_gas' => $faker->numberBetween(0, 10000),
        'evidencia_lectura_medidor_luz' => $faker->optional($faker->imageUrl),
        'evidencia_lectura_medidor_agua' => $faker->optional($faker->imageUrl),
        'evidencia_lectura_medidor_gas' => $faker->optional($faker->imageUrl),
        'estado' => 1,
    ];
});