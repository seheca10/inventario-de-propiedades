<?php

use App\Http\Controllers\Admin\CondominioController;
use App\Http\Controllers\Admin\ContractorController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EntregaLlavesController;
use App\Http\Controllers\Admin\FirmaInventarioController;
use App\Http\Controllers\Admin\HabitacionController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\ObservacionAdicionalController;
use App\Http\Controllers\Admin\OwnerController;
use App\Http\Controllers\Admin\PqrsController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\HomeController;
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

// Acciones estándar de un resource del módulo de inventarios.
$inventoryActions = [
    'inventories.create' => ['create', 'store', 'edit', 'update'],
    'inventories.list' => ['index', 'show'],
    'inventories.delete' => ['destroy'],
];

// =========================================================================
// Autenticación (el registro público está deshabilitado: los usuarios los
// crea un administrador desde el módulo de usuarios).
// =========================================================================
Auth::routes(['register' => false]);

Route::get('/home', [HomeController::class, 'index'])->name('home');

// =========================================================================
// Rutas públicas del flujo PQRS (arrendatario / propietario sin login)
// PENDIENTE: hoy se identifican por ID consecutivo; deben exigir un token
// o una URL firmada antes de ir a producción.
// =========================================================================
Route::get('pqrs/create', [PqrsController::class, 'create'])->name('pqrs.create');
Route::post('pqrs', [PqrsController::class, 'store'])->name('pqrs.store');
Route::get('pqrs/view-quote/{ticket}', [PqrsController::class, 'viewQuote'])->name('tenant.view-quote');
Route::post('/pqrs/quote/approve/{quote_id}', [PqrsController::class, 'approveQuote'])->name('pqrs.quote.approve');
Route::post('/pqrs/quote/reject/{quote_id}', [PqrsController::class, 'rejectQuote'])->name('pqrs.quote.reject');
Route::get('pqrs/show-schedule/{ticket}', [PqrsController::class, 'showSchedule'])->name('pqrs.show-schedule');
Route::post('pqrs/confirm-schedule/{ticket}', [PqrsController::class, 'confirmSchedule'])->name('tenant.schedule.confirm');
Route::get('/ticket-status/{ticket}', [PqrsController::class, 'publicStatus'])->name('pqrs.public-status');

