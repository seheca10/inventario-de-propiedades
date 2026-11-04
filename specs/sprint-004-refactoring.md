# Specification: Sprint 4 - Refactoring and Clean Code

## Sprint Information
- **Sprint Number**: 4
- **Title**: Refactoring and Clean Code
- **Duration**: 1 week (5 working days)
- **Start Date**: 2026-11-19
- **End Date**: 2026-11-25
- **Objective**: Estandarizar código, aplicar principios SOLID, remover deuda técnica y mejorar mantenibilidad del proyecto
- **Success Metric**: Código consistente, nombres descriptivos, comentarios en español, sin código "basura", y todos los principles SOLID documentados y aplicados donde corresponda

## Background/Context
Después de 3 sprints enfocados en performance, UI/UX y lógica de negocio, el proyecto tiene una base sólida pero acumula deuda técnica que debe abordarse. Este sprint se enfoca en "limpiar" el código existente, aplicar principios SOLID donde sea posible y asegurar consistencia en todo el códigobase.

## Key Areas of Focus

### 1. Nomenclatura y Nombres (Naming Conventions)
- **Objetivo**: Que todos los nombres sigan una convención consistente
- **Tareas**:
  - Revisar y estandarizar nombres de variables, funciones y clases
  - Verificar que los nombres en español tengan comentarios en español y los de código en inglés (convención del proyecto)
  - Remover "prefixos" o sufijos innecesarios
  - Verificar consistencia en singular/plural de nombres de tablas y modelos

### 2. Aplicación de Principios SOLID
- **S** - Single Responsibility Principle: Cada clase debe tener una responsabilidadúnica
- **O** - Open/Closed Principle: Abierto para extensión, cerrado para modificación
- **L** - Liskov Substitution: Subtipos deben ser sustituibles por tipos base
- **I** - Interface Segregation: Muchas interfaces específicas vs una general
- **D** - Dependency Inversion: Depender de abstracciones, no de concretos

- **Tareas**:
  - Revisar controllers y asegurar que tienen una responsabilidadúnica
  - Verificar que los repositores (si existen) o servicios siguen SRP
  - Documentar qué partes del código ya aplican SOLID y cuáles necesitan refactorizing

### 3. Remoción de Código "Basura" y Obsoleto
- **Objetivo**: Remover todo código que ya no sirve o fue dejado de lado
- **Tareas**:
  - Remover todos los `// dd()` comments ya tratados en sprints anteriores
  - Remover comentarios "antes teníamos..." que ya no aplican
  - Remover código muerto (variables definidas pero nunca usadas)
  - Remover importaciones no usadas en archivos PHP
  - Limpiar vistas Blade de código PHP suelto

### 4. Consistencia en Archivos de Configuración y Routes
- **Objetivo**: Que todos los archivos de configuración sean consistentes y estén ordenados
- **Tareas**:
  - Revisar `config/` files y asegurar que estén ordenados alfabéticamente o por categorías lógicas
  - Verificar que `routes/web.php` y `routes/api.php` tengan orden lógico (no solo orden de creación)
  - Remover rutas comentadas que ya no se usan
  - Verificar consistencia en los middleware groups

### 5. Comentarios en Código (Comments)
- **Objetivo**: Que todos los comentarios sean útiles y estén en español (según convención del proyecto)
- **Tareas**:
  - Revisar que todos los functions tengan docblock con descripción
  - Verificar que los comentarios expliquen "por qué" no "qué"
  - Remover comentarios redundantes
  - Añadir docblocks faltantes en functions clave

### 6. Actualización de MEMORY.md y CONTEXT.md
- **Objetivo**: Que la bitácora y el contexto del proyecto estén al día
- **Tareas**:
  - Actualizar MEMORY.md con el estado final de todos los sprints
  - Actualizar CONTEXT.md con secciones finales sobre arquitectura y estado actual
  - Asegurar que todos los specs estén completados y referenciados

## Stories (Historias de Usuario)

### Story 4.1: Estandarizar nomenclatura en controllers y models
- **Title**: Clean up naming conventions en controllers y models
- **Description**: Revisar todos los controllers y models para asegurar nombres consistentes, remover sufijos innecesarios y que los nombres sean descriptivos.
- **Acceptance Criterion**:
  - [ ] Todos los controllers tienen nombres en formato `NombreController.php`
  - [ ] Todos los models tienen nombres en formato `NombreModelo.php`
  - [ ] Variables en camelCase, clases en PascalCase
  - [ ] Sin nombres abreviados incomprensibles (ej: `tmp`, `data_1`, `thing`)

