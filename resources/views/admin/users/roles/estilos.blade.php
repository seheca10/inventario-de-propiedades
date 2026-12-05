{{-- Estilos del módulo de roles. AdminLTE está en modo oscuro (config/adminlte.php), con respaldo para modo claro. --}}
<style>
    :root {
        --rl-texto: #1F2430; --rl-suave: #6B7280; --rl-borde: rgba(17, 24, 39, .10); --rl-fondo: rgba(17, 24, 39, .04);
        --rl-tarjeta: #FFFFFF; --rl-acento: #2563EB; --rl-verde: #15803D; --rl-ambar: #B45309; --rl-rojo: #B91C1C;
    }
    .dark-mode {
        --rl-texto: #F3F4F6; --rl-suave: #A7AEBB; --rl-borde: rgba(255, 255, 255, .09); --rl-fondo: rgba(255, 255, 255, .045);
        --rl-tarjeta: #343A40; --rl-acento: #5AA9FF; --rl-verde: #4ADE80; --rl-ambar: #FBBF24; --rl-rojo: #F87171;
    }

    .rl-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
    .rl-head h1 { margin: 0; font-size: 1.6rem; font-weight: 700; }
    .rl-head p { margin: 2px 0 0; color: var(--rl-suave); font-size: .9rem; }
    .rl-muted { color: var(--rl-suave) !important; }

    .rl-alert { border: 0; border-radius: 10px; }

    /* Pestañas */
    .rl-tabs { display: inline-flex; gap: 4px; padding: 4px; border-radius: 10px; background: var(--rl-fondo); border: 1px solid var(--rl-borde); margin-bottom: 1rem; }
    .rl-tabs button { border: 0; background: transparent; color: var(--rl-suave); padding: 7px 14px; border-radius: 7px; font-weight: 600; font-size: .9rem; }
    .rl-tabs button.activo { background: var(--rl-tarjeta); color: var(--rl-texto); box-shadow: 0 1px 4px rgba(0,0,0,.15); }

    /* Tarjetas de roles */
    .rl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 14px; }
    .rl-card { display: flex; flex-direction: column; gap: 12px; padding: 16px 18px; border-radius: 14px; background: var(--rl-tarjeta); border: 1px solid var(--rl-borde); }
    .rl-card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
    .rl-nombre { font-size: 1.05rem; font-weight: 700; color: var(--rl-texto); }
    .rl-tag { display: inline-block; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; padding: 2px 8px; border-radius: 999px; border: 1px solid currentColor; color: var(--rl-suave); white-space: nowrap; }
    .rl-tag-admin { color: var(--rl-ambar); }
    .rl-datos { display: flex; gap: 16px; font-size: .85rem; color: var(--rl-suave); }
    .rl-datos strong { color: var(--rl-texto); }
    .rl-barra { height: 6px; border-radius: 999px; background: var(--rl-fondo); overflow: hidden; }
    .rl-barra span { display: block; height: 100%; background: var(--rl-acento); border-radius: 999px; }
    .rl-modulos { display: flex; flex-wrap: wrap; gap: 5px; }
    .rl-chip { font-size: .75rem; padding: 3px 9px; border-radius: 999px; background: var(--rl-fondo); border: 1px solid var(--rl-borde); color: var(--rl-texto); }
    .rl-acciones { display: flex; gap: 6px; margin-top: auto; padding-top: 4px; border-top: 1px solid var(--rl-borde); padding-top: 12px; }
    .rl-acciones .btn { border-radius: 8px; }
    .rl-acciones form { margin: 0; }

    /* Matriz de permisos */
    .rl-matriz-wrap { border-radius: 14px; border: 1px solid var(--rl-borde); background: var(--rl-tarjeta); overflow: auto; }
    .rl-matriz { width: 100%; margin: 0; color: var(--rl-texto); border-collapse: separate; border-spacing: 0; }
    .rl-matriz th, .rl-matriz td { padding: 10px 14px; border-bottom: 1px solid var(--rl-borde); vertical-align: middle; }
    .rl-matriz thead th { position: sticky; top: 0; background: var(--rl-tarjeta); font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: var(--rl-suave); text-align: center; white-space: nowrap; z-index: 1; }
    .rl-matriz thead th:first-child { text-align: left; }
    .rl-matriz .rl-fila-modulo td { background: var(--rl-fondo); font-weight: 700; font-size: .8rem; text-transform: uppercase; letter-spacing: .06em; color: var(--rl-suave); }
    .rl-matriz td.c { text-align: center; }
    .rl-matriz code { font-size: .72rem; color: var(--rl-suave); background: transparent; padding: 0; }
    .rl-si { color: var(--rl-verde); }
    .rl-no { color: var(--rl-borde); }

    /* Formulario */
    .rl-panel { border-radius: 14px; background: var(--rl-tarjeta); border: 1px solid var(--rl-borde); padding: 18px 20px; margin-bottom: 14px; }
    .rl-modulo { border-radius: 12px; border: 1px solid var(--rl-borde); overflow: hidden; height: 100%; }
    .rl-modulo-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 14px; background: var(--rl-fondo); border-bottom: 1px solid var(--rl-borde); }
    .rl-modulo-head h6 { margin: 0; font-weight: 700; }
    .rl-modulo-head label { margin: 0; font-size: .8rem; color: var(--rl-suave); font-weight: 600; cursor: pointer; }
    .rl-permiso { display: flex; gap: 10px; align-items: flex-start; padding: 10px 14px; margin: 0; cursor: pointer; font-weight: 400; border-bottom: 1px solid var(--rl-borde); }
    .rl-permiso:last-child { border-bottom: 0; }
    .rl-permiso:hover { background: var(--rl-fondo); }
    .rl-permiso input { margin-top: 4px; width: 16px; height: 16px; flex-shrink: 0; accent-color: var(--rl-acento); }
    .rl-permiso .t { font-weight: 600; color: var(--rl-texto); }
    .rl-permiso .d { font-size: .8rem; color: var(--rl-suave); }
    .rl-permiso code { font-size: .7rem; color: var(--rl-suave); background: transparent; padding: 0; }
    .rl-barra-guardar { position: sticky; bottom: 0; z-index: 5; display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 20px; border-radius: 14px; background: var(--rl-tarjeta); border: 1px solid var(--rl-borde); box-shadow: 0 -6px 20px rgba(0,0,0,.18); }

    @media (max-width: 575px) {
        .rl-barra-guardar { flex-direction: column; align-items: stretch; }
        .rl-tabs { display: flex; }
        .rl-tabs button { flex: 1; }
    }
</style>
