# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Idioma y convenciones

- **Responde siempre en español** (mensajes, explicaciones, resúmenes, planes).
- **Todo el código nuevo va en inglés**, siguiendo las convenciones de Laravel/PSR-12: clases, métodos, variables, propiedades, columnas, tablas, migraciones, rutas, nombres de permisos y mensajes de commit (Conventional Commits en inglés, p. ej. `feat(pqrs): ...`).
- Lo que ve el usuario final (textos de la interfaz, mensajes de validación, correos, PDF) sigue en español.
- Parte del código existente tiene nombres en español (`CatalogoPermisos`, `Registro`, `InventarioFormulario`, tablas como `propiedads`, `habitacions`). No los renombres por iniciativa propia: muchos están atados a datos de producción. Úsalos tal cual y escribe en inglés lo nuevo que construyas a su alrededor.
- Aplica buenas prácticas: controladores delgados, lógica en servicios, validación con Form Requests o reglas del componente, autorización con permisos/policies, consultas sin N+1 (eager loading), y un test de feature para cada comportamiento nuevo o bug corregido.

## Qué es

Intranet de la inmobiliaria **Cartagena Norte** (Colombia): inventarios de inmuebles (se diligencian en campo, se firman y se exportan a PDF), tickets PQRS (solicitudes de arrendatarios/propietarios atendidas con contratistas), propietarios/arrendatarios/condominios, contratistas, usuarios/roles y un registro del sistema.

Stack: Laravel 12 + Livewire 3 + PHPUnit 11 sobre PHP 8.2, MySQL, vistas con AdminLTE (`jeroennoten/laravel-adminlte`), Bootstrap 5 vía Laravel Mix, Spatie Permission, DomPDF y Maatwebsite Excel.

Tras la actualización, la app conserva el **esqueleto de Laravel 8**: `app/Http/Kernel.php`, `app/Console/Kernel.php` y los service providers en `app/Providers`. Los componentes Livewire viven en `App\Http\Livewire` (definido en `config/livewire.php`), no en `App\Livewire`. Los assets de Livewire se inyectan solos: nunca agregues `@livewireScripts`/`@livewireStyles` ni un import aparte de Alpine.

`CONTEXT.md`, `MEMORY.md` y `specs/` los escribieron herramientas anteriores y exageran el avance (todavía dicen Laravel 8 / Livewire 2). Tómalos como pistas y verifica contra el código.

## Comandos

```bash
composer install && npm install
php artisan migrate
php artisan db:seed                 # RoleSeeder, SystemSettingsSeeder, InventoryTemplateSeeder; + LocalDemoSeeder si APP_ENV=local
npm run dev | npm run watch | npm run prod   # Laravel Mix (webpack.mix.js)
php artisan serve

php artisan test                                    # toda la suite
php artisan test --filter=PqrsWorkflowTest          # una clase
php artisan test --filter=test_method_name          # un método
vendor/bin/phpunit tests/Feature/RoleManagementTest.php
```

No hay linter configurado, aparte de `.styleci.yml`.

### Base de datos de pruebas (importante)

Los tests usan `RefreshDatabase` contra la BD **MySQL** `cartagena_norte_testing` (forzada en `phpunit.xml`; debe existir). `tests/CreatesApplication.php` aborta la corrida si la BD activa no termina en `_testing`. Esto existe porque una configuración cacheada hizo una vez que la suite borrara la BD de desarrollo (`cartagena_norte_intranet`).

- Nunca ejecutes `php artisan config:cache` en local. Si el guard aborta, ejecuta `php artisan config:clear`. Nunca debilites el guard.
- En local MySQL corre con XAMPP; si la conexión falla, probablemente no está iniciado.

## Arquitectura

### Autorización (rutas, seeders y provider)

- `app/Support/CatalogoPermisos.php` es la **única fuente de verdad** de los permisos: módulos, nombres de permisos, etiquetas en español y roles por defecto. Los permisos se definen en código, no desde la interfaz; la pantalla de roles solo edita qué roles tienen qué permisos. Agregar un permiso = agregarlo ahí, proteger la ruta con `can:<permission>` y volver a correr el seeder.
- `routes/web.php` protege cada grupo con el middleware `can:`; `$permissionResource` reparte las acciones de un resource entre permisos (registra el grupo de `create` antes que el de `show`). Los componentes Livewire dependen del middleware `can:` de la ruta que los renderiza.
- `RoleSeeder` es aditivo (conserva lo editado desde la pantalla). `RestablecerPermisosSeeder` devuelve los roles a los valores por defecto del catálogo.
- `AuthServiceProvider`: `Gate::before` le concede todo al **Super Administrador**, excepto `CatalogoPermisos::SOLO_SU_ROL` (`contractor.admin`, que exige ficha de contratista). `system.logs` es una habilidad de Gate que ningún rol tiene. El primer super admin solo se crea desde consola: `php artisan usuarios:super-admin <email>`.
- Los nombres de los roles del sistema (`ROLES_SISTEMA`) se usan por nombre en el código y no se pueden renombrar ni eliminar.
- Reglas por registro: `InventarioPolicy`, `PqrsTicketPolicy`; trait de Livewire `AuthorizesInventoryEdits`.

### Inventarios

