<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Catálogo de permisos del sistema: única fuente de verdad.
 *
 * Los permisos se definen en código (no desde la pantalla) porque cada uno
 * protege rutas concretas (`can:templates.edit`, @can en vistas, menú). Uno
 * creado o renombrado a mano no protegería nada o dejaría a todos sin acceso.
 * Lo que sí se administra desde la pantalla es qué ROLES tienen cada permiso.
 *
 * RoleSeeder toma de aquí los permisos y sus roles por defecto; la pantalla de
 * roles, los nombres en español, la descripción y la agrupación por módulo.
 */
final class CatalogoPermisos
{
    /**
     * Acceso total (Gate::before en AuthServiceProvider): pasa cualquier permiso
     * o habilidad, incluso las que ningún otro rol puede tener (system.logs).
     * No se edita, no se elimina y solo otro Super Administrador lo asigna.
     */
    public const SUPER_ADMIN = 'Super Administrador';
    public const ADMIN = 'Administrador';
    public const AGENT = 'Agente Inmobiliario';
    public const ASSISTANT = 'Asistente administrativa';
    public const CONTRACTOR = 'Contratista';

    /**
     * Habilidad (Gate, no permiso de Spatie) del registro del sistema. Nadie la
     * tiene salvo el Super Administrador; no aparece en el formulario de roles.
     */
    public const VER_REGISTROS = 'system.logs';

    /**
     * Roles que el código usa por nombre (assignRole('Contratista'), seeders,
     * login): no se pueden renombrar ni eliminar desde la pantalla.
     */
    public const ROLES_SISTEMA = [self::SUPER_ADMIN, self::ADMIN, self::AGENT, self::ASSISTANT, self::CONTRACTOR];

    /**
     * Permisos que ni el Super Administrador recibe: son de otro tipo de usuario
     * (el panel del contratista exige tener ficha de contratista).
     */
    public const SOLO_SU_ROL = ['contractor.admin'];

    /**
     * módulo => [icono, permisos => [nombre => [etiqueta, descripción, roles por defecto]]].
     */
    private const MODULOS = [
        'Panel' => [
            'icono' => 'fas fa-tachometer-alt',
            'permisos' => [
                'panel.admin' => ['Ver el dashboard', 'Pantalla de inicio con indicadores generales.', [self::ADMIN]],
            ],
        ],
        'Inventarios' => [
            'icono' => 'fas fa-clipboard-list',
            'permisos' => [
                'inventories.list' => ['Ver listado', 'Listado de inventarios, observaciones y documentos firmados.', [self::ADMIN, self::AGENT, self::ASSISTANT]],
                'inventories.show' => ['Ver detalle', 'Abrir un inventario y su documento.', [self::ADMIN, self::AGENT, self::ASSISTANT]],
                'inventories.create' => ['Diligenciar y firmar', 'Crear inventarios, editarlos y recoger firmas (solo los propios).', [self::ADMIN, self::AGENT]],
                'inventories.edit-any' => ['Editar los de otros', 'Editar y firmar inventarios creados por otros usuarios.', [self::ADMIN]],
                'inventories.delete' => ['Eliminar', 'Eliminar inventarios.', [self::ADMIN]],
                'inventories.incidents' => ['Incidencias y PQRS', 'Reportar incidencias y crear PQRS desde el inventario (convertir o descartar las sugeridas).', [self::ADMIN, self::AGENT]],
            ],
        ],
        'Plantillas de inventario' => [
            'icono' => 'fas fa-layer-group',
            'permisos' => [
                'templates.list' => ['Ver plantillas', 'Listado de plantillas de inventario.', [self::ADMIN, self::AGENT]],
                'templates.create' => ['Crear plantillas', 'Crear plantillas nuevas.', [self::ADMIN, self::AGENT]],
                'templates.edit' => ['Editar plantillas', 'Modificar plantillas (aplica a los inventarios nuevos).', [self::ADMIN, self::AGENT]],
                'templates.delete' => ['Eliminar plantillas', 'Eliminar plantillas que ningún inventario usa.', [self::ADMIN]],
            ],
        ],
        'Propietarios y arrendatarios' => [
            'icono' => 'fas fa-users',
            'permisos' => [
                'owners.manage' => ['Gestionar', 'Propietarios, arrendatarios y condominios.', [self::ADMIN, self::AGENT, self::ASSISTANT]],
            ],
        ],
        'PQRS' => [
            'icono' => 'fas fa-file-alt',
            'permisos' => [
                'tickets.list' => ['Ver listado', 'Listado de tickets PQRS.', [self::ADMIN, self::AGENT, self::ASSISTANT]],
                'tickets.show' => ['Ver detalle', 'Abrir un ticket con su historial.', [self::ADMIN, self::AGENT, self::ASSISTANT]],
                'tickets.create' => ['Radicar', 'Radicar tickets desde el panel.', [self::ADMIN, self::AGENT, self::ASSISTANT]],
                'tickets.manage' => ['Gestionar', 'Validar, asignar contratista, agendar, cerrar y cancelar.', [self::ADMIN, self::AGENT, self::ASSISTANT]],
                'tickets.delete' => ['Eliminar', 'Eliminar tickets.', [self::ADMIN]],
            ],
        ],
        'Contratistas' => [
            'icono' => 'fas fa-hard-hat',
            'permisos' => [
                'contractors.manage' => ['Gestionar contratistas', 'Registrar y administrar contratistas (vista del operador).', [self::ADMIN, self::AGENT, self::ASSISTANT]],
                'contractor.admin' => ['Panel del contratista', 'Panel propio del contratista: aceptar, cotizar y reportar sus trabajos.', [self::CONTRACTOR]],
            ],
        ],
        'Usuarios' => [
            'icono' => 'fas fa-user-friends',
            'permisos' => [
                'users.list' => ['Ver usuarios', 'Listado de usuarios.', [self::ADMIN, self::ASSISTANT]],
                'users.create' => ['Crear y editar usuarios', 'Crear usuarios, editarlos y cambiarles el rol.', [self::ADMIN, self::ASSISTANT]],
                'users.delete' => ['Eliminar usuarios', 'Eliminar usuarios.', [self::ADMIN]],
            ],
        ],
        'Roles y permisos' => [
            'icono' => 'fas fa-user-shield',
            'permisos' => [
                'roles.table' => ['Ver roles', 'Listado de roles y catálogo de permisos.', [self::ADMIN]],
                'roles.show' => ['Ver detalle de un rol', 'Permisos y usuarios de un rol.', [self::ADMIN]],
                'roles.create' => ['Crear roles', 'Crear roles nuevos.', [self::ADMIN]],
                'roles.edit' => ['Editar roles', 'Cambiar nombre y permisos de un rol.', [self::ADMIN]],
                'roles.delete' => ['Eliminar roles', 'Eliminar roles que no tienen usuarios.', [self::ADMIN]],
            ],
        ],
    ];

