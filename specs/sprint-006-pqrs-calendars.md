# Specification: Sprint 6 - PQRS Calendar Integration (Google, Outlook, iPhone)

## Sprint Information
- **Sprint Number**: 6
- **Title**: PQRS Calendar Integration and Notification System
- **Duration**: 2 weeks (10 working days)
- **Start Date**: 2026-12-03
- **End Date**: 2026-12-16
- **Objective**: Integration of external calendar systems (Google Calendar, Outlook, Apple Calendar) with the PQRS visit scheduling system, including .ics file generation, email notifications, and WhatsApp integration
- **Success Metric**: 100% of scheduled visits can generate calendar links, emails and WhatsApp messages with calendar invites are sent, zero data loss in schedule creation

## Background/Context
El módulo PQRS ya tiene una funcionalidad de agenda de visitas implementada mediante el modelo `TicketSchedule` que almacena fechas de diagnóstico y trabajo. Sin embargo, los usuarios de campo y la oficina necesitan visualizar estas citas en sus calendarios personales (Google Calendar, Outlook, Apple Calendar) y recibir notificaciones automáticas.

Después de los sprints 1-5, tenemos:
- Performance optimizada del dashboard
- UI/UX mejorada en Livewire forms
- Lógica de negocio con policies y validations
- Refactoring y código limpio
- Tests del módulo de inventarios con plantillas

Este sprint se enfoca en:
1. **Generación de archivos .ics** compatibles con los principales calendarios
2. **Notificaciones por correo electrónico** con detalles de la visita
3. **Integración con WhatsApp** incluyendo enlaces de calendario
4. **Vistas actualizadas** para mostrar opciones de calendario
5. **Mantenimiento de compatibilidad** con la lógica existente de agenda

## Key Areas of Validation

### 1. .ics File Generation (NUEVO)
- **Objective**: Generar archivos iCalendar (.ics) compatibles con Google Calendar, Outlook y Apple Calendar
- **Critical Path**: Fecha de visita → datos del ticket → archivo .ics → enlaces de agregar calendario
- **Required Data**: 
  - `scheduled_at` (date and time)
  - `ticket_id` (relación con PqrsTicket)
  - `type` (diagnostic o work)
  - Ticket details (property, tenant, reason)
- **Generated .ics must include**:
  - SUMMARY: Type of visit (Diagnóstico / Trabajo)
  - DESCRIPTION: Details of the PQRS ticket
  - DTSTART: Scheduled date/time
  - DTEND: Typically 1 hour after start
  - LOCATION: Property address
  - URL: Link to view ticket details
  - Unique UID for calendar integration

### 2. Email Notifications (Actualizado)
- **Objective**: Enviar correos con enlaces de calendario cuando se confirma una visita
- **Recipients**: 
  - Tenant/Arrendatario (primary)
  - Property Owner (secondary)
  - Admin/Cartagena Norte Inmobiliaria (tertiary)
- **Email Content**:
  - Subject: "Visita técnica programada - #TicketNumber"
  - Body with visit details
  - Button/link to add to Google Calendar
  - Button/link to add to Outlook Calendar
  - Button/link to add to Apple Calendar (iCal)
  - Full visit details (date, time, purpose, property)

### 3. WhatsApp Integration (Actualizado)
- **Objective**: Enviar mensajes de WhatsApp con enlaces de calendario
- **Action Types**:
  - `visitScheduled`: When visit is scheduled
  - `workScheduled`: When work is scheduled
  - `scheduleConfirmed`: When schedule is confirmed
- **WhatsApp Message Content**:
  - Predefined text with visit details
  - "Add to Calendar" button with links
  - Quick view of date/time

### 4. Updated Views (NUEVO)
- **Objective**: Mostrar opciones de calendario en las vistas correspondientes
- **Views to Update**:
  - `admin.pqrs.tenant.view-schedule` - Show schedule options with calendar links
  - `admin.contractors.register-schedule` - Contractor schedule registration with calendar
  - `pqrs.show-schedule` - Tenant view for selecting schedule
  - Any livewire components that show schedule options

