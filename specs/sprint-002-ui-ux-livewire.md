# Specification: Sprint 2 - UI/UX Livewire Forms

## Sprint Information
- **Sprint Number**: 2
- **Title**: UI/UX Improvements in Livewire Forms
- **Duration**: 1 week (5 working days)
- **Start Date**: 2026-11-05
- **End Date**: 2026-11-11
- **Objective**: Mejorar la experiencia de usuario en todos los formularios Livewire del sistema
- **Success Metric**: Usability score improved, validation messages clearer, zero confusion on field states

## Background/Context
Los formularios Livewire en este proyecto usan validaciones `required|in:Bueno,Regular,Malo,N/A` en muchos campos. Los usuarios a veces confunden si un campo es obligatorio o si deben evaluar su condición. Además, los forms largos no muestran feedback de loading y los mensajes de error no son consistentes en español.

## Stories (Historias de Usuario)

### Story 2.1: Loading States en Forms Largos
- **Title**: Add loading state feedback en Livewire forms
- **Description**: Los formularios de diligenciamiento de inventario (especialmente `DiligenciarInventario.php` y `EditarInventario.php`) no muestran indicador de carga al guardar, causando incertidumbre al usuario si el proceso terminó o hubo error.
- **Acceptance Criterion**:
  - [ ] Agregar `public $isSaving = false` property en componentes largos
  - [ ] Setear `$this->isSaving = true` al iniciar `guardar()` method
  - [ ] Setear `$this->isSaving = false` al terminar (success o error)
  - [ ] Agregar `@if($isSaving)` en la vista para mostrar spinner/texto "Guardando..."
  - [ ] Probar que no se dispare validación doble cuando isSaving=true

### Story 2.2: Mensajes de Validación Claros para Estados de Inspección
- **Title**: Clear validation messages for Bueno/Regular/Malo/N/A states
- **Description**: Los mensajes actuales "El estado de 'X' es obligatorio" son confusos porque el usuario ya sabe que es requerido (viene de `required`). El mensaje debe indicar que debe EVALUAR el estado.
- **Acceptance Criterion**:
  - [ ] Revisar y mejorar `$messages` arrays en componentes con `required|in:Bueno,Regular,Malo,N/A`
  - [ ] Cambiar mensaje a: "Por favor evalúe el estado de este campo (Bueno/Regular/Malo/N/A)"
  - [ ] Mantener compatibilidad con mensajes de `required` si campo queda vacío
  - [ ] Aplicar a todos los componentes que tengan este patrón: `DiligenciarInventario.php`, `EditarInventario.php`, `FormStepPropiedad.php`, `HabitacionForm.php`, `BanoAdicionalForm.php`

### Story 2.3: Progress Visual en FormStepPropiedad
- **Title**: Improved progress bar visual en propiedad form
- **Description**: El `FormStepPropiedad.php` tiene progreso numérico pero podría ser más evidente visualmente para el usuario.
- **Acceptance Criterion**:
  - [ ] Mejorar el componente para mostrar barra de progreso CSS con colores (verde/amarillo/rojo según avance)
  - [ ] Mostrar porcentaje "X de Y pasos completados"
  - [ ] No romper navegación entre pasos (`incrementSteps()`, `decrementSteps()`)
  - [ ] Agregar clase `progress-bar` o similar en la vista `livewire.form-step-propiedad`

### Story 2.4: Error States y Feedback de Campo en Livewire
- **Title**: Better error states y campo resaltado en Livewire
- **Description**: Cuando un campo falla validación, Livewire añade clases CSS pero podrían ser más visibles y tener mensajes inline mejor ubicados.
- **Acceptance Criterion**:
  - [ ] Agregar `wire:error` directives o `@error` en vistas para mensajes inline
  - [ ] Agregar `has-error` class a campos que fallaron validación (Livewire ya lo hace, pero verificar consistencia)
  - [ ] Mejorar mensajes `validationAttributes` para ser más descriptivos en español
  - [ ] Probar llenando campos obligatorios y dejando vacíos para ver mensajes claros

## Technical Tasks

### Task 2.1: Agregar loading state a DiligenciarInventario.php
**Archivo**: `app/Http/Livewire/DiligenciarInventario.php`

**Cambios propuestos**:
```php
// Agregar al inicio de la clase (después de use statements)
use Livewire\Component;

// Agregar property después de $paso = 1
public $paso = 1;
public $isSaving = false;  // NEW: loading state

// En el método guardarInventario(), modificar el inicio:
public function guardarInventario(): void
{
    $this->isSaving = true;  // NEW: start loading
    $this->validate();       // existing validation
    $this->validarCamposInspeccion();
    
    try {
        DB::beginTransaction();
        // ... existing logic ...
        session()->flash('message', 'Inventario guardado exitosamente.');
        $this->dispatchBrowserEvent('notify', ['message' => 'Inventario guardado correctamente', 'type' => 'success']);
        $this->dispatchBrowserEvent('redirect', ['url' => route('inventarios.index')]);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error al guardar inventario: ' . $e->getMessage());
        $this->dispatchBrowserEvent('notify', [
            'message' => 'Error al guardar el inventario: ' . $e->getMessage(),
            'type' => 'error'
        ]);
    } finally {
        $this->isSaving = false;  // NEW: end loading
    }
}
```

