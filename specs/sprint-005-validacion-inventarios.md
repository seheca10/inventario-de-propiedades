# Specification: Sprint 5 - Inventory Module Validation with Template Management

## Sprint Information
- **Sprint Number**: 5
- **Title**: Inventory Module Validation, Template Management and Offline Support
- **Duration**: 1 week (5 working days)
- **Start Date**: 2026-11-26
- **End Date**: 2026-12-02
- **Objective**: Validación comprehensiva del módulo de inventarios con énfasis en la gestión de plantillas, tests de flujo completo y consideraciones de UX para conectividad intermitente en campo
- **Success Metric**: 100% de tests passing, cobertura mínima del 80%, zero bugs críticos, plantillas gestionadas correctamente, sistema offline funcional

## Background/Context
El módulo de inventarios es el núcleo del sistema, y las **plantillas de inventario** son su columna vertebral. Sin una plantilla, no hay estructura para el inventario. Las plantillas definen:
- Qué secciones tener (entrada, hall, cocina, habitaciones, baños)
- Campos por defecto para cada sección
- Número de habitaciones y baños por defecto
- Tipos de propiedad asociados

Después de los sprints 1-4, tenemos performance optimizada, UI/UX mejorada, lógica de negocio con policies y código limpio. Este sprint se enfoca en:
1. Validación comprehensiva del módulo de inventarios
2. **Gestión crítica de plantillas** (crear, editar, asignar, usar plantillas)
3. Tests de flujo completo extremo a extremo
4. Consideraciones de UX para conectividad intermitente en campo

## Key Areas of Validation

### 1. Template Management (Gestión de Plantillas) - NUEVO
- **Objective**: Validar el ciclo de vida completo de las plantillas de inventario
- **Critical Path**: Crear plantilla → Asignar tipo de propiedad → Usar plantilla en nuevo inventario → Editar plantilla → Actualizar inventarios existentes
- **Critical Data**: `inventory_templates`, `inventory_template_items`, `tipo_de_propiedad` en plantillas e inventarios
- **Tests Necesarios**:
  - Crear plantilla con secciones y campos
  - Asignar plantilla al crear inventario nuevo
  - Verificar que el inventario hereda los campos por defecto de la plantilla
  - Editar plantilla y verificar que los nuevos inventarios usan la versión actualizada
  - Eliminar plantilla y verificar comportamiento (restrict vs cascade)

### 2. Validación de Business Rules (Actualizado)
- **Objective**: Asegurar que todas las rules de negocio incluyendo las relacionadas con plantillas funcionan
- **Rules**: 
  - Un inventario debe tener obligatoriamente una plantilla asociada o tipo de propiedad definido
  - Los campos por defecto de la plantilla deben sobreescribirse correctamente
  - Los estados de inventario dependen de completar campos críticos (muchos vienen de la plantilla)
  - Validación de consistencia entre plantilla y inventario creado

### 3. End-to-End Inventory Flow
- **Objective**: Validar el flow completo desde la creación hasta el guardado
- **Flow**: Nueva diligenciamiento → Seleccionar plantilla → Llenar información general → Inspeccionar habitaciones → Baños → Guardar → Verificar BD
- **Critical Path**: Inventario → Plantilla → Propiedad → Habitaciones → Baños Adicionales → Observaciones

### 4. Livewire Components con Consideración de Offline
- **Objective**: Tests de componentes Livewire considerando scenarios de conectividad
- **Scenarios**:
  - Normal (conectado a red)
  - Offline (sin red, datos locales en sessionStorage/localStorage)
  - Device disconnected (device se reinicia o se cierra la app)
  - Recovery después de reconectar (sync de datos locales con BD)

### 5. Performance y Query Optimization (Actualizado)
- **Objective**: Asegurar que las queries incluyen joins con plantillas y son eficientes
- **Tests**: Query counts con includes de plantillas y template_items

