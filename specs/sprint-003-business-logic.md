# Specification: Sprint 3 - Business Logic and Validations

## Sprint Information
- **Sprint Number**: 3
- **Title**: Business Logic and Validations Consolidation
- **Duration**: 1 week (5 working days)
- **Start Date**: 2026-11-12
- **End Date**: 2026-11-18
- **Objective**: Consolidar lógica de negocio, corregir validaciones duplicadas, definir políticas de autorización y limpiar código debug
- **Success Metric**: Zero validaciones duplicadas, policies definidas, typo corregido, zero dd() en código producción

## Background/Context
Durante la revisión inicial del proyecto se identificaron varios problemas de lógica de negocio que deben corregirse:

1. **Validación duplicada en PqrsTicket**: El modelo tiene `boot()` generando `ticket_number` aleatorio y el observer `PqrsTicketObserver` generando uno determinista. La lógica ya debería estar solo en el observer (migrado anteriormente pero boot aún permanece).

2. **Typo en nomenclatura**: La tabla `agente_inmobiliairios` tiene "inmobiliairios" en lugar de "inmobiliarios". Esto causa confusión y debe corregirse con una migration cuidadosa (sin downtime en producción).

3. **Políticas de autorización vacías**: `AuthServiceProvider::boot()` solo tiene `$this->registerPolicies()` pero no hay mapeos de policies específicas (UserPolicy, InventarioPolicy, PqrsTicketPolicy, etc.).

4. **Code debug residual**: Varios controllers y Livewire components tienen `dd()` comentarios o lógica de debug en código que fue a producción.

## Stories (Historias de Usuario)

### Story 3.1: Consolidar ticket_number generation en PqrsTicket
- **Title**: Remove duplicate ticket_number generation from PqrsTicket::boot()
- **Description**: El modelo `PqrsTicket::boot()` genera `ticket_number` usando `str_shuffle()` aleatorio, pero ya se migró la lógica al observer `PqrsTicketObserver` que genera uno determinista (`PQRS-YYYY-NNNNN`). Remover el boot() para evitar comportamientos inconsistentes y mantenimiento confuso.
- **Acceptance Criterion**:
  - [ ] Remover o commented el static::created block en PqrsTicket.php que genera ticket_number aleatorio
  - [ ] Confirmar que PqrsTicketObserver creado(event) genera correctamente el ticket_number determinista
  - [ ] Verificar que ningún otro código depende del boot() aún
  - [ ] Ejecutar migración y verificar que nuevos tickets tienen formato PQRS-YYYY-NNNNN

### Story 3.2: Arreglar typo en tabla agente_inmobiliairios
- **Title**: Fix typo: agente_inmobiliairios → agente_inmobiliarios
- **Description**: La tabla de migración `2024_02_14_004138_create_agente_inmobiliairios_table.php` usa "inmobiliairios" (con typo) en lugar de "inmobiliarios". Esto afecta consistencia y podría afectar queries futuras. Requerimos migration que renombre la tabla sin downtime.
- **Acceptance Criterion**:
  - [ ] Crear migration `rename_table` de `agente_inmobiliairios` a `agente_inmobiliarios`
  - [ ] Actualizar todos los `use App\Models\AgenteInmobiliario` imports (el modelo ya usa nombre correcto, solo la tabla está mal)
  - [ ] Verificar que ninguna query raw usa el nombre antiguo de tabla
  - [ ] Probar en entorno staging antes de producción

