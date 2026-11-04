# Inventarios Cartagena Norte - Proyecto Integral

## Descripción General

Sistema de gestión inmobiliaria desarrollado en **Laravel 8** para la inmobiliaria **Cartagena Norte**. El sistema gestiona inventarios de propiedades, control de mantenimiento, y el módulo PQRS (quejas, solicitudes y reclamos) para arrendatarios y propietarios.

### Estado Actual
- **Versión**: Proyecto activo en desarrollo continuo
- **Entorno**: Local (configurado para MySQL)
- **Última actualización**: Septiembre 2026

---

## Pila Tecnológica

| Capa | Tecnología |
|------|-----------|
| **Backend** | PHP 8.x, Laravel 8.x |
| **Frontend** | Livewire 2.x, Bootstrap 5, jQuery, Axios |
| **Estilos** | Sass, PostCSS |
| **Charts** | Chart.js (via laravel/charts) |
| **PDF Generation** | DomPDF (barryvdh/laravel-dompdf) |
| **Excel Import** | Maatwebsite/Excel |
| **Alertas** | Spatie SweetAlert |
| **Permisos** | Spatie Laravel Permission |
| **Autenticación** | Laravel Sanctum |
| **Validación de CEP** | Validación de cédula de ciudadanía (colombiano) |

---

## Estructura de Base de Datos

### Tablas Principales

| Tabla | Descripción |
|-------|-------------|
| `users` | Usuarios del sistema (autenticación, roles y permisos) |
| `agente_inmobiliairios` | Información de agentes inmobiliarios (relacionado con users) |
| `owners` | Propietarios de propiedades |
| `condominios` | Condominios/edificios |
| `apartments` | Apartamentos/habitaciones (pertenecen a owners y condominios) |
| `tenants` | Inquilinos/arrendatarios |
| `pqrs_tickets` | Tickets de PQRS (quejas/solicitudes) - **Formato: PQRS-YYYY-NNNNN** |
| `pqrs_reports` | Reportes finales de cierre de tickets |
| `pqrst_logs` | Historial de eventos/logs de tickets |
| `ticket_quotes` | Cotizaciones generadas para propietarios/contratistas |
| `ticket_assignments` | Asignación de tickets a contratistas |
| `inventarios` | Registros de inventario de propiedades |
| `propiedads` | Campos detallados de cada propiedad (entrada, sala, cocina, habitaciones, baños) |
| `habitacions` | Detalle de habitaciones por propiedad |
| `bano_adicionales` | Baños adicionales por propiedad |
| `inventory_templates` | Plantillas de inventario reutilizables |
| `inventory_template_items` | Items que componen cada plantilla |
| `observacion_adicionales` | Observaciones generales en inventarios |
| `observacion_adicional_habitacions` | Observaciones por habitación |

### Relaciones Destacadas

- **User** tiene `agenteInmobiliario`, `owner`, `inventarios`, y roles/permisos Spatie
- **PqrsTicket** tiene relaciones con `owner`, `tenant`, `apartment`, `quotes`, `reports`, `logs`, `assignments`, `schedules`
- **Inventario** tiene relación `haceOne` con `Propiedad` y `FirmaInventario`, y `hasMany` con `ObservacionAdicional`
- **Propiedad** tiene `habitaciones`, `banosAdicionales`, y `observacionesHabitaciones`
- Estructura PQRS con estados: `created → validated → assigned → visit_scheduled → diagnosed → quoted → approved/rejected → work_scheduled → in_progress → finished → closed`

---

## Módulos Principales

### 1. Módulo de Inventarios
- **Formularios de diligenciamiento** en 3 pasos (información general → inspección → guardar)
- Soporte para **plantillas de inventario** reutilizables
- Registro de condiciones: **Bueno, Regular, Malo, N/A**
- Evidencias fotográficas de medidores y estado de propiedades
- Estados de progreso: `pendiente_propiedad → pendiente_habitaciones → pendiente_firma → firmado`

### 2. Módulo PQRS (Quejas y Solicitudes)
- Creación de tickets por **propietarios** y **arrendatarios**
- Validación de cédula de ciudadanía en tiempo real
- Flujo completo: `created → validated → assigned → quoted → approved/rejected → work → finished → closed`
- **Enlaces WhatsApp dinámicos** por acción y destinatario (admin, propietario, contratista)
- Sistema de cotizaciones con tokens de acceso para aprobación por parte de propietarios
- Asignación y seguimiento de contratistas

### 3. Gestión de Propiedades y Inquilinos
- Registro de propietarios con importación masiva desde Excel
- Gestión de apartamentos por condominio
- Relación muchos-a-muchos entre apartments y tenants (tabla pivot `apartment_tenant`)
- Listados con conteo de tickets y propiedades

### 4. Plantillas de Inventario
- Creación y gestión de plantillas reutilizables
- Definición de secciones (entrada, hall, cocina, habitaciones, baños)
- Campos por defecto con valores: Bueno/Regular/Malo/N/A
- Soporte para habitaciones y baños adicionales dinámicos