## Stories (Historias de Usuario)

### Story 5.1: Test flow completo de creación de inventario con plantilla
- **Title**: End-to-end test de creación de inventario con plantilla
- **Description**: Test que recorre todo el flow: crear inventario → seleccionar plantilla → llenar información general → inspeccionar habitaciones → baños → guardar → verificar que se crearon inventario, propiedad, habitaciones y baños en BD con datos correctos provenientes de la plantilla.
- **Acceptance Criterion**:
  - [ ] Test crea un inventario completo vía Livewire DiligenciarInventario
  - [ ] Selecciona una plantilla existente antes de guardar
  - [ ] Los campos por defecto de la plantilla se cargan en el formulario
  - [ ] Se crea la propiedad asociada con campos heredados de la plantilla
  - [ ] Se crean las habitaciones con datos de la plantilla
  - [ ] Se crean los baños adicionales con datos de la plantilla
  - [ ] Las observaciones se guardan correctamente
  - [ ] El inventario tiene estado '1' (activo) al crear
  - [ ] La relación inventario-plantilla se guarda correctamente

### Story 5.2: Tests de relaciones y plantillas Eloquent
- **Title**: Tests de relaciones Inventario-Propiedad-Planta-Base y validación de consistencia
- **Description**: Tests unitarios que verifican que las relationships entre inventario, propiedad y plantilla funcionan correctamente, y que los datos son consistentes.
- **Acceptance Criterion**:
  - [ ] Inventario::with('propiedad') carga datos incluyendo datos de la plantilla
  - [ ] Inventario::with('plantilla') carga la plantilla asociada
  - [ ] Propiedad::with('habitaciones') carga habitaciones con sus datos
  - [ ] Validación cruzada: los campos de la plantilla coinciden con los datos del inventario creado
  - [ ] N+1 query detection: menos de 5 queries para cargar inventario con plantilla y habitaciones
  - [ ] Si se modifica la plantilla, los inventarios nuevos reflejan el cambio (o se documenta que no)

### Story 5.3: Tests de validación business rules con plantillas
- **Title**: Tests de reglas de negocio incluyendo dependencias de plantillas
- **Description**: Tests que verifican que las reglas de estado, campos obligatorios y selectores funcionan considerando la relación con plantillas.
- **Acceptance Criterion**:
  - [ ] No se puede crear inventario sin seleccionar plantilla o tipo de propiedad
  - [ ] Los selectores de estado (Bueno/Regular/Malo/N/A) se guardan correctamente
  - [ ] Los cálculos de metros, alcobas, baños vienen definidos por la plantilla o son obligatorios
  - [ ] El método getEstado() del modelo Inventario retorna el estado correcto según la lógica que considera plantilla
  - [ ] Validación de que todos los campos fillable de propiedad vienen definidos o tienen valores por defecto

### Story 5.4: Tests de componentes Livewire con scenarios offline
- **Title**: Tests de componentes Livewire considering offline scenarios
- **Description**: Tests de integración para los componentes Livewire que manejan el inventario verificando que funcionan en scenarios conectado/desconectado.
- **Acceptance Criterion**:
  - [ ] Componente DiligenciarInventario renderiza y funciona con red conectada
  - [ ] Datos se guardan en sessionStorage/localStorage cuando hay offline
  - [ ] Al reconectar, los datos locales se sincronizan con el backend (o se muestra mensaje para guardar manualmente)
  - [ ] Los mensajes de error de conectividad son amigables para usuario de campo
  - [ ] El componente recuerda el progreso si se cierra y se reabre (usa session ID o localStorage)

### Story 5.5: Tests de performance y query optimization con plantillas
- **Title**: Tests de performance y query optimization including template joins
- **Description**: Tests que aseguran que las queries incluyen joins con plantillas y son eficientes.
- **Acceptance Criterion**:
  - [ ] Las queries del dashboard con joins de plantilla no exceden 3-4 queries principales
  - [ ] El índice de inventarios usa paginación en lugar de all()
  - [ ] Eager loading with() incluye plantilla y template_items cuando es necesario
  - [ ] Los scopes de búsqueda filtran correctamente por plantilla_id o tipo_de_propiedad de la plantilla

