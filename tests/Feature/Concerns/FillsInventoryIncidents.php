<?php

namespace Tests\Feature\Concerns;

use App\Http\Livewire\DiligenciarInventario;
use App\Models\Apartment;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * Helpers para llenar el formulario de inventario con una incidencia (sprint 7).
 * Requiere en la clase: $agente, $plantilla, $condominio y $owner.
 */
trait FillsInventoryIncidents
{
    /** Formulario en el paso 3 con la puerta en "Malo" y la incidencia completa para crear el PQRS. */
    protected function conIncidenciaEnPuerta(array $datos = []): Testable
    {
        $this->actingAs($this->agente);
        $componente = Livewire::test(DiligenciarInventario::class)->call('seleccionarPlantilla', $this->plantilla->id);

        foreach (array_merge($this->datosBasicos(), $datos) as $campo => $valor) {
            $componente->set("inventario.{$campo}", $valor);
        }

        $componente->call('irAPaso', 3)->assertHasNoErrors();
        $componente->set('valores.' . $this->claveDe($componente, 'Habitación Adicional 1') . '.puerta', 'Malo');
        $uuid = array_key_first($componente->get('incidencias'));

        return $componente->call('editarIncidencia', $uuid)
            ->set("incidencias.{$uuid}.description", 'La puerta no cierra')
            ->set("incidencias.{$uuid}.category", 'Carpinteria')
            ->set("incidencias.{$uuid}.issue_type", 'Puerta dañada');
    }

    protected function guardar(Testable $componente): Testable
    {
        return $componente->call('cerrarIncidencia')->call('irAPaso', 4)->set('tiene_vehiculos', 'No')->call('irAPaso', 5)->call('guardarInventario');
    }

    protected function apartamento(): Apartment
    {
        return Apartment::create([
            'owner_id' => $this->owner->id,
            'condominio_id' => $this->condominio->id,
            'grouping_type' => 'tower',
            'bloque' => '10',
            'numero_apartamento' => '202',
        ]);
    }

    protected function claveDe(Testable $componente, string $titulo): string
    {
        return collect($componente->get('secciones'))->firstWhere('titulo', $titulo)['key'];
    }

    protected function datosBasicos(): array
    {
        return [
            'inventory_type' => 'move_in',
            'condominio' => (string) $this->condominio->id, 'numero_contrato' => 'CTA-326', 'fmi' => '060-397363',
            'arrendatario' => 'Juan Castro', 'numero_identificacion_arrendatario' => '1077084200',
            'corre_electronico_arrendatario' => 'juan@cartagenanorte.test', 'inmueble' => 'PL 10-202',
            'numero_inmueble' => '296', 'torre' => '10', 'numero_apartamento' => '202', 'metros' => '71',
            'aires_acondicinados' => '2', 'controles_aires_acondicinados' => '2', 'ventiladores' => '0',
            'numero_de_llaves' => '2', 'numero_de_llaves_depositos' => '0', 'numero_de_llaves_habitaciones' => '2',
            'lectura_medidor_luz' => '12345', 'lectura_medidor_agua' => '678.5', 'lectura_medidor_gas' => '90',
        ];
    }

    protected function usuario(string $rol): User
    {
        $user = User::create(['name' => $rol, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('x')]);
        $user->assignRole($rol);

        return $user;
    }
}
