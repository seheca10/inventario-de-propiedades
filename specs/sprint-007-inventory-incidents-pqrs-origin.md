# Spec: Sprint 7 - Incidencias de inventario → PQRS, y origen de los tickets

## Información

- **Sprint**: 7
- **Título**: Vincular inventarios con PQRS y registrar el origen de cada ticket
- **Estado**: Aprobada (2026-12-04). Implementación en curso: commits 1–7 hechos.
- **Objetivo**: Que todo daño detectado al diligenciar un inventario pueda convertirse en un ticket PQRS sin volver a digitarlo, con trazabilidad completa en ambos sentidos (inventario ↔ ticket ↔ inmueble), y que cada ticket diga **quién** lo reportó y **por qué canal** entró.
- **Métrica de éxito**: el 100 % de las incidencias confirmadas en un inventario terminan con un ticket o con un descarte justificado; desde cualquier ticket se llega al inventario que lo originó y viceversa, y la línea de tiempo muestra creación → seguimiento → finalización → cierre.

## Decisiones tomadas con el equipo

| # | Tema | Decisión |
|---|------|----------|
| 1 | Qué es una incidencia | **Ambas vías, en todo momento**: el sistema la *sugiere* cuando un ítem queda en `Malo`, y el inspector también puede reportar un daño manualmente en cualquier ítem. El inspector confirma o descarta cada sugerencia. Aplica a cualquier tipo de inventario. |
| 2 | Cuándo nace el PQRS | **Al guardar el inventario**: una pantalla de resumen muestra "Se detectaron N incidencias, ¿crear PQRS?" con una casilla por cada una. **Un ticket por incidencia** (cada daño puede requerir otro contratista y otro responsable del costo) y las fotos del ítem pasan al ticket como fotos del daño. |
| 3 | Origen | Se separan dos conceptos: **quién reporta** (`reporter_type`) y **por qué canal** entra (`channel`). |
| 4 | Trazabilidad | **Total**: el vínculo se ve desde el inventario, desde el ticket y desde el historial del inmueble, con fecha de generación, seguimiento, finalización, cierre y resolución. |
| 5 | Quién asume el costo | Depende del tipo de inventario: en un inventario de **entrega** (el inmueble se entrega al arrendatario) paga el **propietario**; en uno de **recepción** (el arrendatario devuelve el inmueble) paga por defecto el **arrendatario**. El operador puede cambiarlo, y el cambio queda en la bitácora. |
| 6 | Parte ausente | La **inmobiliaria gestiona internamente** los pasos de la parte que no está o no existe en el sistema (elegir fechas de visita y de trabajo, aprobar o rechazar la cotización), actuando **en nombre de** ella y dejando constancia de por qué. Es el "tercer actor" del flujo. Ver "Gestión interna". |
| 7 | Tickets al guardar, backfill y sugerencias | Se aceptan las propuestas: el ticket nace al **guardar** el inventario; los tickets `staff` existentes quedan con `reporter_type = null` ("No registrado"); solo `Malo` sugiere una incidencia. |
| 8 | Inventarios existentes | Producción tiene 8 inventarios (muestra del 2026-12-04): se vinculan a mano o al registrar su apartamento, sin comando masivo. La dirección de la unidad se generaliza (agrupación + unidad) para cubrir torres, manzanas, interiores y casas. Ver "Vinculación de inventarios con inmuebles". |

> Interpretación de la respuesta 5: la segunda frase dice "en caso de que sea una *entrega*… debería asumirlo el arrendatario". La tomamos como **recepción** (devolución del inmueble), porque la entrega ya quedó asignada al propietario.

## Contexto: qué existe hoy (verificado en el código)

- **El inventario no está vinculado a un inmueble del módulo PQRS.** `inventarios` guarda `condominio` (id como texto o nombre en datos v1), `torre`, `numero_apartamento`, el nombre del arrendatario y `numero_identificacion_arrendatario`. El ticket usa `apartment_id`, `tenant_id`, `owner_id` y `condominio_id`. No hay ninguna FK entre los dos mundos.
- **El inventario no tiene tipo.** No existe la distinción entre entrega y recepción; todos los inventarios actuales son de entrega.
- **Estados de ítem**: `InventarioFormulario::ESTADOS = ['Bueno', 'Regular', 'Malo', 'N/A']`. `DiligenciarInventario::tieneEstadosMalos()` ya detecta los `Malo`. Las observaciones (`ObservacionAdicional`) tienen texto, sección e `imagen_evidencia`.
- **Origen del ticket**: `pqrs_tickets.source` solo admite `tenant` (formulario público) y `staff` (intranet). Mezcla quién reporta con el canal y no contempla propietario, inmobiliaria ni terceros.
- **Quién aprueba la cotización**: `PqrsWorkflow::TRANSITIONS['approve_quote'|'reject_quote']` tiene como actor fijo `owner`, y el token de `TicketQuote` se le envía al propietario. Si el arrendatario asume el costo, esto tiene que cambiar.
- **Bitácora**: `pqrst_logs` ya registra cada transición con actor y texto. `PqrsTicket` tiene `assigned_at`, `completed_at`, `closed_at` y `cancelled_at`.
- **Radicación interna**: `PqrsService::createFromStaff()` exige un arrendatario y un apartamento ya identificados, y el ticket nace `validated`. El formulario público admite el caso sin vincular (`condominio_id` + `reported_block` + `reported_unit` + datos del reportante) y el ticket nace `created`.