## Technical Tasks

### Task 5.1: Extender InventoryFactory con datos de plantilla
**Archivo**: `tests/Testing/InventoryFactory.php` (crear folder Testing si no existe)

**Tareas**:
- Crear factory para modelo Inventario que incluya plantilla asociada o tipo_de_propiedad por defecto
- Configurar factory para crear propiedades y habitaciones relacionadas
- Verificar que los factories cargan datos consistentes con los fillable y relationships del modelo

### Task 5.2: Crear tests de flujo completo de inventario con plantilla
**Archivo**: `tests/Feature/InventoryCreateFlowTest.php`

**Tareas**:
- Test que simula el flow completo de creación de inventario CON plantilla
- Usar Factories para crear User, AgenteInmobiliario, Condominio y Plantilla
- Verificar que el flow end-to-end funciona: plantilla → inventario → propiedad → habitaciones → baños
- Capturar errores y verificar mensajes

### Task 5.3: Crear tests de relationships y consistencia planta-inventario
**Archivo**: `tests/Feature/InventoryRelationshipsTest.php`

**Tareas**:
- Tests de relationships entre Inventario ↔ Propiedad ↔ Plantilla
- Verificar eager loading y query counts incluyendo plantilla
- Test de integridad de datos: los campos de plantilla deben ser consistentes con los datos del inventario
- Test de cascada: si se elimina plantilla, comportamiento en inventarios existentes

### Task 5.4: Crear tests de validación business rules con plantillas
**Archivo**: `tests/Feature/InventoryValidationTest.php`

**Tareas**:
- Tests de los campos requeridos y validaciones considerando plantilla
- Test del método getEstado() del modelo Inventario considerando la planta
- Test de selectores Bueno/Regular/Malo/N/A en contexto de plantilla
- Verificación de que todos los campos fillable de propiedad vienen definidos o tienen valores por defecto de la plantilla

### Task 5.5: Crear tests de componentes Livewire con offline storage
**Archivo**: `tests/Feature/LivewireInventoryOfflineTest.php`

**Tareas**:
- Tests de render y submit de componentes Livewire en escenario conectado
- Tests de qué sucede cuando se pierde la conexión (simular almacenamiento en sessionStorage)
- Verificar que los datos no se pierden y se pueden guardar cuando se reconecta
- Test de experiencia de usuario: mensajes claros cuando hay pérdida de conexión

### Task 5.6: Implementar offline storage strategy en Livewire components
**Archivos**: `app/Http/Livewire/*.php` (DiligenciarInventario, EditarInventario)

**Tareas**:
- Agregar soporte para sessionStorage/localStorage cuando hay pérdida de red
- Guardar progreso del formulario automáticamente cada N segundos o en eventos clave
- Implementar lógica de reconexión y sync de datos
- Añadir mensajes UI amigables: "Conexión perdida, tus datos se guardan automáticamente y se enviarán cuando restablezcan la conexión"

## Definition of Done (Hecho)

### Criterios de Aceptación Globales
- [ ] 100% de tests en InventoryCreateFlowTest pasan (incluyendo plantilla)
- [ ] 100% de tests en InventoryRelationshipsTest pasan (relationships planta-inventario)
- [ ] 100% de tests en InventoryValidationTest pasan (reglas con plantilla)
- [ ] 100% de tests en LivewireInventoryOfflineTest pasan (scenarios conectado/desconectado)
- [ ] Cobertura de código mínima del 80% en los archivos de test creados
- [ ] Zero failing tests
- [ ] Livewire components guardan progreso en offline y sincronizan al reconectar
- [ ] Todas las plantillas nuevas incluyen tipo_de_propiedad y secciones por defecto