### Story 4.2: Aplicar Single Responsibility Principle (SRP) en controllers críticos
- **Title**: Refactor critical controllers for SRP
- **Description**: Los controllers `DashboardController`, `InventarioController` y `PqrsController` tienen múltiples responsabilidades. Se deben refactorizar separando lógica en services o traits.
- **Acceptance Criterion**:
  - [ ] DashboardController delega queries en un repository o service
  - [ ] InventarioController métodos de negocio movidos a traits o service classes
  - [ ] PqrsController acciones complejas movidas a service
  - [ ] Tests unitarios siguen pasando después de refactorizar

### Story 4.3: Remover código obsoleto y comentarios "fantasmas"
- **Title**: Remove obsolete code and ghost comments
- **Description**: Remover todos los comentarios que mencionan "antes teníamos...", soluciones pasadas que ya no aplican, y cualquier código comentado que no se está usando.
- **Acceptance Criterion**:
  - [ ] Cero comentarios `// Antes teníamos...` en controllers y Livewire
  - [ ] Cero variables definidas pero nunca usadas
  - [ ] Cero importaciones `use` no utilizadas
  - [ ] Todas las vistas Blade limpias de PHP suelto

### Story 4.4: Docblocks consistentes en functions clave
- **Title**: Add/update docblocks en functions principales
- **Description**: Asegurar que todas las functions públicas tengan un docblock con descripción, parámetros y valor de retorno. Los comentarios deben estar en español, nombres de funciones en inglés.
- **Acceptance Criterion**:
  - [ ] Todas las functions públicas tienen docblock `@param` y `@return`
  - [ ] Los comentarios explican "por qué" no "qué"
  - [ ] Consistencia en el formato del docblock en todo el código

### Story 4.5: Orden y consistencia en routes/web.php
- **Title**: Organize routes/web.php logically
- **Description**: Las routes vienen siendo añadidas con el tiempo sin un orden lógico. Este story las reorganiza por categorías: Auth, Inventarios, PQRS, Propietarios, Contratistas, etc.
- **Acceptance Criterion**:
  - [ ] Routes agrupadas por módulo con comentarios de sección
  - [ ] Rutas comentadas removidas o movidas a archivo separado
  - [ ] Middleware consistentes en cada grupo
  - [ ] Prefijo de ruta consistente (ej. `/pqrs/*` en lugar de mezcla)

### Story 4.6: Actualizar documentación final (MEMORY.md y CONTEXT.md)
- **Title**: Final project documentation
- **Description**: Cerrar el ciclo de sprints actualizando la bitácora MEMORY.md y el contexto CONTEXT.md con el estado final del proyecto después de las mejoras v1→v2.
- **Acceptance Criterion**:
  - [ ] MEMORY.md tiene todas las historias de los 4 sprints completadas con checkmarks ✓
  - [ ] CONTEXT.md tiene sección "Arquitectura Final" resumen
  - [ ] Todos los specs de sprints referenciados y completados
  - [ ] Próximos pasos documentados para futuras mejoras

## Technical Tasks

### Task 4.1: Revisar y estandarizar nomenclatura en DashboardController.php
**Archivo**: `app/Http/Controllers/Admin/DashboardController.php`

**Tareas**:
- Revisar nombres de variables y asegurar consistencia
- Remover cualquier comentario "antes teníamos..."
- Asegurar que los docblocks existan en functions públicas
- Mover queries pesadas a un repository/service si aplica

### Task 4.2: Revisar y estandarizar nomenclatura en InventarioController.php
**Archivo**: `app/Http/Controllers/Admin/InventarioController.php`

**Tareas**:
- Igual que el task 4.1 pero para InventarioController
- Verificar que los métodos tienen una responsabilidadúnica
- Remover código obsoleto

### Task 4.3: Revisar y remover código obsoleto en Livewire components
**Archivos**: Varios Livewire components (`DiligenciarInventario.php`, `EditarInventario.php`, `HabitacionForm.php`, `BanoAdicionalForm.php`, `TemplateBuilder.php`, etc.)

**Tareas**:
- Remover todos los `// dd()` comments ya tratados (aunque algunos pueden haber quedado)
- Remover comentarios "fantasmas" o "before we had..."
- Verificar que todas las variables usadas estén definidas
- Limpiar imports `use` statements (remover los no usados)