## Alcance

### Incluido
1. Tipo de inventario (entrega / recepción).
2. Vínculo del inventario con el inmueble (`apartment_id`) y el arrendatario (`tenant_id`) cuando se pueden resolver.
3. Incidencias de inventario: sugeridas y manuales, confirmadas o descartadas, persistidas con el inventario.
4. Conversión de incidencias en tickets PQRS al guardar, y conversión posterior de las que quedaron pendientes.
5. Origen del ticket: `reporter_type` + `channel`, en todos los puntos de radicación.
6. Responsable del costo (`cost_bearer`) y aprobación de la cotización por quien paga.
7. Trazabilidad: paneles en el inventario y en el ticket, historial del inmueble, sección en el PDF y aviso en el siguiente inventario del mismo inmueble.

### Fuera de alcance (sprints siguientes)
- Inspecciones periódicas como tercer tipo de inventario (el diseño lo deja abierto).
- Cobro del arreglo al arrendatario (descuento de depósito o póliza): aquí solo se registra quién asume el costo.
- Canales WhatsApp, teléfono o correo con integración automática: se pueden *registrar* como canal al radicar desde la intranet, pero no se integran.

## Modelo de datos

Todo son **migraciones nuevas y aditivas**: columnas nulas o con valor por defecto, sin tocar migraciones que ya corrieron en producción. Los inventarios y tickets v1 siguen funcionando sin filas nuevas.

### 1. `inventarios` (columnas nuevas)

| Columna | Tipo | Notas |
|---|---|---|
| `inventory_type` | string(20), default `move_in` | `move_in` (entrega) \| `move_out` (recepción). La migración rellena los existentes con `move_in`. En la interfaz: "Entrega" / "Recepción". |
| `apartment_id` | FK nula → `apartments` | Se resuelve al guardar (ver "Resolución del inmueble"). Nula en v1 y cuando no hay coincidencia. |
| `tenant_id` | FK nula → `tenants` | Se resuelve por `numero_identificacion_arrendatario`. |

`inventory_type` se elige en el primer paso del formulario y viaja en el estado (`inventario.inventory_type`), así que el borrador y el respaldo en `localStorage` lo conservan.

### 2. `inventory_incidents` (tabla nueva) — modelo `InventoryIncident`

| Columna | Tipo | Notas |
|---|---|---|
| `id` | PK | |
| `inventario_id` | FK → `inventarios`, cascade on delete* | *Ver "Reglas": un inventario con tickets no se puede eliminar. |
| `uuid` | uuid, único | Lo genera el cliente: identifica la incidencia en el borrador y evita duplicados al reintentar con conectividad inestable. |
| `section_key` / `section_title` | string | Sección del formulario (misma clave que `valores`). |
| `item_key` / `item_label` | string, nulo | Ítem de la plantilla; nulo si el daño es de la sección en general. |
| `item_condition` | string, nulo | Estado del ítem al reportar (`Malo`, `Regular`…), como evidencia. |
| `origin` | string | `suggested` (el sistema la propuso por `Malo`) \| `manual` (la reportó el inspector). |
| `status` | string | `pending` \| `dismissed` \| `converted` (ver ciclo de vida). |
| `description` | text | Obligatoria para convertir. |
| `category` / `issue_type` | string, nulo | De `config('pqrs.categories')`; obligatorios para convertir. |
| `priority` | string, nulo | Default `config('pqrs.default_priority')`. |
| `cost_bearer` | string | `owner` \| `tenant`; el default sale de `inventory_type`. |
| `photos` | json | Rutas en `storage` (cero o más). |
| `dismissal_reason` | string, nulo | Obligatorio si `status = dismissed`. |
| `pqrs_ticket_id` | FK nula → `pqrs_tickets`, **única** | Una incidencia genera como máximo un ticket. |
| `created_by`, `decided_by` | FK → `users` | Quién la reportó y quién la convirtió o descartó. |
| `decided_at` | datetime nulo | Momento de la conversión o el descarte. |
| timestamps | | |

Usa el trait `RegistraActividad` para que cada cambio quede en el registro del sistema.

**Por qué una tabla propia y no reutilizar `ObservacionAdicional`**: la observación es texto libre del documento firmado; la incidencia tiene ciclo de vida, responsable, categoría y vínculo con un ticket. La incidencia puede *copiarse* como observación en el documento, pero no la reemplaza.

**El estado de resolución no se duplica**: "en seguimiento / finalizado / cerrado / resuelto" se **deriva del ticket** (`status`, `completed_at`, `closed_at`, `cancelled_at` y `pqrst_logs`). Así no hay dos fuentes de verdad y `PqrsWorkflow` sigue siendo el único lugar donde cambia el estado.