Route::middleware('auth')->group(function () use ($permissionResource, $inventoryActions) {

    // =====================================================================
    // Dashboard
    // =====================================================================
    Route::get('/', [DashboardController::class, 'home'])->name('dashboard')->middleware('can:panel.admin');

    // =====================================================================
    // Inventarios
    // =====================================================================
    $permissionResource('inventarios', InventarioController::class, $inventoryActions);
    $permissionResource('observaciones-inventarios', ObservacionAdicionalController::class, $inventoryActions);
    $permissionResource('habitaciones', HabitacionController::class, $inventoryActions);
    $permissionResource('entrega-de-llaves', EntregaLlavesController::class, $inventoryActions);
    $permissionResource('signed-documents', FirmaInventarioController::class, $inventoryActions);

    Route::middleware('can:inventories.create')->group(function () {
        // Sobrescribe el nombre inventarios.create del resource (comportamiento existente).
        Route::get('inventarios/create/{tipo_de_propiedad}', [InventarioController::class, 'create'])->name('inventarios.create');
        Route::get('diligenciar/nuevo/inventario', [InventarioController::class, 'newFormatInventory'])->name('inventarios.diligenciar');
        Route::get('editar/inventario/{inventory}', [InventarioController::class, 'editnewFormatInventory'])->name('inventarios.editar');
        Route::get('sign-document/{inventario}', [FirmaInventarioController::class, 'signDocument'])->name('sign-document');

        // Flujo v1 de diligenciamiento por partes (propiedad → habitaciones → baños).
        // Aunque son GET, cargan formularios que escriben. Además del permiso, el
        // controlador exige ser dueño del inventario (InventarioPolicy::update).
        Route::get('/inventarios/informacion-de-la-propiedad/{inventario}', [InventarioController::class, 'informacionPropiedad'])->name('informacionPropiedad');
        Route::get('/inventarios/informacion-de-la-propiedad/observaciones/{propiedad}', [InventarioController::class, 'observacionPropiedad'])->name('observacionPropiedad');
        Route::get('/informacion-propiedad/habitaciones/{propiedad}', [InventarioController::class, 'informacionHabitacion'])->name('informacionHabitaciones');
        Route::get('/informacion-propiedad/baños/{propiedad}', [InventarioController::class, 'informacionBanos'])->name('informacionBanos');
    });

    Route::middleware('can:inventories.list')->group(function () {
        Route::get('show/observation/inventory/{inventario}', [InventarioController::class, 'verObservaciones'])->name('ver-observacion');
        Route::get('view-signed-document/{inventario}', [FirmaInventarioController::class, 'viewSignedDocument'])->name('view-document');
        Route::get('download-signed-document/{inventario}', [FirmaInventarioController::class, 'exportToPdf'])->name('download-document');
    });

    // Plantillas de inventario
    Route::middleware('can:templates.manage')->group(function () {
        Route::get('inventory-templates', [InventarioController::class, 'manageTemplates'])->name('inventory-templates.index');
        Route::get('inventory-templates/{template}/items', [InventarioController::class, 'showItems'])->name('inventory-templates.items');
        Route::get('inventory-templates/create', [InventarioController::class, 'createTemplate'])->name('inventory-templates.create');
    });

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
    $permissionResource('pqrs', PqrsController::class, [
        'tickets.list' => ['index'],
        'tickets.manage' => ['update'],
    ]);

    Route::middleware('can:tickets.show')->group(function () {
        Route::get('pqrs/show/admin/{pqrs}', [PqrsController::class, 'showTicket'])->name('pqrs.show-admin');
        Route::get('pqrs/{pqrs}/attachments', [PqrsController::class, 'attachments'])->name('pqrs.attachments');
    });

    Route::middleware('can:tickets.manage')->group(function () {
        Route::post('pqrs/{pqrs}/assign', [PqrsController::class, 'assignContractor'])->name('pqrs.assign');
        Route::put('pqrs/{ticket}/validate', [PqrsController::class, 'validateTicket'])->name('pqrs.validate');
        Route::post('pqrs/assignments/{ticket}', [PqrsController::class, 'assignTicket'])->name('pqrs.assignments');
        Route::post('pqrs/schedule-visit/{ticket}', [PqrsController::class, 'scheduleVisit'])->name('pqrs.schedule.store');
        Route::post('pqrs/validate-visit/{ticket}', [PqrsController::class, 'validateVisit'])->name('pqrs.validate-visit');
        Route::post('pqrs/ticket/close/{ticket}', [PqrsController::class, 'closeTicket'])->name('pqrs.close');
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
        Route::get('pqrs/report-visit/{ticket}', [PqrsController::class, 'registerScheuldeView'])->name('contractors.register-schedule-view');
        Route::post('contractors/register-scheulde/{ticket}', [PqrsController::class, 'registerScheuldeContractor'])->name('contractors.register-scheulde');
        Route::put('pqrs/work-start-schedule/{ticket}', [ContractorController::class, 'startWork'])->name('start.work-schedule');
        Route::put('/tickets/{ticket}/finalizar', [ContractorController::class, 'finishTicket'])->name('contractors.finish-ticket');
    });

    // =====================================================================
    // Usuarios y roles
    // =====================================================================
    $permissionResource('usuarios', UserController::class, [
        'users.create' => ['create', 'store', 'edit', 'update'],
        'users.list' => ['index', 'show'],
        'users.delete' => ['destroy'],
    ]);

    $permissionResource('roles', RoleController::class, [
        'roles.create' => ['create', 'store', 'edit', 'update'],
        'roles.table' => ['index'],
        'roles.show' => ['show'],
        'roles.delete' => ['destroy'],
    ]);
});
