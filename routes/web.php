<?php

use App\Http\Controllers\Admin\CondominioController;
use App\Http\Controllers\Admin\ContractorController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FirmaInventarioController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\ObservacionAdicionalController;
use App\Http\Controllers\Admin\OwnerController;
use App\Http\Controllers\Admin\PqrsController;
use App\Http\Controllers\Admin\RegistroSistemaController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PqrsPublicController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Autorización: cada grupo exige un permiso de Spatie (ver RoleSeeder).
| Livewire 2 vuelve a aplicar el middleware `can:` de la ruta en cada petición
| de sus componentes, así que esto también protege los formularios Livewire.
|
*/

/**
 * Registra un resource repartiendo sus acciones entre permisos.
 *
 * El orden importa: el grupo con `create` debe registrarse antes que el de
 * `show`, o GET {uri}/create sería capturado por {uri}/{id}.
 *
 * @param  array<string, array<int, string>>  $actionsByPermission
 */
$permissionResource = function (string $uri, string $controller, array $actionsByPermission): void {
    foreach ($actionsByPermission as $permission => $actions) {
        Route::resource($uri, $controller)->only($actions)->middleware("can:{$permission}");
    }
};

// =========================================================================
// Autenticación (el registro público está deshabilitado: los usuarios los
// crea un administrador desde el módulo de usuarios).
// =========================================================================
Auth::routes(['register' => false]);

Route::get('/home', [HomeController::class, 'index'])->name('home');

// =========================================================================
// PQRS público (arrendatario / propietario, sin login). Se accede con tokens
// secretos de 64 caracteres, nunca con el id del ticket. Limitado por IP.
// =========================================================================
Route::middleware('throttle:30,1')->group(function () {
    // Radicación (el envío lo procesa el componente Livewire Pqrs\CreateForm)
    Route::get('pqrs/create', [PqrsController::class, 'create'])->name('pqrs.create');

    // Arrendatario: seguimiento del ticket y elección de fecha de visita/trabajo
    Route::get('pqrs/seguimiento/{token}', [PqrsPublicController::class, 'show'])->name('pqrs.public.show');
    Route::get('pqrs/seguimiento/{token}/agenda', [PqrsPublicController::class, 'schedule'])->name('pqrs.public.schedule');
    Route::post('pqrs/seguimiento/{token}/agenda', [PqrsPublicController::class, 'confirmSchedule'])->name('pqrs.public.schedule.confirm');
    // Fotos del daño después de radicar (máx. 10 envíos por hora por IP).
    Route::post('pqrs/seguimiento/{token}/fotos', [PqrsPublicController::class, 'addPhotos'])->name('pqrs.public.photos')->middleware('throttle:pqrs-fotos');

    // Propietario: revisión de la cotización
    Route::get('pqrs/cotizacion/{quoteToken}', [PqrsPublicController::class, 'quote'])->name('pqrs.public.quote');
    Route::post('pqrs/cotizacion/{quoteToken}/aprobar', [PqrsPublicController::class, 'approveQuote'])->name('pqrs.public.quote.approve');
    Route::post('pqrs/cotizacion/{quoteToken}/rechazar', [PqrsPublicController::class, 'rejectQuote'])->name('pqrs.public.quote.reject');
});