### 3. `pqrs_tickets` (columnas nuevas)

| Columna | Tipo | Notas |
|---|---|---|
| `reporter_type` | string(20), nulo | `tenant` (arrendatario) \| `owner` (propietario) \| `agency` (inmobiliaria) \| `third_party` (tercero: vecino, administración, otro). |
| `channel` | string(20), nulo | `public_form` \| `intranet` \| `inventory` \| `phone` \| `whatsapp` \| `email`. |
| `cost_bearer` | string(10), default `owner` | `owner` \| `tenant`. Todos los tickets actuales quedan con `owner`, que es lo que pasa hoy. |
| `reporter_relationship` | string, nulo | Solo para `third_party`: texto libre ("Administración del conjunto", "Vecino 502"…). |

Se **conserva** `source` (no se borra ni se renombra) para no romper datos v1 ni consultas existentes; deja de ser la fuente de verdad y se marca como deprecado en el modelo. Constantes nuevas en `PqrsTicket` (`REPORTER_*`, `CHANNEL_*`, `COST_BEARER_*`) con sus etiquetas en español.

**Backfill** (migración de datos idempotente):

| `source` actual | `channel` | `reporter_type` |
|---|---|---|
| `tenant` | `public_form` | `tenant` |
| `staff` | `intranet` | `null` → "No registrado" (no se sabe a nombre de quién radicó el operador) |

## Ciclo de vida de una incidencia

```
              ┌── inspector la descarta (con motivo) ──► dismissed
pending ──────┤
(sugerida o   └── se convierte en ticket ────────────────► converted ── el ticket sigue su flujo PQRS
 manual)                                                    (vínculo pqrs_ticket_id)
```

- **Sugerida**: al poner un ítem en `Malo`, el formulario agrega una incidencia `pending/suggested` para ese ítem. Si el ítem vuelve a otro estado antes de guardar y la sugerencia no se editó, se retira sola. Si ya se editó, se pregunta antes de quitarla.
- **Manual**: botón "Reportar daño" en cada ítem y en cada sección, con cualquier estado (incluso `Bueno` o `Regular`).
- **Descartada**: exige motivo ("desgaste normal", "ya reportado en PQRS-2026-41"…). Queda registrada; no se borra.
- **Convertida**: tiene `pqrs_ticket_id`. Ya no se puede editar ni borrar desde el inventario, aunque se edite el ítem o el inventario. Cualquier corrección se hace en el ticket.
- **Pendiente sin decidir al guardar**: se guarda como `pending` y se puede convertir después desde el detalle del inventario (bandeja "Incidencias pendientes").

## Flujo en el formulario de campo (`DiligenciarInventario`)

1. **Paso 2** (ficha del inmueble; el paso 1 solo elige la plantilla): selector **Tipo de inventario** (Entrega / Recepción) al inicio, obligatorio en los nuevos. Al editar un v1 aparece "Entrega".
2. **Pasos por sección**: en cada ítem `Malo` aparece la insignia "Incidencia sugerida" con un acceso para completar la descripción, la categoría y las fotos. Botón "Reportar daño" en todos los ítems. Todo vive en el estado del formulario (nueva clave `incidencias`, indexada por `uuid`), así que se autoguarda en `inventario_borradores` y en `localStorage` como el resto. **Nada de esto requiere conexión en el momento.**
3. **Paso de resumen (paso 5 "Incidencias", antes de "Guardar")**: "Se detectaron N incidencias". Por cada una: ítem, foto, descripción, categoría, responsable del costo (precargado según el tipo de inventario) y tres opciones: **Crear PQRS** (marcada por defecto), **Descartar** (pide motivo) o **Decidir después**. Valida que las marcadas para PQRS tengan descripción, categoría y tipo de daño.
4. **Guardar**: en una sola transacción, `InventarioFormulario::guardar()` persiste el inventario y sus incidencias; luego un servicio nuevo convierte las marcadas. Si la conversión de una incidencia falla, el inventario **no** se revierte: esa incidencia queda `pending` y se muestra un aviso (mismo principio que "un correo fallido nunca revierte el paso").
5. **Idempotencia**: si el guardado se reintenta (red inestable), el `uuid` evita incidencias y tickets duplicados.

## Conversión incidencia → ticket

Servicio nuevo `App\Services\Inventarios\InventoryIncidentService` (o el método `PqrsService::createFromInventoryIncident()`, que lo usa). Es el único punto de conversión, desde el guardado o desde la bandeja de pendientes.

1. Bloquea la incidencia (`lockForUpdate`) y verifica que siga `pending` y sin ticket.
2. **Resolución del inmueble** (`InventoryPropertyResolver`):
   - `apartment_id` del inventario si ya existe; si no, busca un `Apartment` por `condominio_id` (cuando `inventarios.condominio` es numérico), `bloque = torre` y `numero_apartamento` (comparación normalizada: sin espacios, mayúsculas).
   - `tenant_id` por `numero_identificacion_arrendatario` contra `tenants.document_number`.
   - Si lo resuelve, guarda `apartment_id`/`tenant_id` en el inventario.