    /**
     * Permisos del catálogo => roles por defecto.
     *
     * @return array<string, array<int, string>>
     */
    public static function rolesPorDefecto(): array
    {
        $mapa = [];
        foreach (self::MODULOS as $modulo) {
            foreach ($modulo['permisos'] as $nombre => [, , $roles]) {
                $mapa[$nombre] = $roles;
            }
        }

        return $mapa;
    }

    /** @return array<int, string> */
    public static function nombres(): array
    {
        return array_keys(self::rolesPorDefecto());
    }

    /**
     * Lo que el Super Administrador tiene asignado siempre: todo el catálogo
     * menos SOLO_SU_ROL. (Gate::before ya le da acceso; tenerlos asignados hace
     * que la pantalla lo muestre y que todo permiso configurado tenga algún rol,
     * que es como RoleSeeder distingue un permiso nuevo de uno ya configurado.)
     *
     * @return array<int, string>
     */
    public static function permisosSuperAdministrador(): array
    {
        return array_values(array_diff(self::nombres(), self::SOLO_SU_ROL));
    }

    public static function etiqueta(string $permiso): string
    {
        return self::buscar($permiso)['etiqueta'] ?? $permiso;
    }

    /**
     * Agrupa los permisos dados (modelos de Spatie) por módulo, en el orden del
     * catálogo. Los que existan en la BD pero no en el catálogo (heredados de
     * v1, por ejemplo) van a "Otros" para que no queden invisibles.
     *
     * @param  Collection<int, \Spatie\Permission\Models\Permission>  $permisos
     * @return array<int, array{modulo: string, icono: string, permisos: array<int, array{modelo: mixed, nombre: string, etiqueta: string, descripcion: string}>}>
     */
    public static function agrupar(Collection $permisos): array
    {
        $porNombre = $permisos->keyBy('name');
        $grupos = [];

        foreach (self::MODULOS as $modulo => $definicion) {
            $items = [];
            foreach ($definicion['permisos'] as $nombre => [$etiqueta, $descripcion]) {
                if ($porNombre->has($nombre)) {
                    $items[] = ['modelo' => $porNombre->pull($nombre), 'nombre' => $nombre, 'etiqueta' => $etiqueta, 'descripcion' => $descripcion];
                }
            }
            if ($items !== []) {
                $grupos[] = ['modulo' => $modulo, 'icono' => $definicion['icono'], 'permisos' => $items];
            }
        }

        if ($porNombre->isNotEmpty()) {
            $grupos[] = [
                'modulo' => 'Otros',
                'icono' => 'fas fa-question-circle',
                'permisos' => $porNombre->sortKeys()->map(fn ($modelo, $nombre) => [
                    'modelo' => $modelo,
                    'nombre' => $nombre,
                    'etiqueta' => $nombre,
                    'descripcion' => 'Permiso que no está en el catálogo actual; no protege ninguna pantalla.',
                ])->values()->all(),
            ];
        }

        return $grupos;
    }

    /** @return array{etiqueta: string, descripcion: string}|null */
    private static function buscar(string $permiso): ?array
    {
        foreach (self::MODULOS as $modulo) {
            if (isset($modulo['permisos'][$permiso])) {
                [$etiqueta, $descripcion] = $modulo['permisos'][$permiso];

                return ['etiqueta' => $etiqueta, 'descripcion' => $descripcion];
            }
        }

        return null;
    }
}