### 5. Firma de Documentos
- Generación y firma de documentos de inventario
- Exportación a PDF
- Visualización y descarga de documentos firmados

---

## Flujos Clave

### Flujo de Inventario Nuevo
1. Acceder a `/diligenciar/nuevo/inventario`
2. Seleccionar plantilla o crear desde cero
3. Llenar información general (datos arrendatario, propiedad, medidores)
4. Inspeccionar habitación por habitación (condiciones Bueno/Regular/Malo/N/A)
5. Inspeccionar baños adicionales
6. Guardar → crea `inventario` + `propiedad` + habitaciones + baños + observaciones

### Flujo PQRS - Creación por Arrendatario
1. Acceder a `/pqrs/create`
2. Documento de identidad → validación en tiempo real (busca tenant en BD)
3. Seleccionar condominio, bloque y número de apartamento
4. Categoría y tipo de incidencia
5. Descripción del problema
6. Genera ticket con número PQRS-YYYY-NNNNN
7. Envia email con enlace WhatsApp dinámico

### Flujo Cotización - Propietario
1. Admin genera cotización desde el panel
2. Propietario recibe email con enlace `owner.review-quote/{ticket}/{token}`
2. Propietario visualiza detalles y decide **aprobar** o **rechazar**
3. Si aproba → ticket pasa a estado `approved`, se notifica al operativo
4. Si rechaza → ticket pasa a estado `rejected`, se registra el motivo

---

## Modelos y Controladores Importantes

### Models Principales (35 modelos definidos):
- `User` - Autenticación y roles
- `Inventario` - Registro principal de inventario
- `Propiedad` - Campos detallados de la propiedad (sobre 100 campos)
- `Habitacion` - Detalle de habitaciones
- `BanoAdicional` - Baños adicionales
- `PqrsTicket` - Tickets del sistema PQRS
- `TicketQuote` - Cotizaciones para propietarios
- `InventoryTemplate` - Plantillas reutilizables
- `AgenteInmobiliario` - Información de agentes
- `Owner` - Propietarios de propiedades
- `Tenant` - Inquilinos/arrendatarios

### Controladores Clave:
- `InventarioController` - Gestión completa de inventarios
- `DashboardController` - Panel principal con gráficos
- `PqrsController` - Gestión completa de tickets PQRS
- `OwnerController` - Gestión de propietarios e importación Excel
- `ContractorController` - Gestión de contratistas y cotizaciones

---

## Rutas Importantes (Web Routes)

### Inventarios
- `GET/inventarios/{tipo_de_propiedad}` - Crear nuevo inventario
- `GET/editar/inventario/{inventory}` - Editar inventario existente
- `GET/informacion-propiedad/{inventario}` - Ver información de propiedad
- `GET/informacion-propiedad/habitaciones/{propiedad}` - Ver habitaciones
- `GET/informacion-propiedad/baños/{propiedad}` - Ver baños

### PQRS
- `GET/pqrs/create` - Formulario de creación (arrendatario)
- `POST/pqrs` - Almacenar nuevo ticket
- `GET/pqrs/{pqrs}` - Ver detalle de ticket
- `PUT/pqrs/{ticket}/validate` - Validar ticket
- `GET/ticket-status/{ticket}` - Estado público del ticket
- Varios endpoints para asignación, programación, cotizaciones

### Propietarios
- `GET/propetarios/lista` - Listado de propietarios
- `GET/propetarios/show/info/{owner}` - Ver propiedades del propietario
- `GET/cotizacion/{ticket}/revisar` - Revisar cotización
- `POST/cotizacion/{ticket}/aprobar` - Aprobar cotización
- `POST/cotizacion/{ticket}/rechazar` - Rechazar cotización

---

## Configuración Destacada

### Archivo `.env`
- Base de datos: `cartagena_norte_intranet` (MySQL root/sin password)
- Debug: `true` (entorno local)
- Mail: SMTP configurado para Mailtrap (pruebas)
- WhatsApp agency phone: `573137915029` (configurable vía `config/pqrs.php`)
- Agencia name: `Cartagena Norte Inmobiliaria` (configurable)

### Configuración PQRS (`config/pqrs.php`)
- Estados del ticket (13 estados definidos)
- Categorías: Plomeria, Eléctrico, Carpintería, Pintura, Electrodomésticos, Limpieza, Otro
- Prioridades y configuración de tokens

### Permisos Spatie
- Roles: `Administrador`, `Agente Inmobiliario`, `Asistente administrativa`, `Contratista`
- 20+ permisos definidos (listas, crear, editar, eliminar para distintos módulos)

---

## Características Notables

1. **Formularios multi-step con Livewire** - Experiencia de usuario fluida sin recargas completas
2. **Plantillas reutilizables** - Las plantillas de inventario pueden definirse una vez y reutilizarse
3. **Validación de cédula en tiempo real** - Verificación de inquilinos mediante documento de identidad
4. **Enlaces WhatsApp dinámicos** - Generación automática de URLs wa.me según la acción y destinatario
5. **Sistema de cotizaciones con tokens** - Aprobación/rechazo por parte de propietarios sin necesidad de login
6. **Evidencias fotográficas** - Almacenamiento de imágenes en `storage/app/public/evidencias/`
7. **Gráficos de dashboard** - Visualización de inventarios por tipo de propiedad y por agente
8. **Importación masiva de propietarios** - Desde archivos Excel (.xlsx, .xls, .csv)