3. Crea el ticket con:
   - `channel = inventory`, `reporter_type = agency`, `created_by = usuario`.
   - `category`, `issue_type`, `priority` y `cost_bearer` de la incidencia.
   - `description` = la descripción de la incidencia + "Detectado en inventario de {entrega|recepción} #{id} del {fecha} — {sección} › {ítem} (estado: {Malo})".
   - Con apartamento y arrendatario resueltos: `apartment_id`, `owner_id`, `condominio_id`, `tenant_id`; el ticket nace **`validated`**, como en `createFromStaff`.
   - Sin resolver: `condominio_id` (si es numérico), `reported_block`, `reported_unit` y datos del reportante desde el inventario; el ticket nace **`created`** y el operador lo valida y vincula, como un ticket público sin vincular.
4. Copia las fotos de la incidencia como `TicketAttachment` con `stage = report` (fotos del daño, las que ve el técnico).
5. Registra la creación en `pqrst_logs`: "Radicado desde el inventario de {tipo} #{id} ({sección} › {ítem}) por {usuario}."
6. Marca la incidencia `converted` con `pqrs_ticket_id`, `decided_by` y `decided_at`.
7. Envía el correo de radicado solo si el ticket quedó con un arrendatario registrado en el inmueble, después del commit; un correo fallido no revierte nada. Como reporta la inmobiliaria, el ticket nace en gestión interna (también en una recepción).
8. **Bandeja de pendientes**: página "Incidencias del inventario" (`inventarios.incidents`), con acceso desde el listado (botón con el número de pendientes). Ahí se completan, convierten o descartan las pendientes y se ve el historial de las decididas.

## Origen en los demás puntos de radicación

| Punto de entrada | `channel` | `reporter_type` |
|---|---|---|
| Formulario público (`Livewire\Pqrs\CreateForm`) | `public_form` | `tenant` si la cédula corresponde a un arrendatario registrado; si no, una pregunta **opcional** "¿Usted es…? Arrendatario / Propietario". El formulario público es solo para arrendatarios y propietarios; terceros e inmobiliaria radican desde la intranet (decisión 2026-12-04). Se mantiene la mínima fricción: un arrendatario registrado sigue sin digitar nada más. |
| Radicación desde la intranet (`createFromStaff`) | Selector: `intranet` (default), `phone`, `whatsapp`, `email` | Selector obligatorio: Arrendatario / Propietario / Inmobiliaria / Tercero (+ relación si es tercero). |
| Incidencia de inventario | `inventory` | `agency` |

`createFromStaff` hoy exige un arrendatario. Si reporta el propietario o un tercero, o el inmueble está desocupado, debe aceptar el ticket solo con el apartamento (y su propietario); en ese caso el ticket nace en gestión interna (ver la sección siguiente).

## Gestión interna: la inmobiliaria actúa en nombre de la parte ausente

**Problema.** El flujo PQRS supone que cada parte hace su paso: el arrendatario elige las fechas (`choose_visit`, `choose_work`) y quien paga aprueba la cotización (`approve_quote`, `reject_quote`). Eso falla justo en los casos que trae esta spec:
- **Recepción**: el arrendatario se está yendo o ya entregó; no va a elegir fechas para un inmueble que no ocupa, aunque le toque pagar.
- **Entrega o inmueble desocupado**: todavía no hay arrendatario vinculado, o no tiene correo ni teléfono.
- **Reporte del propietario o de un tercero**: quien reporta no es una parte con enlace en el ticket.
- **Acuerdos por fuera del sistema**: la parte aprueba por teléfono o en la oficina.

No existe un tercer actor en el sistema que cubra estos casos; la inmobiliaria toma ese papel.

**Regla.** Un operador con `tickets.manage` puede ejecutar el paso del arrendatario o del propietario **en nombre de** esa parte. El paso sigue pasando por `PqrsWorkflow` (mismas transiciones, mismos estados de origen); solo cambia quién lo ejecuta, y queda registrado.

**Modelo**
- `pqrs_tickets.managed_internally` (boolean, default `false`): el ticket se coordina desde la inmobiliaria. Afecta los avisos (abajo) y la vista; no bloquea que la parte use su enlace si lo tiene.
- `pqrst_logs.on_behalf_of` (string nulo: `tenant` | `owner`) y `pqrst_logs.on_behalf_reason` (string nulo). Migración nueva y aditiva.
- `PqrsWorkflow::apply()` recibe un parámetro opcional `onBehalfOf`. Solo lo acepta en pasos cuyo actor es `tenant` u `owner`, exige el motivo y registra: actor `operator`, `on_behalf_of` y el texto "El operador {nombre} eligió la fecha de la visita en nombre del arrendatario. Motivo: {motivo}".