Route::middleware('auth')->group(function () use ($permissionResource) {

    // =====================================================================
    // Dashboard
    // =====================================================================
    Route::get('/', [DashboardController::class, 'home'])->name('dashboard')->middleware('can:panel.admin');

    // =====================================================================
    // Inventarios. Se diligencian y editan solo con el formulario v2
    // (Livewire DiligenciarInventario); el flujo v1 por partes se retiró. Los
    // inventarios v1 a medias se completan desde "Continuar" → editar.
    // Además del permiso, editar y firmar exigen ser dueño (InventarioPolicy).
    // =====================================================================
    Route::middleware('can:inventories.create')->group(function () {
        Route::get('diligenciar/nuevo/inventario', [InventarioController::class, 'newFormatInventory'])->name('inventarios.diligenciar');
        Route::get('editar/inventario/{inventory}', [InventarioController::class, 'editnewFormatInventory'])->name('inventarios.editar');
        Route::get('sign-document/{inventario}', [FirmaInventarioController::class, 'signDocument'])->name('sign-document');
        Route::post('signed-documents', [FirmaInventarioController::class, 'store'])->name('signed-documents.store');
    });

    Route::middleware('can:inventories.list')->group(function () {
        Route::get('inventarios', [InventarioController::class, 'index'])->name('inventarios.index');
        Route::get('inventarios/{inventario}/incidencias', [InventarioController::class, 'incidents'])->name('inventarios.incidents');
        Route::get('observaciones-inventarios', [ObservacionAdicionalController::class, 'index'])->name('observaciones-inventarios.index');
        Route::get('show/observation/inventory/{inventario}', [InventarioController::class, 'verObservaciones'])->name('ver-observacion');
        Route::get('view-signed-document/{inventario}', [FirmaInventarioController::class, 'viewSignedDocument'])->name('view-document');
        Route::get('download-signed-document/{inventario}', [FirmaInventarioController::class, 'exportToPdf'])->name('download-document');
    });

    // Plantillas de inventario. El guardado lo hace el componente Livewire
    // TemplateBuilder, que vuelve a verificar templates.create / templates.edit.
    Route::get('inventory-templates', [InventarioController::class, 'manageTemplates'])->name('inventory-templates.index')->middleware('can:templates.list');
    Route::get('inventory-templates/create', [InventarioController::class, 'createTemplate'])->name('inventory-templates.create')->middleware('can:templates.create');
    Route::get('inventory-templates/{template}/edit', [InventarioController::class, 'editTemplate'])->name('inventory-templates.edit')->middleware('can:templates.edit');
    Route::delete('inventory-templates/{template}', [InventarioController::class, 'destroyTemplate'])->name('inventory-templates.destroy')->middleware('can:templates.delete');

    // =====================================================================
    // Propietarios, arrendatarios y condominios
    // =====================================================================
    Route::middleware('can:owners.manage')->group(function () {
        Route::resource('condominios', CondominioController::class);
        Route::get('propietarios/lista', [OwnerController::class, 'index'])->name('owners.list');
        Route::get('/propietarios/show/info/{owner}', [OwnerController::class, 'showProperties'])->name('owners.show');
        Route::get('arrendatarios/lista', [TenantController::class, 'index'])->name('tenants.list');
    });

    // =====================================================================
    // PQRS — vista del operador
    // =====================================================================
    // La validación y la radicación desde el dashboard son componentes Livewire
    // (Pqrs\Modals\ValidateTicketModal y Pqrs\AdminCreateForm) en estas páginas.
    Route::get('pqrs', [PqrsController::class, 'index'])->name('pqrs.index')->middleware('can:tickets.list');
    Route::get('pqrs/show/admin/{pqrs}', [PqrsController::class, 'showTicket'])->name('pqrs.show-admin')->middleware('can:tickets.show');

    Route::middleware('can:tickets.manage')->group(function () {
        Route::post('pqrs/assignments/{ticket}', [PqrsController::class, 'assignTicket'])->name('pqrs.assignments');
        Route::post('pqrs/schedule-visit/{ticket}', [PqrsController::class, 'scheduleVisit'])->name('pqrs.schedule.store');
        Route::post('pqrs/requote/{ticket}', [PqrsController::class, 'requestRequote'])->name('pqrs.requote');
        Route::post('pqrs/ticket/close/{ticket}', [PqrsController::class, 'closeTicket'])->name('pqrs.close');
        Route::post('pqrs/ticket/cancel/{ticket}', [PqrsController::class, 'cancelTicket'])->name('pqrs.cancel');
        Route::patch('pqrs/ticket/cost-bearer/{ticket}', [PqrsController::class, 'updateCostBearer'])->name('pqrs.cost-bearer');
        // Gestión interna: la inmobiliaria hace los pasos de la parte ausente.
        Route::patch('pqrs/ticket/internal-management/{ticket}', [PqrsController::class, 'updateInternalManagement'])->name('pqrs.internal-management');
        Route::post('pqrs/ticket/on-behalf/schedule/{ticket}', [PqrsController::class, 'chooseDateOnBehalf'])->name('pqrs.on-behalf.schedule');
        Route::post('pqrs/ticket/on-behalf/quote/{ticket}', [PqrsController::class, 'decideQuoteOnBehalf'])->name('pqrs.on-behalf.quote');
        // Fotos del daño que el arrendatario envió por otro medio (p. ej. WhatsApp).
        Route::post('pqrs/ticket/photos/{ticket}', [PqrsController::class, 'addPhotos'])->name('pqrs.photos');
    });

    // =====================================================================
    // Contratistas — gestión por parte del operador
    // =====================================================================
    Route::resource('contractors', ContractorController::class)->middleware('can:contractors.manage');

    // =====================================================================
    // Contratistas — panel del propio contratista. Además del permiso, cada
    // acción verifica en el controlador que el ticket esté asignado a él
    // (PqrsTicketPolicy::work).
    // =====================================================================
    Route::middleware('can:contractor.admin')->group(function () {
        Route::get('contractors-admin', [ContractorController::class, 'admin'])->name('contractors.admin');
        Route::post('contractors/accept-ticket/{ticket}', [ContractorController::class, 'acceptAssignment'])->name('contractors.accept-ticket');
        Route::post('contractors/quote-ticket/{ticket}', [ContractorController::class, 'generateQuote'])->name('contractors.quote-ticket');
        // Reporte de la visita confirmada: diagnóstico, o fin del trabajo con evidencias.
        Route::get('pqrs/report-visit/{ticket}', [ContractorController::class, 'reportVisitForm'])->name('contractors.register-schedule-view');
        Route::post('contractors/register-scheulde/{ticket}', [ContractorController::class, 'reportVisit'])->name('contractors.register-scheulde');
        Route::put('pqrs/work-start-schedule/{ticket}', [ContractorController::class, 'startWork'])->name('start.work-schedule');
    });

    // =====================================================================
    // Usuarios y roles
    // =====================================================================
    $permissionResource('usuarios', UserController::class, [
        'users.create' => ['create', 'store', 'edit', 'update'],
        'users.list' => ['index', 'show'],
        'users.delete' => ['destroy'],
    ]);

    // Registro del sistema (errores, actividad, accesos): solo Super Administrador.
    Route::get('registro-sistema', [RegistroSistemaController::class, 'index'])->name('registro-sistema.index')->middleware('can:system.logs');

    $permissionResource('roles', RoleController::class, [
        'roles.create' => ['create', 'store'],
        'roles.edit' => ['edit', 'update'],
        'roles.table' => ['index'],
        'roles.show' => ['show'],
        'roles.delete' => ['destroy'],
    ]);
});