### Story 3.3: Definir políticas de autorización (Policies)
- **Title**: Create and register Laravel Policies for key models
- **Description**: Las policies de autorización no están definidas. Se necesitan policies para: User, Inventario, PqrsTicket, Propiedad, Owner, Tenant. Esto permitirá usar gates en vistas y routes (`can:panel.admin`, `can:inventario.edit`, etc.).
- **Acceptance Criterion**:
  - [ ] Crear `app/Policies/UserPolicy.php` con métodos: viewAny, view, create, update, delete
  - [ ] Crear `app/Policies/InventarioPolicy.php` con métodos relacionados a inventario
  - [ ] Crear `app/Policies/PqrsTicketPolicy.php` con métodos: view, assign, quote, approve, reject, close
  - [ ] Crear `app/Policies/PropiedadPolicy.php` con métodos: view, edit (solo dueño/agente)
  - [ ] Crear `app/Policies/OwnerPolicy.php` con métodos: view, manage
  - [ ] Crear `app/Policies/TenantPolicy.php` con métodos: view, edit (solo dueño)
  - [ ] Registrar todas las policies en `AuthServiceProvider::boot()` usando `$this->registerPolicies()`
  - [ ] Agregar gates a rutas críticas (verificar que `can:` funciona)

### Story 3.4: Remover código debug residual (dd, dump, etc.)
- **Title**: Clean up debug code from controllers and Livewire components
- **Description**: Varios archivos tienen comentarios `// dd($this->...)` o `// Realizar algún proceso con el archivo dd($this->fotico)` que fueron a producción. Deben removerse o reemplazarse por logging adecuado.
- **Acceptance Criterion**:
  - [ ] Revisar y remover todos los `dd()` comments en:
    - `app/Http/Controllers/Admin/DashboardController.php`
    - `app/Http/Controllers/Admin/InventarioController.php`
    - `app/Http/Controllers/Admin/PqrsController.php`
    - `app/Http/Livewire/*.php`
    - `app/Http/Livewire/Pqrs/*.php`
  - [ ] Reemplazar `dd()` comments por `Log::debug()` si es necesario para futura depuración
  - [ ] Verificar que `MultiStepForm::submit()` ya no tiene `dd($this->fotico)`
  - [ ] Ejecutar `php artisan tinker` quick test para confirmar que los flows aún funcionan

### Story 3.4: Agregar tests unitarios Sprint 3
- **Title**: Validate all Sprint 3 changes with tests
- **Description**: Crear tests unitarios que validen que:
  - Los tickets se generan con formato correcto
  - Las policies existen y funcionan
  - Los typo fixes no rompieron nada
  - El código debug fue removido

## Technical Tasks

### Task 3.1: Remover duplicate ticket_number generation en PqrsTicket
**Archivo**: `app/Models/PqrsTicket.php`

**Cambios propuestos**:
```php
// ACTUAL (líneas 36-45):
protected static function boot()
{
    parent::boot();

    static::created(function ($ticket) {
        $ticket->update([
            'ticket_number' => 'PQRS-' . strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6)) . '-' . date('Y')
        ]);
    });
}

// MEJORA: Remover o commented el bloque boot() completo
// OPTIONAL: Si se quiere mantener como fallback, cambiar a:
protected static function boot(): void
{
    parent::boot();
    
    // NOTE: ticket_number generation moved to PqrsTicketObserver@created()
    // This boot() block removed to avoid duplicate generation.
    // The observer generates deterministic: PQRS-YYYY-NNNNN
    // Leaving this commented for reference but not executing:
    // static::created(function ($ticket) {
    //     $ticket->ticket_number = $ticket->generateTicketNumber();
    // });
}
```

**Justificación**: Evita que se genere ticket_number dos veces (una en boot, otra en observer). El observer ya tiene la lógica correcta y determinista.

### Task 3.2: Crear migration para renombrar tabla
**Nueva migration**: `php artisan make:migration rename_agente_table --table=agente_inmobiliairios`

**Cambios en el up()**:
```php
public function up()
{
    Schema::rename('agente_inmobiliairios', 'agente_inmobiliarios');
}
```

**Cambios en el down()**:
```php
public function down()
{
    Schema::rename('agente_inmobiliarios', 'agente_inmobiliairios');
}
```