**Cuándo se activa**
| Situación | `managed_internally` al crear |
|---|---|
| Incidencia de un inventario de **recepción** | `true` |
| Ticket sin nadie a quien contactar (sin correo ni teléfono del arrendatario o de quien radicó), p. ej. radicado desde la intranet con "Sin arrendatario" | `true` |
| Arrendatario aún no vinculado pero con su WhatsApp (formulario público) | `false`: la parte está presente; el operador lo vincula al validar |
| Reporta el propietario, la inmobiliaria o un tercero | `true` |
| Resto (arrendatario identificado, entrega) | `false` |

El operador puede activarlo o desactivarlo en cualquier momento antes del cierre; el cambio queda en la bitácora.

**Motivos predefinidos** (más texto libre): "Inmueble desocupado", "Arrendatario ya entregó el inmueble", "Acuerdo telefónico", "Acuerdo presencial en oficina", "Parte sin datos de contacto". Para **aprobar o rechazar una cotización** en nombre de alguien, el soporte (pantallazo de WhatsApp, correo, documento firmado) es **obligatorio**, porque es el único paso con dinero de por medio; en los demás pasos (fechas) basta el motivo. Se guarda como `TicketAttachment` con un `stage` nuevo, `authorization`.

**Avisos y enlaces**
- Con `managed_internally = true`, las pantallas del operador muestran las acciones "en nombre de" en lugar de "Esperando al arrendatario".
- La parte sigue recibiendo los correos **informativos** (fechas fijadas, cotización aprobada, trabajo terminado) si tiene contacto, pero no se le pide acción. Si el operador ya actuó, el enlace público de la parte muestra el paso como resuelto, con "Gestionado por la inmobiliaria".
- Si la parte usa su enlace antes que el operador, su acción vale y el operador ya no puede ejecutar ese paso (el workflow lo impide por el estado).

**Trazabilidad**: la línea de tiempo marca con un distintivo los pasos ejecutados en nombre de otro, con quién, por qué y el soporte.

## Responsable del costo y aprobación de la cotización

- `cost_bearer` se precarga (`move_in` → `owner`, `move_out` → `tenant`; radicación manual → `owner`), y el operador con `tickets.manage` puede cambiarlo mientras el ticket no tenga una cotización aprobada. Cada cambio se registra en `pqrst_logs` con el valor anterior y el nuevo.
- **La cotización la aprueba quien paga**: al cargarla, el enlace con token de `TicketQuote` se envía al propietario o al arrendatario según `cost_bearer`.
- `PqrsWorkflow`: `approve_quote` y `reject_quote` dejan de tener el actor fijo `owner`. El actor y el texto de la bitácora se resuelven con `cost_bearer` ("El arrendatario aprobó la cotización."). Sigue siendo el único lugar donde cambia el estado.
- Las vistas del ticket, el correo de cotización y el PDF de cierre muestran "Costo a cargo de: Propietario | Arrendatario".

## Trazabilidad (qué se ve y dónde)

**En el detalle del inventario**, panel "Incidencias":
- Una fila por incidencia: ítem, foto, origen (sugerida/manual), responsable del costo y estado. Si tiene ticket: radicado `PQRS-2026-123` enlazado, estado actual del ticket y fechas clave.
- Bandeja de pendientes con "Crear PQRS" / "Descartar".
- Las descartadas, con motivo, quién y cuándo.

**En el detalle del ticket**, tarjeta "Origen":
- Quién reportó, canal y responsable del costo.
- Si viene de un inventario: enlace al inventario, tipo (entrega/recepción), fecha, inspector, sección › ítem, estado del ítem y fotos originales.

**Línea de tiempo unificada** (en el ticket y desplegable desde la incidencia), armada con datos que ya existen, sin duplicarlos:

| Hito | Fuente |
|---|---|
| Incidencia detectada | `inventory_incidents.created_at` + `created_by` |
| Ticket generado | `decided_at` / log de creación |
| Seguimiento (validación, asignación, visitas, diagnóstico, cotización, aprobación, trabajo) | `pqrst_logs` |
| Trabajo finalizado | `completed_at` / transición `finish_work` |
| Cierre | `closed_at` / `TicketClosure` |
| Resuelto | Ticket `closed`; si es `cancelled`, la incidencia muestra "Ticket cancelado: {motivo}" y vuelve a aparecer como no resuelta en el historial del inmueble. |

**Historial del inmueble** (vista del `Apartment`): inventarios (entrega/recepción) y tickets en orden cronológico, con sus incidencias. Solo incluye los inventarios con `apartment_id` resuelto; los demás aparecen cuando se vinculan (ver la sección siguiente).

**Siguiente inventario del mismo inmueble**: al abrir un inventario nuevo para un apartamento con incidencias de inventarios anteriores, aviso "Este inmueble tiene N tickets abiertos y M resueltos desde el último inventario". En el ítem correspondiente se ve "Reparado según PQRS-2026-123 (cerrado el 10/12/2026)".

**Documento / PDF** (`inventarios/documento/cuerpo`): sección final "Incidencias reportadas" con ítem, descripción, responsable del costo y radicado. Como los tickets nacen al guardar, el radicado ya existe cuando se firma el documento.

