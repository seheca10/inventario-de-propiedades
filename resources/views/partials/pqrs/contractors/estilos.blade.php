{{-- Estilos del panel del contratista. AdminLTE está en modo oscuro (config/adminlte.php), con respaldo para modo claro. --}}
<style>
    :root {
        --ct-texto: #1F2430; --ct-suave: #6B7280; --ct-borde: rgba(17, 24, 39, .10); --ct-fondo: rgba(17, 24, 39, .04);
        --ct-indigo: #3B36A8; --ct-cian: #0E9BCB; --ct-verde: #15803D; --ct-ambar: #B45309; --ct-rojo: #B91C1C;
    }
    .dark-mode {
        --ct-texto: #F3F4F6; --ct-suave: #A7AEBB; --ct-borde: rgba(255, 255, 255, .10); --ct-fondo: rgba(255, 255, 255, .05);
        --ct-indigo: #8F8BFF; --ct-cian: #4CC8F0; --ct-verde: #4ADE80; --ct-ambar: #FBBF24; --ct-rojo: #F87171;
    }

    .ct-head { display: flex; justify-content: space-between; align-items: flex-end; }
    .ct-eyebrow { font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--ct-cian); }
    .ct-hola { margin: 0; font-size: 1.7rem; font-weight: 700; }
    .ct-muted { color: var(--ct-suave) !important; }

    /* Resumen */
    .ct-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 1.5rem; }
    .ct-kpi { display: flex; flex-direction: column; padding: 14px 16px; border-radius: 12px; background: var(--ct-fondo); border: 1px solid var(--ct-borde); color: inherit !important; text-decoration: none !important; transition: transform .15s; }
    .ct-kpi:hover { transform: translateY(-2px); }
    .ct-kpi .n { font-size: 1.9rem; font-weight: 800; line-height: 1; }
    .ct-kpi .l { font-size: .8rem; color: var(--ct-suave); margin-top: 6px; }
    .ct-kpi-accion { border-color: var(--ct-cian); }
    .ct-kpi-accion .n { color: var(--ct-cian); }
    .ct-kpi-hoy .n { color: var(--ct-verde); }
    @media (max-width: 767px) { .ct-kpis { grid-template-columns: repeat(2, 1fr); } }

    .ct-seccion { font-size: 1rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; margin: 0 0 .9rem; display: flex; align-items: center; gap: 8px; }
    .ct-seccion span { font-size: .75rem; padding: 2px 9px; border-radius: 999px; background: var(--ct-fondo); border: 1px solid var(--ct-borde); }
    .ct-historial > summary { cursor: pointer; list-style: none; }
    .ct-historial > summary::-webkit-details-marker { display: none; }
    .ct-historial > summary::after { content: '\25BE'; margin-left: 4px; color: var(--ct-suave); }
    .ct-historial[open] > summary::after { content: '\25B4'; }

    /* Tarjeta */
    .ct-card { height: 100%; border-radius: 14px; overflow: hidden; border-top: 4px solid var(--ct-borde); margin-bottom: 0; }
    .ct-card .card-body { display: flex; flex-direction: column; gap: 12px; padding: 16px 18px; }
    .ct-por_hacer { border-top-color: var(--ct-cian); }
    .ct-en_espera { border-top-color: var(--ct-ambar); }
    .ct-historial .ct-card, .ct-card.ct-historial { opacity: .85; border-top-color: var(--ct-verde); }
    .ct-card-top { display: flex; justify-content: space-between; gap: 10px; }
    .ct-numero { font-size: .75rem; font-weight: 700; letter-spacing: .06em; color: var(--ct-suave); }
    .ct-problema { font-size: 1.1rem; font-weight: 700; line-height: 1.25; }
    .ct-categoria { font-size: .8rem; color: var(--ct-suave); }

    .ct-prio { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; padding: 3px 9px; border-radius: 999px; border: 1px solid currentColor; white-space: nowrap; }
    .ct-prio-alta { color: var(--ct-rojo); }
    .ct-prio-media { color: var(--ct-ambar); }
    .ct-prio-baja { color: var(--ct-suave); }

    .ct-sigue { display: flex; gap: 10px; align-items: flex-start; padding: 10px 12px; border-radius: 10px; background: var(--ct-fondo); font-size: .9rem; }
    .ct-sigue i { margin-top: 3px; color: var(--ct-cian); }
    .ct-en_espera .ct-sigue i { color: var(--ct-ambar); }
    .ct-card.ct-historial .ct-sigue i { color: var(--ct-verde); }

    .ct-visita { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; border: 1px dashed var(--ct-borde); }
    .ct-visita.hoy { border: 1px solid var(--ct-verde); background: rgba(74, 222, 128, .08); }
    .ct-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--ct-suave); }
    .ct-hoy { background: var(--ct-verde); color: #06260F; padding: 1px 7px; border-radius: 6px; margin-left: 4px; }
    .ct-fecha { font-weight: 700; }
    .ct-hora { font-size: .85rem; color: var(--ct-suave); }

    .ct-datos { list-style: none; padding: 0; margin: 0; font-size: .9rem; }
    .ct-datos li { display: flex; gap: 10px; align-items: baseline; padding: 3px 0; flex-wrap: wrap; }
    .ct-datos i { width: 14px; text-align: center; color: var(--ct-suave); }
    .ct-datos span { flex: 1; min-width: 0; }
    .ct-link { font-size: .8rem; font-weight: 600; color: var(--ct-cian) !important; white-space: nowrap; }

    .ct-contacto { display: flex; gap: 8px; }
    .ct-contacto .btn { flex: 1; }
    .ct-btn-wa { background: #25D366; color: #fff !important; border: 0; }
    .ct-btn-wa:hover { background: #1EBE5B; }
    .light-mode .btn-outline-light, body:not(.dark-mode) .btn-outline-light { color: var(--ct-texto); border-color: var(--ct-borde); }

    .ct-sin-fotos { font-size: .8rem; color: var(--ct-suave); }
    .ct-desc { font-size: .85rem; }
    .ct-desc summary { cursor: pointer; color: var(--ct-suave); }
    .ct-desc p { margin: 6px 0 0; white-space: pre-line; }

    .ct-rechazo { font-size: .85rem; padding: 8px 12px; border-radius: 10px; border-left: 3px solid var(--ct-rojo); background: rgba(248, 113, 113, .08); }

    .ct-acciones { margin-top: auto; }
    .ct-btn-primario { background: var(--ct-cian); color: #04222E !important; font-weight: 700; border: 0; }
    .ct-btn-primario:hover { filter: brightness(1.08); }
    .ct-btn-exito { background: var(--ct-verde); color: #06260F !important; font-weight: 700; border: 0; }

    .ct-pie { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: .75rem; color: var(--ct-suave); border-top: 1px solid var(--ct-borde); padding-top: 10px; }

    .ct-total { padding: 12px 14px; border-radius: 10px; background: var(--ct-fondo); border: 1px solid var(--ct-borde); }
    .ct-total-valor { font-size: 1.4rem; font-weight: 800; color: var(--ct-cian); }

    .ct-version { text-align: center; font-size: .78rem; color: var(--ct-suave); margin: 24px 0 8px; }
</style>
