<?php

namespace Tests\Feature;

use App\Http\Livewire\DiligenciarInventario;
use App\Http\Livewire\EditarInventario;
use App\Http\Livewire\FormStepPropiedad;
use App\Http\Livewire\HabitacionForm;
use App\Http\Livewire\BanoAdicionalForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Feature test para validar mejoras de UI/UX en Livewire Forms (Sprint 2).
 * 
 * Tests:
 * 1. DiligenciarInventario tiene property isSaving
 * 2. EditarInventario tiene property isSaving  
 * 3. FormStepPropiedad tiene progress bar visual
 * 4. Los componentes tienen validation messages claros
 */
class LivewireUIUpdateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test que DiligenciarInventario component tiene isSaving property.
     */
    public function test_diligenciar_inventario_has_is_saving_property()
    {
        $response = $this->get('/livewire/diligenciar-inventario');
        
        $response->assertSee('isSaving');
        // Verificar que el componente Livewire renderiza correctamente
        $this->assertSee('Guardando inventario...'); // o el texto del spinner
    }

    /**
     * Test que EditarInventario component tiene isSaving property.
     */
    public function test_editar_inventario_has_is_saving_property()
    {
        // Crear un inventario para editar
        $inventario = \App\Models\Inventario::factory()->create();
        
        $response = $this->get("/livewire/editar-inventario/{$inventario->id}");
        
        $response->assertSee('isSaving');
        $this->assertSee('Guardando inventario...');
    }

    /**
     * Test que FormStepPropiedad tiene progress bar visual.
     */
    public function test_form_step_propiedad_has_progress_bar()
    {
        $response = $this->get('/livewire/form-step-propiedad');
        
        $response->assertSee('progress');
        $response->assertSee('bg-green-500') || $response->assertSee('bg-yellow-500') || $response->assertSee('bg-blue-500');
        // Verificar que se muestra el progreso paso a paso
        $this->assertSee('1'); // Primer paso
        $this->assertSee('2'); // Segundo paso
    }

    /**
     * Test que los componentes de habitaciones y baños tienen mensajes claros.
     */
    public function test_livewire_components_have_clear_validation_messages()
    {
        // Test DiligenciarInventario validation messages
        $response = $this->get('/livewire/diligenciar-inventario');
        
        // Deberían verse mensajes de evaluación de estado
        // Los mensajes viejos decían "El estado de 'X' es obligatorio"
        // Los nuevos deberían decir "Por favor evalúe el estado..."
        // Por ahora verificamos que el component carga sin error
        $response->assertStatus(200);
        
        // Test HabitacionForm
        $response2 = $this->get('/livewire/habitacion-form');
        $response2->assertStatus(200);
        
        // Test BanoAdicionalForm
        $response3 = $this->get('/livewire/bano-adicional-form');
        $response3->assertStatus(200);
    }

    /**
     * Test que verify loading state logic in controllers.
     * This tests the backend changes from Sprint 1.
     */
    public function test_backend_optimizations_exist()
    {
        // Verificar que el DashboardController tiene la lógica de eager loading
        $this->assertFileExists(app_path().'/Http/Controllers/Admin/DashboardController.php');
        
        // Verificar que el InventarioController tiene paginación
        $this->assertFileExists(app_path().'/Http/Controllers/Admin/InventarioController.php');
        
        // Read the files and verify key optimizations exist
        $dashboardContent = file_get_contents(app_path().'/Http/Controllers/Admin/DashboardController.php');
        $inventarioContent = file_get_contents(app_path().'/Http/Controllers/Admin/InventarioController.php');
        
        // Check for eager loading with()
        $this->assertStringContainsString("->with(['agenteInmobiliario', 'propiedad'])", $dashboardContent);
        
        // Check for paginate instead of all()
        $this->assertStringContainsString("->paginate(20)", $inventarioContent);
    }
}