- `App\Http\Livewire\DiligenciarInventario`: el formulario de varios pasos para campo (nuevo y edición). Pensado para conectividad inestable: borrador en el servidor en `inventario_borradores` (`InventarioBorrador`; se autoguarda al cambiar de paso, al editar y por temporizador, y se puede retomar desde otro dispositivo) más un respaldo en `localStorage` en la vista, que se restaura con `restaurarDesdeDispositivo()`.
- `App\Services\Inventarios\InventarioFormulario` define la forma del estado del formulario (un array serializable: `inventario`, `secciones`, `valores` indexados **por sección**, `observaciones`, `residentes`, `vehiculos`), su validación y su persistencia. El almacenamiento sigue siendo compatible con los datos de v1: secciones principales → columnas de `propiedads`; habitaciones adicionales → `habitacions`; baños adicionales → `bano_adicionals`; cualquier otra sección → `inventario_secciones_extra` (JSON); residentes/vehículos → sus propias tablas. `SeccionFields` mapea las secciones a columnas de `propiedads`.
- Plantillas: `InventoryTemplate`/`InventoryTemplateItem`, editadas con el componente Livewire `TemplateBuilder`; presets en `app/Config/TemplatePresets.php`.
- El documento (vista previa HTML y PDF con DomPDF) comparte un solo cuerpo Blade (`inventarios/documento/cuerpo`); `App\Support\DocumentoInventario` incrusta las imágenes en base64 para el PDF. Firma: `FirmaInventarioController`.

### PQRS

- `App\Services\Pqrs\PqrsWorkflow` es el **único** lugar donde cambia el estado de un ticket: define la máquina de estados (`TRANSITIONS`: estados de origen permitidos, actor y texto para la bitácora) y registra cada paso en `pqrst_logs`. La autorización se resuelve antes (rutas/policies/tokens).
- `App\Services\PqrsService` contiene los casos de uso: prepara los datos, delega la transición en `PqrsWorkflow` y luego envía el correo. Un correo fallido nunca revierte el paso.
- `PqrsTicketObserver` genera el token público y el radicado `PQRS-{año}-{id}`.
- Las páginas públicas (sin login) de `PqrsPublicController` se acceden solo con tokens secretos de 64 caracteres (nunca con el id del ticket) y tienen límite de peticiones (`throttle:30,1`, más el limitador `pqrs-fotos` en `RouteServiceProvider`). El formulario público (`Livewire\Pqrs\CreateForm`) empieza por la cédula: un arrendatario registrado no debería tener que digitar nada más. Mantenlo con la menor fricción posible.
- Panel del contratista: `ContractorController::admin` + `App\Support\TrabajoContratista` (agrupa los trabajos asignados y elige la siguiente acción según el workflow, usando relaciones ya cargadas).

### Registro del sistema

`App\Support\Registro` escribe en `system_logs` (modelo `RegistroSistema`): errores (vía el canal de log `base_de_datos` / `App\Logging\ManejadorBaseDeDatos`), cambios en modelos (los que usan el trait `RegistraActividad`), actividad y eventos de acceso. Nunca debe lanzar excepciones y oculta contraseñas/tokens/firmas. El scheduler lo depura a diario (`model:prune`).

## Restricciones de producción

La v2 se desplegará **sobre la base de datos de producción existente**:

- Nunca edites una migración que ya pudo haber corrido en producción; crea una nueva.
- Los cambios de esquema y datos deben ser compatibles con los datos de v1 (p. ej. inventarios sin residentes ni filas de v2).
- El despliegue necesita `storage:link`, el cron de `schedule:run` y, en el primer despliegue de v2, `db:seed --class=RestablecerPermisosSeeder`.

### Hosting (Hostinger, subdominio)

Producción corre en Hostinger (hosting compartido) con la app y la carpeta pública separadas:

- La aplicación completa (`artisan`, `vendor`, `storage`…) vive en `~/domains/<dominio>/test`. Su carpeta `public/` está vacía.
- La raíz web del subdominio es `~/domains/<dominio>/public_html/test`: tiene el contenido de `public/` y un `index.php` propio, con rutas hacia la app. Ese `index.php` no se reemplaza con el del repositorio.
- PHP tiene deshabilitadas `exec()` y `symlink()`, así que `php artisan storage:link` falla. El enlace se crea por SSH:
  ```bash
  ln -s ~/domains/<dominio>/test/storage/app/public ~/domains/<dominio>/public_html/test/storage
  ```
- `public_path()` apunta por defecto a la carpeta `public/` vacía. Por eso el `index.php` del servidor debe llamar `$app->usePublicPath(__DIR__);`; si no, el logo del PDF del inventario (`DocumentoInventario::logo`) desaparece sin error. Ante archivos o imágenes faltantes en producción, revisa `public_path()` primero.
- El cron de hPanel debe correr **cada minuto** (`* * * * *`): `/usr/bin/php /home/<usuario>/domains/<dominio>/test/artisan schedule:run >> /dev/null 2>&1`.

## Demo local

`LocalDemoSeeder` (solo local/testing, idempotente) crea usuarios de demo con contraseña `password`, correos `.test` y teléfonos ficticios, para que ninguna persona real reciba correos ni enlaces de WhatsApp.