---

## Áreas de Mejora Identificadas

Basado en la revisión del código:

1. **Consistencia en nomenclatura**: Algunos modelos usan nombres inconsistentes (ej. `AgenteInmobiliario` vs `agente_inmobiliairios` en la tabla BD, observado en migración `2024_02_14_004138_create_agente_inmobiliairios_table.php` con typo "inmobiliairios")

2. **Comentarios técnicos en código**: Varios archivos tienen comentarios detallados sobre decisiones de diseño pasadas (observado en `PqrsTicketObserver.php`, `PqrsTicket.php`, `EditarInventario.php`)

3. **Validación duplicada**: El modelo `PqrsTicket` tiene validación de `ticket_number` en `boot()` y también en el observer `PqrsTicketObserver` - se migró la lógica al observer pero el boot del modelo aún está presente

4. **Rutas de recursos comentadas**: Algunas rutas de recurso `Route::resource('propiedades', ...)` están comentadas en `routes/web.php`

5. **Controladores con métodos vacíos**: Varios controladores heredados de `Controller` tienen métodos `create`, `store`, `show`, `edit`, `update`, `destroy` sin implementar (delegados a rutas resource pero quizás sin vistas)

6. **Configuración hardcodeada**: Algún teléfono de agencia hardcodeado en modelos (`PqrsTicket::getWhatsAppLink()`) que ahora se mueve a `config/pqrs.php`

7. **Relaciones que podrían optimizarse**: Varias consultas N+1 potenciales en controladores (ej. `DashboardController` cargando relaciones anidadas)

8. **Falta de políticas/authorization**: Los gate policies no están completamente definidos (solo hay registros vacíos en `AuthServiceProvider`)

---

## Active Sprint Rules (Development Conventions)

### Language Conventions (heredado de MEMORY.md)
- **Código fuente**: Inglés (nombres de variables, funciones, clases, commits)
- **Comentarios y documentación**: Español
- **Titles de commits**: Inglés conciso (Conventional Commits style)
- **Descripciones de commits**: Español explicativo

### Sprint Workflow Rules
- **Sprint Duration**: 1 semana (5 días hábiles)
- **Sprint Planning**: Se crea spec en `specs/` carpeta antes de iniciar
- **Daily Standup**: Revisión rápida de progreso (qué hizo, qué hará, bloqueos)
- **Definition of Done**: Cada historia debe tener `✓` en MEMORY.md checklist
- **Code Review**: Mínimo 1 revisor para cambios en controllers y Livewire components

### Quality Rules
- **Performance**: Queries deben reducirse, no aumentarse (Sprint 1 objetivo)
- **UI/UX**: Feedback visual debe ser claro (spinners, messages, progress bars) (Sprint 2 objetivo)
- **Testing**: Mínimo 1 test unitario por sprint crítico (ver sección de Tests abajo)
- **Backward Compatibility**: No romper vistas ni routes existentes sin migration plan

### Conventions from this Session
- Stories formateadas en specs con `Acceptance Criterion` checklist
- Memoria escrita en MEMORY.md con estado de cada sprint
- Context en CONTEXT.md mantiene descripción general del proyecto
- Código: `camelCase` variables, `PascalCase` classes, español comments
- Commits: `feat(scope): description` format with Spanish body

### Recent Improvements (Sprint 1 completed)
- Dashboard queries reduced from ~6 to ~2 via eager loading
- Inventario list now paginated (20 per page) instead of `all()`
- `composer update` now runs `config:cache` and `route:cache` automatically

### Upcoming (Sprint 2 in progress)
- Loading states en forms Livewire (`isSaving` property)
- Validation messages changed to "Por favor evalúe el estado..."
- Progress bar visual en FormStepPropiedad
- Tests unitarios para validar cambios

---

## Comandos Artisan Importantes

- `php artisan serve` - Servidor de desarrollo
- `php artisan lens:install` - (posiblemente para debugging)
- `php artisan view:cache` - Cache de vistas
- `php artisan config:cache` - Cache de configuración
- `php artisan migrate` - Migraciones de base de datos
- `php artisan db:seed` - Poblar base de datos
- `php artisan permission:install` - Instalar Spatie permissions

---

## Próximos Pasos Sugeridos

1. Definir políticas de autorización completas en `AuthServiceProvider`
2. Limpiar código comentado y consistente (tipos, nombres)
3. Implementar tests unitales para flujos críticos
4. Migrar validaciones duplicadas del modelo PqrsTicket
5. Optimizar consultas N+1 en dashboard y listados
6. Añadir documentación de API para endpoints externos
7. Configurar entorno de producción (MAIL_ENV, APP_ENV, caché, etc.)