### Code Quality Checks
- [ ] Los tests siguen naming conventions de PHPUnit/Laravel
- [ ] Los factories usan faker consistente con los fillable del modelo y relationships
- [ ] Los tests no tienen hardcoded values que deberían ser dinámicos (usar faker o parámetros)
- [ ] Los tests son independientes (no dependen del orden de ejecución)
- [ ] Los tests limpian después de sí mismos (database transactions rollback, limpiar sessionStorage test)
- [ ] Livewire components tienen manejo de errores graceful para offline

### Risks & Mitigations

| Riesgo | Probabilidad | Impacto | Mitigation |
|--------|-------------|---------|------------|
| Tests fallan por datos de BD inconsistentes | Media | Alta | Usar Database Migrations fresh y seeders consistentes; usar Transactions en tests |
| Tests de offline son difíciles de simular | Alta | Media | Usar mock de network error en HTTP client; test de sessionStorage con simulated offline mode |
| Relationships planta-inventario rompen por cambios de schema | Media | Media | Mantener los factories actualizados con los cambios de migración; versionar tests |
| Offline storage causa pérdida de datos si se limpia cache | Baja | Alta | Implementar sync automático al reconectar; tener botón de "Guardar local ahora" |
| Performance degrade con joins de plantilla | Baja | Media | Indexar plantilla_id y tipo_de_propiedad; usar eager loading condicional |

## Files to Modify (Archivos a Modificar/Crear)

1. `tests/Feature/InventoryCreateFlowTest.php` - Nuevo test de flow completo CON plantilla
2. `tests/Feature/InventoryRelationshipsTest.php` - Nuevo test de relationships y consistencia
3. `tests/Feature/InventoryValidationTest.php` - Nuevo test de validaciones CON plantilla
4. `tests/Feature/LivewireInventoryOfflineTest.php` - Nuevo test de offline storage
5. `tests/Testing/InventoryFactory.php` - Factory para inventario con plantilla (opcional)
6. `app/Http/Livewire/DiligenciarInventario.php` - Agregar offline storage strategy
7. `app/Http/Livewire/EditarInventario.php` - Agregar offline storage strategy
8. `composer.json` - Agregar dependencias de testing si son necesarias

## Acceptance Test Plan

### Fase 1: Setup y Factories (Día 1)
- [ ] Crear InventoryFactory con datos de plantilla y relationships
- [ ] Configurar database testing environment
- [ ] Verificar que las migrations y seeders funcionan

### Fase 2: Tests de Plantillas y Relaciones (Días 2-3)
- [ ] Ejecutar InventoryCreateFlowTest - verificar flow con plantilla
- [ ] Ejecutar InventoryRelationshipsTest - verificar relationships y consistencia
- [ ] Debuguear failures y ajustar factories

### Fase 3: Tests de Validación y Offline (Días 4)
- [ ] Ejecutar InventoryValidationTest - verificar reglas con plantilla
- [ ] Ejecutar LivewireInventoryOfflineTest - verificar offline/online scenarios
- [ ] Implementar offline storage en Livewire components si es necesario

### Fase 4: Reporte Final (Día 5)
- [ ] Generar reporte de cobertura de código
- [ ] Actualizar MEMORY.md con resultados y nuevas historias completadas
- [ ] Documentar comportamiento offline y próximos steps para producción

---

*Spec created: 2026-11-25*
*Sprint assigned: Sprint 5*
*Owner: Development Team*
*Related: MEMORY.md section "Sprints Realizados" - Próximo sprint por ejecutar*
**Nota Importante**: Este sprint incluye la gestión crítica de plantillas ya que el inventario depende enteramente de ellas. Sin plantilla, el inventario no tiene estructura. Todos los tests deben validar la relación planta→inventario→propiedad→habitaciones/baños.