### 5. Schedule Confirmation Flow (Actualizado)
- **Objective**: Integrar la generación de calendarios en el flujo de confirmación
- **Flow**:
  1. Admin schedules visit (creates TicketSchedule options)
  2. Tenant selects preferred date
  3. System generates .ics files for all 3 calendar types
  4. Email sent to tenant with calendar links
  5. WhatsApp message sent with calendar links
  6. Tenant confirms schedule
  7. Contractor confirms
  8. System updates status and logs

## Technical Tasks

### Task 6.1: Create Calendar Generation Service
**Archivo**: `app/Services/CalendarService.php` (new file)

**Tareas**:
- Crear clase `CalendarService` con métodos estáticos para generar archivos .ics
- Método `generateGoogleCalendarLink($schedule)` - Retorna URL para agregar a Google Calendar
- Método `generateOutlookCalendarLink($schedule)` - Retorna URL para agregar a Outlook Calendar
- Método `generateAppleCalendarLink($schedule)` - Retorna datos .ics para Apple Calendar
- Método `generateFullIcsContent($schedule)` - Retorna contenido completo .ics
- Validar formatos de fecha/hora para compatibilidad multiplataforma

### Task 6.2: Update PqrsService scheduleVisit Method
**Archivo**: `app/Services/PqrsService.php`

**Tareas**:
- Modificar `scheduleVisit` para aceptar y procesar opciones de calendario
- Después de crear los TicketSchedule, generar los enlaces de calendario
- Almacenar los links generados en los schedules o en tabla separada
- Retornar los links generados para usarlos en notificaciones

### Task 6.3: Update PqrsController Methods
**Archivo**: `app/Http/Controllers/Admin/PqrsController.php`

**Tareas**:
- Actualizar `scheduleVisit` para pasar datos de calendario a la vista
- Actualizar `showSchedule` para pasar enlaces de calendario a la vista
- Actualizar `confirmSchedule` para disparar emails y WhatsApp con calendar links
- Mantener lógica existente de confirmación de schedules

### Task 6.4: Update Tenant Schedule View
**Archivo**: `resources/views/admin/pqrs/tenant/view-schedule.blade.php`

**Tareas**:
- Agregar sección "Add to Calendar" con 3 botones
- Cada botón debe generar el enlace correcto para su calendario
- Mostrar preview de la fecha y hora
- Incluir detalles del ticket en el preview

### Task 6.5: Update Contractor Schedule View
**Archivo**: `resources/views/admin/contractors/register-schedule.blade.php`

**Tareas**:
- Agregar sección de calendario similar a la vista de arrendatario
- Enlaces optimizados para uso de contratista en campo
- Información adicional relevante para trabajo de mantenimiento

### Task 6.6: Add Email Mails for Calendar Notifications
**Archivos**: `app/Mails/*` (new or update existing)

**Tareas**:
- Crear o actualizar mail class para notificaciones de visita programada
- Incluir todos los enlaces de calendario generados
- Formato profesional con marca de Cartagena Norte Inmobiliaria
- Textos en español para usuario de campo

### Task 6.7: Update WhatsApp Links Generation
**Archivo**: `app/Models/PqrsTicket.php`

**Tareas**:
- Actualizar `getWhatsAppLink` method para incluir opción `calendar`
- Agregar mensajes dinámicos con enlaces de "Add to Calendar"
- Mantener compatibilidad con todos los actionTypes existentes

### Task 6.8: Update Database Migrations if Needed
**Archivo**: `database/migrations/*`

**Tareas**:
- Verificar si se necesitan campos adicionales en `ticket_schedules` table
- Posiblemente agregar `google_calendar_link`, `outlook_calendar_link`, `apple_calendar_link`
- O almacenar los links en tabla separada o JSON column

## Definition of Done (Hecho)

### Criterios de Aceptación Globales
- [ ] 100% de visitas programadas generan archivos .ics válidos para los 3 calendarios
- [ ] Emails se envían correctamente con enlaces de calendario cuando confirma la visita
- [ ] WhatsApp messages incluyen enlaces de "Add to Calendar" funcionales
- [ ] Las vistas muestran botones claros para agregar a cada tipo de calendario
- [ ] No se rompe la lógica existente de agenda de visitas (schedules, confirmations, status updates)
- [ ] Los links generados funcionan al hacer clic (redirigen a la página de adding event al calendario correspondiente)
- [ ] Cobertura de código mínima del 80% en los nuevos archivos creados