**Important**: After renaming, verificar que `AgenteInmobiliario` model sigue funcionando (usa `$table = 'agente_inmobiliairios'` hardcodeado o usa el nombre por defecto `agente_inmobiliarios`). Revisar el modelo:

```php
// ACTUAL en AgenteInmobiliario.php:
protected $table = 'agente_inmobiliairios';  // <- Esta línea debe actualizarse o removerse
```

Si el modelo no hardcodea `$table`, Laravel usará `agente_inmobiliarios` automáticamente después de la rename.

### Task 3.3: Crear policies de autorización
**Archivos a crear**:

1. `app/Policies/UserPolicy.php`:
```php
namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrador');
    }

    public function view(User $user, User $model): bool
    {
        return $model->id === $user->id || $user->hasRole('administrador');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('administrador') || $user->hasRole('agente inmobiliario');
    }

    public function update(User $user, User $model): bool
    {
        return $model->id === $user->id || $user->hasRole('administrador');
    }

    public function delete(User $user, User $model): bool
    {
        return $user->hasRole('administrador');
    }
}
```

2. `app/Policies/InventarioPolicy.php`:
```php
namespace App\Policies;

use App\Models\Inventario;
use Illuminate\Auth\Access\HandlesAuthorization;

class InventarioPolicy
{
    use HandlesAuthorization;

    public function view(User $user, Inventario $inventario): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario', 'asistente administrativa']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario']);
    }

    public function update(User $user, Inventario $inventario): bool
    {
        return $user->hasAnyRole(['administrador']) || 
               ($user->hasRole('agente inmobiliario') && $inventario->user_id === $user->id);
    }

    public function delete(User $user, Inventario $inventario): bool
    {
        return $user->hasRole('administrador');
    }
}
```

3. `app/Policies/PqrsTicketPolicy.php`:
```php
namespace App\Policies;

use App\Models\PqrsTicket;
use Illuminate\Auth\Access\HandlesAuthorization;

class PqrsTicketPolicy
{
    use HandlesAuthorization;

    public function view(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario', 'asistente administrativa']) ||
               $ticket->tenant_id && $ticket->tenant->user_id === $user->id ||
               $ticket->owner_id && $ticket->owner->user_id === $user->id;
    }

    public function assign(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasRole('administrador');
    }

    public function quote(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasAnyRole(['administrador', 'agente inmobiliario']);
    }

    public function approveQuote(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasRole('administrador');
    }

    public function rejectQuote(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasRole('administrador');
    }

    public function close(User $user, PqrsTicket $ticket): bool
    {
        return $user->hasRole('administrador');
    }
}
```

### Task 3.4: Remover dd() comments de controllers y Livewire
**Patrón a buscar y remover**:
- `// dd($this->...)` 
- `// dd($variable)`
- `// Realizar algún proceso con el archivo dd($this->fotico)`
- `// Manejar el caso en que no hay archivo cargado dd('No file uploaded')`

**Archivos clave a revisar**:
1. `app/Http/Livewire/MultiStepForm.php` - Línea 171: `dd($this->fotico)` - **YA DEBE ESTAR REMOVIDO o comentado**
2. `app/Http/Livewire/DiligenciarInventario.php` - Revisar todo el archivo
3. `app/Http/Livewire/EditarInventario.php` - Revisar
4. `app/Http/Controllers/Admin/PqrsController.php` - Revisar
5. Cualquier otro `.php` en `app/Http/`

**Reemplazo sugerido** (si se necesita logging de debugging):
```php
// ANTES:
// dd($this->fotico);

// DESPUÉS:
\Log::debug('File upload info', [
    'fotico' => $this->fotico ? $this->fotico->getRealPath() : null,
    'size' => $this->fotico ? $this->fotico->getSize() : null,
]);
```

## Definition of Done (Hecho)

