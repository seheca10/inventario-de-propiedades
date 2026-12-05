# Specification: Sprint 1 - Dashboard Performance

## Sprint Information
- **Sprint Number**: 1
- **Title**: Dashboard Performance Optimization
- **Duration**: 1 week (5 working days)
- **Start Date**: 2026-10-28
- **End Date**: 2026-11-04
- **Objective**: Reducir tiempo de carga del panel principal (home) de la aplicación
- **Success Metric**: Time to first paint del dashboard reducir de ~2.5s a <1.5s

## Background/Context
El método `DashboardController::home()` actualmente realiza múltiples queries separadas que causan lentitud en el panel principal. El dashboard muestra:
- Contadores de inventarios por tipo de propiedad (apartamentos/casas)
- Chart de inventarios por asesor
- Lista de inventarios de la semana actual

El problema principal es carga N+1 y queries innecesarias en el método `home()`.

## Stories (Historias de Usuario)

### Story 1.1: Eager Loading en contadores de inventarios
- **Title**: Reduce queries en carga de inventarios semanales
- **Description**: El dashboard carga inventarios del semana actual y luego hace queries adicionales para contar por tipo de propiedad. Implementar eager loading para reducir queries de 6 a 2.
- **Acceptance Criterion**: 
  - [ ] Query count reducido de 6 a máximo 2 queries PHP/Laravel
  - [ ] Tiempo de respuesta del endpoint `/dashboard` reducido
  - [ ] No romper vista `admin.home`

### Story 1.2: Paginación en listado de inventarios
- **Title**: Paginación en inventarios index
- **Description**: `InventarioController::index()` actualmente trae ALL registros sin paginación, bloqueando la BD con miles de registros.
- **Acceptance Criterion**:
  - [ ] Implementar paginación default de 20 registros por página
  - [ ] Agregar `with()` eager loading de relaciones `agenteInmobiliario` y `propiedad`
  - [ ] Mantener compatibilidad con vista actual (o actualizar vista menor)

### Story 1.3: Cacheo de configuración estática
- **Title**: Configuración estática cacheada
- **Description**: Las config de pqrs, charts, etc. no deberían leerse de .env en cada request si no han cambiado.
- **Acceptance Criterion**:
  - [ ] Agregar scripts de deploy para `php artisan config:cache` y `php artisan route:cache`
  - [ ] Verificar que no rompa desarrollo local (cache clearable via env var)

## Technical Tasks

### Task 1.1: Optimizar DashboardController::home()
**Archivo**: `app/Http/Controllers/Admin/DashboardController.php`

**Cambios propuestos**:
```php
// ACTUAL (líneas 17-64):
$mes_actual = Carbon::now()->month;
$inventarios_apartamentos = Inventario::query()
    ->where('tipo_de_propiedad', 'Apartamento')
    ->whereMonth('created_at', $mes_actual)
    ->count();

$inventarios_casas = Inventario::where('tipo_de_propiedad', 'Casa')
    ->whereMonth('created_at', $mes_actual)
    ->count();

// CON with() eager loading y consolidación:
$inventarios = Inventario::where('created_at', '>=', Carbon::now()->startOfWeek())
    ->where('created_at', '<=', Carbon::now()->endOfWeek())
    ->with(['agenteInmobiliario', 'propiedad'])  // NEW: eager loading
    ->get();

// Remover queries separadas de count() y usar $inventarios count() en su lugar
// O consolidar en single query con select count subquery
```

**Justificación**: Reduce de 3 queries separadas a 1 query con eager loading. El `with()` carga las relaciones en el mismo query en lugar de queries adicionales later.

### Task 1.2: Optimizar InventarioController::index()
**Archivo**: `app/Http/Controllers/Admin/InventarioController.php`

**Cambios propuestos**:
```php
// ACTUAL:
$inventarios = Inventario::all();

// MEJORA:
$inventarios = Inventario::with(['agenteInmobiliario', 'propiedad'])
    ->orderBy('created_at', 'desc')
    -> paginate(20);  // NEW: paginación default 20 por página
```

**Justificación**: Evita traer miles de registros a memoria. La paginación usa `LIMIT` y `OFFSET` nativo de MySQL.

### Task 1.3: Agregar scripts de cacheo automático
**Archivo**: `composer.json` (section scripts)

**Cambios propuestos**: Agregar a `post-update-cmd`:
```json
"post-update-cmd": [
    "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
    "@php artisan package:discover --ansi",
    "@php artisan config:cache",
    "@php artisan route:cache"
],
```

**Justificación**: Después de deploy o composer update, las configs y routes se cachean automáticamente sin necesidad de hacer `php artisan` manualmente.

## Definition of Done (Hecho)

### Criterios de Aceptación Globales
- [ ] Time to first paint del dashboard medido con herramientas de debugging reducido
- [ ] No hay errores JavaScript en consola al cargar `/dashboard`
- [ ] Vista `admin.home` se ve igual o mejorada
- [ ] Lista de inventarios tiene paginación funcional (next/prev pages)
- [ ] `composer update` ejecuta config:cache y route:cache automáticamente
- [ ] Zero downtime en producción (migrations no requieren table locks)

### Code Quality Checks
- [ ] Paseo `php artisan optimize` exitoso
- [ ] Paseo `php artisan tinker` verify queries
- [ ] No hay variables no usadas (php -r "require 'vendor/autoload.php'; ...")
- [ ] Comments en español explicando por qué se hizo el cambio (agregados al código)
- [ ] Código cumple guidelines del proyecto (ver MEMORY.md convenciones)

## Risks & Mitigations

| Riesgo | Probabilidad | Impacto | Mitigation |
|--------|-------------|---------|------------|
| Quebrar vista admin.home | Media | Alta | Hacer backup vista, tester manually después |
| Paginación rompe enlaces externos | Baja | Media | Probar navegación página 2, 3 explícitamente |
| Cache muy agresivo en desarrollo | Media | Media | Agregar `.env` flag `CACHE_DRIVER=file` en desarrollo |
| Performance mejora pero no visible usuario | Baja | Baja | Medir con `php artisan debugbar` o similar antes/después |

## Files to Modify (Archivos a Modificar)

1. `app/Http/Controllers/Admin/DashboardController.php` - Task 1.1
2. `app/Http/Controllers/Admin/InventarioController.php` - Task 1.2
3. `composer.json` - Task 1.3

## Acceptance Test Plan

1. **Antes** de los cambios: 
   - Correr `php artisan serve`
   - Abrir `/dashboard` 
   - Medir tiempo con F12 Network tab
   - Correr `php artisan tinker` y hacer `App\Models\Inventario::count()`

2. **Después** de los cambios:
   - Mismos pasos 1-3
   - Verificar tiempo reducido
   - Verificar paginación funciona (URL `?page=2`)
   - Verificar `config:cache` se generó correctamente

---

*Spec created: 2026-10-27*
*Sprint assigned: Sprint 1*
*Owner: Development Team*
*Related MEMORY.md entries: Ver sección "Sprints Realizados" en MEMORY.md*