**Vista change** (en `livewire.diligenciar-inventario.blade.php`):
```blade
@if($isSaving)
    <div class="border-t p-4 bg-blue-50">
        <p class="text-blue-800 text-sm font-medium mb-2">Guardando inventario...</p>
        <div class="flex justify-center">
            <div class="spinner border-4 border-blue-500 border-t-0 rounded-full w-6 h-6 animate-spin mx-auto"></div>
        </div>
    </div>
@endif
```

### Task 2.2: Mejorar mensajes de validación en componentes

**Componentes a actualizar**:
1. `DiligenciarInventario.php` - `$messages` array
2. `EditarInventario.php` - `$messages` array  
3. `FormStepPropiedad.php` - `$messages` array
4. `HabitacionForm.php` - `$messages` array
5. `BanoAdicionalForm.php` - `$messages` array

**Patrón de mensaje a cambiar**:
```php
// ANTES:
'protected $messages = [
    'required' => 'El campo :attribute es obligatorio.',
    'in' => 'El campo :attribute contiene un valor no válido.',
];

// DESPUÉS - para campos con in:Bueno,Regular,Malo,N/A:
'protected $validationAttributes = [
    // ... existing attributes
];

// Y en las validaciones donde corresponda:
// "valoresCampos.campo.required" -> "Por favor evalúe el estado de este campo (Bueno/Regular/Malo/N/A)"
```

### Task 2.3: Progress bar visual en FormStepPropiedad
**Archivo**: `app/Http/Livewire/FormStepPropiedad.php`

**Cambios propuestos**:
```php
// Agregar property after currentStep
public int $currentStep = 1;
public string $progressClass = 'bg-green-500'; // cambiar dinámicamente

public function updateProgressClass(): string
{
    $total = count($this->stepsConfig());
    $percentage = ($this->currentStep / $total) * 100;
    
    if ($percentage >= 80) {
        return 'bg-green-500';
    } elseif ($percentage >= 50) {
        return 'bg-yellow-500';
    } else {
        return 'bg-blue-500';
    }
}
```

### Task 2.4: Consolidar validationAttributes y messages
Crear un trait o clase compartida para evitar duplicar mensajes de validación en múltiples componentes Livewire.

## Definition of Done (Hecho)

### Criterios de Aceptación Globales
- [ ] Spinner de loading visible al guardar en `DiligenciarInventario` y `EditarInventario`
- [ ] Mensajes de validación cambiados a "Por favor evalúe el estado..." en campos Bueno/Regular/Malo/N/A
- [ ] Progress bar visual visible en `FormStepPropiedad` con colores según avance
- [ ] Zero JavaScript errors en consola al interactuar con forms
- [ ] Los mensajes en español son consistentes (mismo tono y estructura)
- [ ] No se rompió navegación entre pasos en multi-step forms

### Code Quality Checks
- [ ] Paseo `php artisan validate:projected-routes` (o similar)
- [ ] Comments en español añadidos explicando cambios de UI
- [ ] Código sigue convención: nombres en inglés, comentarios en español
- [ ] Tests unitarios creados (ver sección de tests abajo)

## Risks & Mitigations

| Riesgo | Probabilidad | Impacto | Mitigation |
|--------|-------------|---------|------------|
| Usuario confuso con nuevo mensaje de validación | Baja | Media | Hacer test con usuarios reales o QA internal |
| Spinner de loading se queda permanentemente visible | Baja | Alta | Asegurar que `finally` siempre setea `isSaving = false` |
| Progress bar colores no son accesibles | Media | Baja | Verificar contraste de colores, usar clases Tailwind accesibles |
| Mensajes muy largos para campos pequeños | Baja | Baja | Acortar mensajes o hacerlos condicionales según espacio disponible |

## Files to Modify (Archivos a Modificar)

1. `app/Http/Livewire/DiligenciarInventario.php` - Task 2.1 (loading state)
2. `app/Http/Livewire/EditarInventario.php` - Task 2.2 (validation messages)
3. `app/Http/Livewire/FormStepPropiedad.php` - Task 2.3 (progress bar) y Task 2.4
4. `app/Http/Livewire/HabitacionForm.php` - Task 2.2
5. `app/Http/Livewire/BanoAdicionalForm.php` - Task 2.2
6. `resources/views/livewire/*.blade.php` - Views correspondientes (add loading state, error messages)

## Acceptance Test Plan

1. **Antes** de los cambios:
   - Abrir form `diligenciar-inventario`
   - Clic en "Guardar" sin llenar nada
   - Observar comportamiento (spinner? mensaje? error?)

2. **Después** de los cambios:
   - Mismos pasos
   - Verificar spinner aparece y desaparece
   - Verificar mensaje cambió a "Por favor evalúe el estado..."
   - Probar `FormStepPropiedad` y ver progress bar con colores
   - Probar `HabitacionForm` y `BanoAdicionalForm` con mensajes consistentes

---

*Spec created: 2026-10-27*
*Sprint assigned: Sprint 2*
*Owner: Development Team*
*Related: MEMORY.md section "Sprints Realizados"*