**Registro del sistema**: `InventoryIncident` usa `RegistraActividad`; la conversión y el descarte se registran como actividad.

## Vinculación de inventarios con inmuebles

### Lo que se encontró al investigar

1. **En producción no hay con qué vincular al desplegar.** `apartments`, `tenants` y todo PQRS son nuevos en v2: el día del despliegue esas tablas estarán vacías.
2. **Los apartamentos se crean a mano y poco a poco.** Solo se crean desde `Livewire\Pqrs\OwnerTable` (propietario → condominio, bloque, número). `OwnersImport` y `TenantImport` crean propietarios y arrendatarios, pero no apartamentos ni la relación `apartment_tenant`.
3. **`apartments.bloque` es obligatorio y genérico**: no distingue torre, manzana, interior ni etapa, y no sirve para una casa sin agrupación. Ver "Dirección de la unidad".

### Muestra de producción (recibida el 2026-12-04)

Consulta de solo lectura sobre `inventarios` en producción, agrupada por los campos de dirección:

| tipo | condominio | torre | numero_apartamento | inmueble | numero_inmueble |
|---|---|---|---|---|---|
| Apartamento | 4 | 9 | 301 | APARTAMENTO | 365 |
| Apartamento | 4 | 5 | 404 | APARTAMENTO | 367 |
| Apartamento | 4 | 3 | 401 | Burano | 372 |
| Apartamento | 2 | 3 | 2B | ARRENDAMIENTO | 362 |
| Apartamento | 8 | 7 | 106 | `Palladio ` | 368 |
| Apartamento | 7 | 7 | 502 | `ARRENDAMIENTO ` | 734 |
| Apartamento | 6 | 4 | 302A | Arrendamiento | 371 |
| Apartamento | 4 | 14 | 304 | Burano | 373 |

Conclusiones:

1. **Son 8 inventarios en total**, todos de apartamentos. No hace falta un comando de vinculación masiva: con 8 casos, la vinculación manual más las sugerencias al crear el apartamento cubren todo. **El comando `inventarios:vincular-inmuebles` sale del alcance.**
2. **`condominio` siempre es un id numérico.** No hace falta buscar condominios por nombre.
3. **`torre` siempre es solo el número** ("3", "14"), sin prefijos como "Torre" o "T". La normalización se reduce a quitar espacios y pasar a mayúsculas.
4. **El número de apartamento puede llevar letra** ("2B", "302A"). Se compara como texto, sin quitar letras ni ceros.
5. **`inmueble` no es confiable**: trae el tipo de inmueble ("APARTAMENTO"), el tipo de contrato ("ARRENDAMIENTO") o el nombre de la etapa ("Burano", "Palladio"), con mayúsculas y espacios inconsistentes. La etapa **ya está en el condominio**: el condominio 4 es "SERENA DEL MAR - BURANO", así que cada etapa se registra como un condominio aparte y no hace falta agregarla a la dirección de la unidad. **`inmueble` no se usa para vincular**; se conserva como texto en el documento.
6. **`numero_inmueble` es una referencia interna del cliente, no un identificador del sistema** (confirmado el 2026-12-04). No se usa como llave para vincular, porque nada garantiza que sea único ni estable. Se sigue mostrando en el documento y, como ayuda, en el buscador de la vinculación manual.

### Dirección de la unidad (agrupación + unidad)

Para soportar torres, bloques, manzanas, interiores y casas sin agrupación, `apartments` (migración nueva y aditiva) pasa a guardar la dirección en cuatro partes:

| Columna | Tipo | Ejemplos | Notas |
|---|---|---|---|
| `grouping_type` | string nulo | `tower`, `block`, `manzana`, `interior` | Etiquetas: Torre, Bloque, Manzana, Interior. Las etapas no van aquí: son condominios aparte. Nulo = sin agrupación. |
| `bloque` (existente) | string, **pasa a nulo** | "3", "5", "A" | Valor de la agrupación. No se renombra (está en datos y vistas). |
| `unit_type` | string, default `apartment` | `apartment`, `house`, `commercial`, `office`, `warehouse`, `lot` | Apartamento, Casa, Local, Oficina, Bodega, Lote. |
| `numero_apartamento` (existente) | string | "306", "2B", "12" | Número de la unidad, con letras si las tiene. |

- **Backfill**: los registros existentes quedan con `grouping_type = block` y `unit_type = apartment`, que es lo que representan hoy.
- **Unicidad**: un apartamento se identifica por `condominio_id + grouping_type + bloque + unit_type + numero_apartamento`, así "Manzana 5 – Casa 12" y "Torre 5 – Apto 12" nunca se confunden.
- **Inventario**: el paso 2 del formulario pide los mismos cuatro datos. Columnas nuevas en `inventarios`: `grouping_type` y `unit_type`. Los existentes `torre` y `numero_apartamento` guardan los valores, sin renombrarse. Los 8 inventarios de producción quedan con `grouping_type = tower` (eso dice el formulario) y `unit_type = apartment`.
- Al comparar un inventario con un apartamento, `tower` y `block` se consideran equivalentes, porque hasta ahora `apartments` solo conocía "bloque".
- **`inmueble`**: queda como texto libre opcional, sin cambios. Las etapas ("Burano", "Palladio") se modelan como condominios separados, como ya se hace hoy.