### Task 4.4: Aplicar SRP y refactorizar PqrsController.php
**Archivo**: `app/Http/Controllers/Admin/PqrsController.php`

**Tareas**:
- Este controller tiene muchas acciones (crear, mostrar, actualizar, validar, asignar, cotizar, etc.)
- Revisar y mover lógica de negocio a service classes o traits
- Asegurar que cada método tiene una responsabilidadúnica
- Probar que los routes `can:` policies aún funcionan después

### Task 4.5: Organizar routes/web.php por módulos
**Archivo**: `routes/web.php`

**Tareas**:
- Agrupar routes por categorías con comentarios:
  - Auth/Registro
  - Dashboard/Panel
  - Inventarios
  - PQRS/Tickets
  - Propietarios/Propiedades
  - Contratistas
  - Configuración
- Remover routes comentadas que ya no se usan
- Verificar middleware consistente en cada grupo

### Task 4.6: Actualizar MEMORY.md y CONTEXT.md con cierre de sprints
**Archivos**: `MEMORY.md`, `CONTEXT.md`

**Tareas**:
- Finalizar el registro de todos los sprints completados
- Agregar sección "Arquitectura Final" en CONTEXT.md
- Documentar "Próximos pasos" para futuras mejoras
- Asegurar consistencia en nombres y formato a través de toda la documentación

## Definition of Done (Hecho)

### Criterios de Aceptación Globales
- [ ] Código consistente con nombres descriptivos y estándares definidos
- [ ] Principios SOLID aplicados donde sea factible (documentados)
- [ ] Cero código obsoleto o comentarios "fantasmas" en producción
- [ ] Todos los controllers y models tienen nomenclatura consistente
- [ ] routes/web.php organizado por módulos con comentarios de sección
- [ ] Docblocks consistentes en functions públicas
- [ ] MEMORY.md actualizado con cierre de los 4 sprints
- [ ] CONTEXT.md actualizado con arquitectura final y próximos pasos
- [ ] Zero `dd()` comments en código de producción
- [ ] Zero importaciones `use` no utilizadas

### Code Quality Checks
- [ ] Ejecutar `php artisan optimize` exitoso
- [ ] Ejecutar `php artisan route:list` y verificar estructura
- [ ] Revisar `composer dump-autoload` para limpiar autoload
- [ ] Paseo de código consistente (nombre de variables, comments)
- [ ] Tests unitarios siguen pasando después de refactorizar

### Risks & Mitigations

| Riesgo | Probabilidad | Impacto | Mitigation |
|--------|-------------|---------|------------|
| Refactorizar rompe funcionalidad existente | Media | Alta | Hacer backups, tests después de cada cambio, `php artisan tinker` verification |
| Remover código necesario por error | Baja | Alta | Revisar cada `use` statement antes de remover, verificar que nada falle |
| Consistencia de nombres rompe vistas Blade | Baja | Media | Revisar que names de variables en views no cambien sin avisar |
| Sprint se hace muy largo por detalles | Media | Media | Definir "definition of done" claro, enfocarse en áreas críticas primero |

## Files to Modify (Archivos a Modificar)

1. `app/Http/Controllers/Admin/DashboardController.php` - Task 4.1
2. `app/Http/Controllers/Admin/InventarioController.php` - Task 4.2
3. `app/Http/Controllers/Admin/PqrsController.php` - Task 4.4
4. `routes/web.php` - Task 4.5
5. Múltiples `app/Http/Livewire/*.php` - Task 4.3
6. `app/Models/*.php` - Task 4.1 y 4.2 (revisar nomenclatura)
7. `MEMORY.md` - Task 4.6
8. `CONTEXT.md` - Task 4.6

## Acceptance Test Plan

1. **Antes** de los cambios:
   - Revisar lista actual de routes en `/routes`
   - Contar `dd()` comments restantes en código
   - Verificar consistencia de nombres en controllers
   - Ejecutar `php artisan tinker` test operations

2. **Después** de los cambios:
   - Revisar routes reorganizadas en `/routes`
   - Cero `dd()` comments en producción (solo `Log::debug()`)
   - Nombres de variables/consistentes en todos archivos
   - Docblocks en functions públicas
   - `php artisan tinker` confirma operations funcionales
   - MEMORY.md y CONTEXT.md actualizados

---

*Spec created: 2026-11-18*
*Sprint assigned: Sprint 4*
*Owner: Development Team*
*Related: MEMORY.md section "Sprints Realizados" y "Tests Unitarios"*