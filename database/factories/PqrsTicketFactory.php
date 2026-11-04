<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
use App\Models\PqrsTicket;

$factory->define(PqrsTicket::class, function ($factory) {
    $faker = \Faker\Generator::create();
    return [
        'ticket_number' => 'PQRS-' . strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6)) . '-' . date('Y'),
        'description' => $faker->sentence,
        'category' => $faker->randomElement(['General', 'Mantenimiento', 'Queja', 'Sugerencia']),
        'issue_type' => $faker->randomElement(['Requerimiento técnico', 'Diagnóstico', 'Cotización', 'Trabajo']),
        'status' => 'created',
        'priority' => $faker->randomElement(['low', 'medium', 'high']),
        'tenant_name' => $faker->name,
        'tenant_document_number' => $faker->bothify('########'),
        'tenant_email' => $faker->safeEmail,
        'tenant_phone' => $faker->bothify('#######'),
        'condominium_id' => $faker->numberBetween(1, 10),
        'block' => $faker->randomElement(['A', 'B', 'C', '']),
        'apartment_number' => $faker->bothify('###'),
        'owner_id' => $faker->numberBetween(1, 5),
    ];
});