### Diseño: vinculación continua

`App\Services\Inventarios\InventoryPropertyResolver` es el único lugar con las reglas de coincidencia. Lo usan tres puntos:

1. **Al guardar un inventario** (nuevo o editado).
2. **Al crear o editar un `Apartment`** (en `OwnerTable`): busca inventarios sin vincular que coincidan y se los muestra al operador ("Encontramos 1 inventario de esta unidad: ¿vincularlo?"). No vincula solo.
3. **Manualmente, desde el listado de inventarios** (botón 🔗, permiso `owners.manage`): "Vincular a un inmueble", con un buscador condominio → agrupación → unidad y la coincidencia exacta sugerida arriba. Una persona puede corregir o quitar un vínculo; el cambio queda en el registro del sistema con el vínculo anterior. Así se vinculan los 8 inventarios de producción a medida que se registren sus apartamentos.

Reglas:
- Coincidencia **exacta** de `condominio_id` + agrupación + unidad, después de quitar espacios y pasar a mayúsculas. Nada de coincidencias aproximadas: un vínculo equivocado mezclaría el historial de dos inmuebles.
- Si hay documento del arrendatario y ese arrendatario pertenece a **otro** apartamento, no se vincula solo: se muestra como conflicto para revisar a mano.
- Ningún proceso automático sobrescribe un vínculo existente.
- `inventarios.apartment_link_method` (string nulo: `auto_on_save`, `confirmed_on_apartment`, `manual`) dice cómo se hizo cada vínculo, y cada vínculo queda en el registro del sistema.

## Reglas de negocio

1. Una incidencia genera como máximo un ticket (`pqrs_ticket_id` único).
2. Una incidencia convertida es inmutable desde el inventario; editar o reabrir el inventario no la toca.
3. No se puede eliminar un inventario con incidencias convertidas (`InventarioPolicy::delete`), porque se rompería la trazabilidad. Si se elimina uno sin tickets, sus incidencias se van con él (soft delete).
4. Descartar exige motivo.
5. Convertir exige descripción, categoría y tipo de daño.
6. El fallo en la conversión de una incidencia nunca revierte el guardado del inventario.
7. Los inventarios v1 (sin `inventory_type` explícito, sin incidencias ni `apartment_id`) se ven y se exportan igual que hoy.
8. Un paso "en nombre de" exige motivo, solo aplica a pasos cuyo actor es el arrendatario o el propietario, y nunca salta estados: lo valida `PqrsWorkflow` igual que si lo hiciera la parte.
9. Ningún proceso automático sobrescribe un vínculo inventario → inmueble existente.

## Permisos (`CatalogoPermisos`)

| Permiso | Etiqueta | Roles por defecto |
|---|---|---|
| `inventories.incidents` | "Reportar incidencias y crear PQRS desde el inventario" | ADMIN, AGENT |
| (existente) `tickets.manage` | Además: cambiar el responsable del costo, vincular el ticket a un inmueble, activar la gestión interna y ejecutar pasos en nombre del arrendatario o del propietario | sin cambio |
| (existente) `owners.manage` | Además: confirmar los inventarios sugeridos al crear un apartamento y vincular un inventario a un inmueble a mano | sin cambio |

Quien diligencia sin `inventories.incidents` puede marcar `Malo` y ver las sugerencias, pero no convierte ni descarta: quedan `pending` para alguien con el permiso. El componente verifica el permiso en el servidor, no solo en la vista. Después: correr `RoleSeeder` (aditivo).

## Tests de feature (mínimos)

**Inventario**
- Un ítem `Malo` genera una incidencia sugerida en el estado; volver a `Bueno` sin editarla la retira.
- La incidencia manual se reporta en un ítem `Bueno`.
- Las incidencias sobreviven al borrador del servidor y a `restaurarDesdeDispositivo()`.
- `inventory_type` es obligatorio en los nuevos; los v1 se muestran como `move_in`.
- Reintentar el guardado con el mismo `uuid` no duplica incidencias ni tickets.

**Conversión**
- Con apartamento y arrendatario resueltos, el ticket nace `validated` con `channel=inventory`, `reporter_type=agency`, las FK correctas y las fotos como `stage=report`.
- Sin resolver, el ticket nace `created` con bloque, unidad y condominio del inventario.
- `move_in` → `cost_bearer=owner`; `move_out` → `tenant`; el override del inspector se respeta.
- Si la conversión falla, el inventario se guarda igual y la incidencia queda `pending`.
- Descartar sin motivo falla; con motivo queda `dismissed` con `decided_by`.
- Sin `inventories.incidents` no se puede convertir ni descartar (403).
- No se puede eliminar un inventario con incidencias convertidas.