### Criterios de Aceptación Globales
- [ ] PqrsTicket::boot() ya no genera ticket_number (o está commented sin ejecutarse)
- [ ] PqrsTicketObservercreated(event) genera correctamente ticket_number determinista PQRS-YYYY-NNNNN
- [] Tabla renombrada de `agente_inmobiliairios` a `agente_inmobiliarios` sin downtime
- [ ] Todos los modelos clave tienen policies registradas en AuthServiceProvider
- [ ] Las policies tienen métodos lógicos (view, create, update, delete) con allowed roles
- [ ] Zero `dd()` comments en controllers y Livewire components (solo Log::debug si es necesario)
- [ ] Zero `// dd()` comments restantes en código producción
- [ ] `php artisan tinker` test confirma que flows críticos aún funcionan
- [ ] Tests unitarios Sprint 3 pasan (ver Story 3.4)

### Code Quality Checks
- [ ] Paseo `php artisan optimize` exitoso
- [ ] Paseo `php artisan tinker` verify key operations
- [ ] Comments en español explicando por qué se removió cada dd() (agregados al código)
- [ ] Código cumple guidelines del proyecto (ver MEMORY.md convenciones)
- [ ] Todos los imports de modelos actualizados después del rename de tabla

### Risks & Mitigations

| Riesgo | Probabilidad | Impacto | Mitigation |
|--------|-------------|---------|------------|
| Rename table rompe queries raw SQL | Baja | Alta | Buscar todas las ocurrencias de `agente_inmobiliairios` antes de renombrar; usar `grep` en todo el proyecto |
| Policies rompe autorización en routes | Media | Alta | Revisar cada route `->middleware('can:...')` después de crear policies; test manual |
| Remover boot() rompe generación de tickets | Media | Alta | Tener backup del código; probar en staging primero; los nuevos tickets usarán observer format |
| Usuario confuso con nuevo formato de ticket | Baja | Media | Documentar el nuevo formato PQRS-YYYY-NNNNN en docs y informar al equipo |

## Files to Modify (Archivos a Modificar)

1. `app/Models/PqrsTicket.php` - Task 3.1 (remover duplicate boot)
2. `database/migrations/` - Task 3.2 (nueva migration rename table)
3. `app/Policies/UserPolicy.php` - Task 3.3 (nuevo file)
4. `app/Policies/InventarioPolicy.php` - Task 3.3 (nuevo file)
5. `app/Policies/PqrsTicketPolicy.php` - Task 3.3 (nuevo file)
6. `app/Policies/PropiedadPolicy.php` - Task 3.3 (nuevo file)
7. `app/Policies/OwnerPolicy.php` - Task 3.3 (nuevo file)
8. `app/Policies/TenantPolicy.php` - Task 3.3 (nuevo file)
9. `app/AuthServiceProvider.php` - Task 3.3 (registrar policies)
10. Múltiples archivos `app/Http/*` - Task 3.4 (remover dd comments)

## Acceptance Test Plan

1. **Antes** de los cambios:
   - Crear nuevo PqrsTicket desde panel admin
   - Verificar format ticket_number (debe ser PQRS-YYYY-NNNNN o aleatorio viejo)
   - Intentar acceder a routes con `can:` gates (probablemente fallen/403)
   - Buscar `dd()` comments en controllers
   - Verificar nombre de tabla en queries

2. **Después** de los cambios:
   - Crear nuevo PqrsTicket
   - Verificar ticket_number formato PQRS-YYYY-NNNNN (determinista, usa ID)
   - Probar `can:inventario.view` etc. en panel (should work con policies nuevas)
   - Buscar `dd()` - no debería haber comments de debug en producción
   - Verificar que `AgenteInmobiliario::all()` usa tabla correcta `agente_inmobiliarios`
   - Ejecutar `php artisan tinker` y crear ticket para verificar flow

---

*Spec created: 2026-11-05*
*Sprint assigned: Sprint 3*
*Owner: Development Team*
*Related: MEMORY.md section "Sprints Realizados" y "Tests Unitarios"*