### Code Quality Checks
- [ ] Los archivos .ics siguen el estándar RFC 5545
- [ ] Los enlaces de calendario usan parámetros UTF-8 correctamente
- [ ] Los nombres de archivo y variables siguen conventions de Laravel
- [ ] Los tests no rompen funcionalidad existente
- [ ] Los emails tienen formato responsivo para mobile (usuarios de campo)
- [ ] Los mensajes de WhatsApp tienen límite de caracteres adecuado

### Risks & Mitigations

| Riesgo | Probabilidad | Impacto | Mitigation |
|--------|-------------|---------|------------|
| Formato .ics incompatible con algún calendario | Media | Alta | Probar con calendarios reales (Google, Outlook, Apple); usar formato estándar RFC 5545 |
| Enlaces muy largos para WhatsApp | Media | Media | Usar URL shorteners o parámetros mínimos necesarios; links pueden redirectar a página que genera el evento |
| Usuarios no saben usar los enlaces | Baja | Media | Incluir instrucciones breves en emails/WhatsApp: "Haz clic para agregar al calendario" |
| Conflicto de husos horarios | Alta | Alta | Usar UTC en .ics y convertir a zona local del usuario al mostrar; almacenar timezone del usuario si está disponible |
| Email clients no renderizan los botones | Media | Media | Diseñar botones como enlaces de texto claros, no depender solo de botones HTML complejos |

### Files to Create/Modify

1. `app/Services/CalendarService.php` - New service for .ics generation
2. `app/Services/PqrsService.php` - Update scheduleVisit with calendar integration
3. `app/Http/Controllers/Admin/PqrsController.php` - Update controller methods
4. `resources/views/admin/pqrs/tenant/view-schedule.blade.php` - Update tenant schedule view
5. `resources/views/admin/contractors/register-schedule.blade.php` - Update contractor schedule view
6. `app/Mails/*` - Email notifications for calendar invites
7. `app/Models/PqrsTicket.php` - Update WhatsApp links with calendar option
8. `database/migrations/*` - Possible additions if needed
9. `specs/sprint-006-pqrs-calendars.md` - This specification

### Acceptance Test Plan

#### Fase 1: Setup y Service Creation (Día 1-2)
- [ ] Crear CalendarService.php con métodos de generación .ics
- [ ] Probar generación de archivos .ics en consola
- [ ] Verificar formato RFC 5545

#### Fase 2: PqrsService Integration (Día 3-4)
- [ ] Actualizar scheduleVisit para generar links después de crear schedules
- [ ] Probar que schedules se crean correctamente con links
- [ ] Verificar que links no rompen flujo existente

#### Fase 3: Controller Updates (Día 5-6)
- [ ] Actualizar methods: scheduleVisit, showSchedule, confirmSchedule
- [ ] Probar que las views reciben datos correctos
- [ ] Verificar redirections funcionan

#### Fase 4: Views Updates (Día 7-8)
- [ ] Actualizar view-schedule.blade.php con botones de calendario
- [ ] Actualizar register-schedule.blade.php con botones de calendario
- [ ] Probar que los botones generen enlaces correctos

#### Fase 5: Email y WhatsApp (Día 9)
- [ ] Crear/actualizar mail class para notificaciones
- [ ] Actualizar PqrsTicket::getWhatsAppLink con opción calendar
- [ ] Probar envío de emails y mensajes

#### Fase 6: Testing Final (Día 10)
- [ ] Ejecutar tests completos del flujo de agenda
- [ ] Verificar calendarios Google, Outlook, Apple se agregan correctamente
- [ ] Generar reporte final y actualizar MEMORY.md

---
*Specification created: 2026-12-02*
*Sprint assigned: Sprint 6*
*Owner: Development Team*
*Related: MEMORY.md section "Sprints Realizados" - Próximo sprint por ejecutar*
**Nota Importante**: Esta funcionalidad es crítica para operadores de campo que requieren tener citas en sus calendarios personales. El formato .ics debe ser compatible con los 3 principales proveedores de calendario sin requerir instalación de apps adicionales.