**Origen**
- El formulario público con un arrendatario registrado no muestra la pregunta "¿Usted es…?" y guarda `reporter_type=tenant`, `channel=public_form`.
- La radicación interna exige `reporter_type` y guarda el canal elegido.
- El backfill de `source` es idempotente y no toca tickets que ya tienen `channel`.

**Costo y aprobación**
- Con `cost_bearer=tenant`, el enlace de la cotización va al arrendatario y la bitácora dice "El arrendatario aprobó…".
- No se puede cambiar `cost_bearer` después de aprobada la cotización; el cambio queda en el log.

**Gestión interna**
- Una incidencia de recepción crea el ticket con `managed_internally = true`.
- El operador elige la fecha de la visita en nombre del arrendatario: el ticket pasa a `visit_scheduled_confirmed` y el log guarda `on_behalf_of = tenant` y el motivo.
- Un paso en nombre de otro sin motivo falla; en un paso cuyo actor es el contratista o el operador, se rechaza.
- Sin `tickets.manage` no se puede actuar en nombre de nadie (403).
- Si el arrendatario ya eligió la fecha por su enlace, el operador no puede volver a ejecutar ese paso.
- El enlace público de la parte muestra el paso como "Gestionado por la inmobiliaria".

**Vinculación**
- El resolver vincula con coincidencia exacta de condominio + agrupación + unidad, ignorando espacios y mayúsculas ("302a " = "302A"), y conserva las letras del número ("2B" ≠ "2").
- "Manzana 5 – Casa 12" no coincide con "Torre 5 – Apto 12"; `tower` y `block` sí se consideran equivalentes.
- Dirección y arrendatario en apartamentos distintos → conflicto, no vincula.
- Un inventario ya vinculado nunca se re-vincula solo.
- El backfill deja los apartamentos existentes como `block` + `apartment` y los inventarios como `tower` + `apartment`.
- Aprobar una cotización en nombre de otro sin soporte falla.
- Crear un apartamento sugiere los inventarios que coinciden, pero no los vincula hasta que el operador confirma.

**Trazabilidad**
- El detalle del ticket muestra el inventario de origen; el del inventario, el radicado y el estado del ticket (sin N+1: eager loading de `incidents.ticket`).
- El PDF incluye la sección de incidencias con el radicado.
- Un ticket cancelado deja la incidencia como no resuelta en el historial.

## Plan de implementación sugerido (orden de commits)

1. `feat(pqrs): reporter type, channel and cost bearer on tickets` — migración + backfill + constantes + formularios de radicación + tests.
2. `feat(pqrs): quote approval by the cost bearer` — `PqrsWorkflow`, `TicketQuote`, correos + tests.
3. `feat(pqrs): internal management on behalf of absent parties` — `managed_internally`, `on_behalf_of` en el log, acciones del operador, soporte de autorización + tests.
4. `feat(inventories): inventory type and property resolution` — `inventory_type`, `apartment_id`, `tenant_id`, `InventoryPropertyResolver` (calibrado con la muestra de producción) + tests.
5. `feat(inventories): continuous linking of inventories to apartments` — dirección generalizada (agrupación + unidad) en `apartments` e `inventarios`, sugerencias al crear un apartamento, vinculación manual + tests.
6. `feat(inventories): incidents in the field form` — tabla, modelo, estado del formulario, UI de sugerida/manual, paso de resumen + tests.
7. `feat(inventories): convert incidents into PQRS tickets` — servicio de conversión, bandeja de pendientes, permiso + tests.
8. `feat(inventories): incident traceability` — paneles, línea de tiempo, historial del inmueble, sección del PDF, aviso en el siguiente inventario + tests.

**Despliegue**: `php artisan migrate` (incluye backfills) y `php artisan db:seed --class=RoleSeeder` para el permiso nuevo. Después del despliegue, los 8 inventarios de producción se vinculan a medida que se registren sus apartamentos.

## Preguntas abiertas

Resueltas en la segunda ronda (2026-12-04): recepción → paga el arrendatario; el ticket nace al guardar; los tickets `staff` existentes quedan "No registrado"; solo `Malo` sugiere; la parte ausente la gestiona la inmobiliaria (incluye radicar sin arrendatario); la vinculación de inventarios es continua.

Resueltas en la tercera ronda (2026-12-04): la dirección se generaliza en agrupación + unidad (cubre casas y manzanas); la muestra de producción llegó (8 inventarios, sin comando masivo); el soporte es obligatorio para aprobar o rechazar cotizaciones en nombre de otro.

Resueltas en la cuarta ronda (2026-12-04): `numero_inmueble` es una referencia interna del cliente y no se usa para vincular; las etapas (Burano, Palladio) ya son condominios separados, así que no entran en la dirección de la unidad.

Cerrada (2026-12-04): los tipos de agrupación (Torre, Bloque, Manzana, Interior, ninguna) y de unidad (Apartamento, Casa, Local, Oficina, Bodega, Lote) están completos. **No quedan preguntas abiertas.**
