<?php

namespace Database\Seeders;

/**
 * Devuelve TODAS las asignaciones rol ↔ permiso del catálogo a sus valores por
 * defecto, descartando lo cambiado desde la pantalla de roles. Los roles
 * creados desde la pantalla pierden los permisos del catálogo.
 *
 *   php artisan db:seed --class=RestablecerPermisosSeeder
 *
 * Uso previsto: el primer despliegue de v2 sobre la BD de producción (los roles
 * de v1 traen permisos que v2 reparte distinto, p. ej. Contratista ya no ve el
 * listado de tickets).
 */
class RestablecerPermisosSeeder extends RoleSeeder
{
    protected bool $restablecer = true;
}
