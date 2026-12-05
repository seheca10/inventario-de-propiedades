<?php

namespace App\Services;

use App\Models\PqrsTicket;
use App\Models\TicketSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Stringable;

class CalendarService
{
    /** 
     * Generate Google Calendar event link for a schedule
     * 
     * @param TicketSchedule $schedule
     * @return string URL to add event to Google Calendar
     */
    public static function generateGoogleCalendarLink(TicketSchedule $schedule): string
    {
        $ticket = $schedule->ticket;
        
        // Formatear fecha en formato ISO para Google Calendar
        $start = $schedule->scheduled_at->format('Ymd\TH:i:s');
        $end = Carbon::parse($schedule->scheduled_at)->addHour()->format('Ymd\TH:i:s');
        
        // Título del evento
        $summary = 'Visita PQRS: ' . ($ticket->ticket_number ?? 'SIN NUMERO');
        
        // Descripción con detalles
        $description = "Ticket PQRS: " . ($ticket->ticket_number ?? 'N/A') . "\n";
        $description .= "Tipo: " . ($schedule->type === 'diagnostic' ? 'Diagnóstico' : 'Trabajo') . "\n";
        $description .= "Inmueble: " . ($ticket->apartment?->unitNumber ?? 'N/A') . "\n";
        $description .= "Motivo: " . ($ticket->issue_type ?? $ticket->category ?? 'Requerimiento técnico') . "\n";
        $description .= "Generado el: " . now()->format('Y-m-d H:i:s');
        
        // URL del evento (redirige a la vista del ticket)
        $url = route('pqrs.show-admin', ['pqrs' => $ticket->id]);
        
        // Construir parámetros de Google Calendar
        $params = [
            'ctz' => 'America/Bogota', // Zona horaria Colombia
            'text' => urlencode($summary),
            'dates' => $start . '/' . $end,
            'details' => urlencode($description),
            'location' => urlencode($ticket->apartment?->address ?? 'Inmueble Cartagena Norte'),
            'sf' => 'true', // Show more details
        ];
        
        return 'https://www.google.com/calendar/render?'.http_build_query($params);
    }
    
    /** 
     * Generate Outlook Calendar event link
     * 
     * @param TicketSchedule $schedule
     * @return string URL to add event to Outlook Calendar
     */
    public static function generateOutlookCalendarLink(TicketSchedule $schedule): string
    {
        $ticket = $schedule->ticket;
        
        // Formatear fecha
        $start = $schedule->scheduled_at->format('Y-m-d\TH:i:s\Z');
        $end = Carbon::parse($schedule->scheduled_at)->addHour()->format('Y-m-d\TH:i:s\Z');
        
        // Título
        $summary = urlencode('Visita PQRS: ' . ($ticket->ticket_number ?? 'SIN NUMERO'));
        
        // Descripción
        $description = urlencode("Ticket PQRS: " . ($ticket->ticket_number ?? 'N/A') . "\n" .
            "Tipo: " . ($schedule->type === 'diagnostic' ? 'Diagnóstico' : 'Trabajo') . "\n" .
            "Inmueble: " . ($ticket->apartment?->unitNumber ?? 'N/A') . "\n" .
            "Motivo: " . ($ticket->issue_type ?? $ticket->category ?? 'Requerimiento técnico') . "\n" .
            "Generado: " . now()->format('Y-m-d H:i:s'));
        
        // URL del ticket
        $location = urlencode($ticket->apartment?->address ?? 'Inmueble Cartagena Norte');
        
        // Construir enlace Outlook (Live Calendar)
        $outlookURL = "https://outlook.office.com/calendar/0/dialog/compose?";
        
        $params = [
            'subject' => $summary,
            'startdt' => $start,
            'enddt' => $end,
            'body' => $description,
            'location' => $location,
        ];
        
        return $outlookURL . http_build_query($params);
    }
    
    /** 
     * Generate Apple Calendar (iCal) compatible content
     * 
     * @param TicketSchedule $schedule
     * @return string iCal format content
     */
    public static function generateAppleCalendarContent(TicketSchedule $schedule): string
    {
        $ticket = $schedule->ticket;
        
        // Fechas en formato iCal
        $startDate = $schedule->scheduled_at->format('Ymd\TH:i:s');
        $endDate = Carbon::parse($schedule->scheduled_at)->addHour()->format('Ymd\TH:i:s');
        
        // UID único para el evento
        $uid = 'PQRS-' . $ticket->id . '-' . uniqid() . '@cartagenanorte.com';
        
        // Contenido iCal RFC 5545
        $ical = "BEGIN:VCALENDAR\n";
        $ical .= "VERSION:2.0\n";
        $ical .= "PRODID:-//Cartagena Norte Inmobiliaria//PQRS Visit//ES\n";
        $ical .= "CALSCALE:GREGORIAN\n";
        $ical .= "METHOD:PUBLISH\n";
        $ical .= "\n";
        $ical .= "BEGIN:VEVENT\n";
        $ical .= "UID:" . $uid . "\n";
        $ical .= "DTSTAMP:" . now()->format('Ymd\TH:i:s') . "\n";
        $ical .= "DTSTART:" . $startDate . "\n";
        $ical .= "DTEND:" . $endDate . "\n";
        $ical .= "SUMMARY:" . ($schedule->type === 'diagnostic' ? 'Diagnóstico PQRS' : 'Trabajo PQRS') . "\n";
        $ical .= "DESCRIPTION:" . "Ticket PQRS: " . ($ticket->ticket_number ?? 'N/A') . "\n" .
            "Tipo: " . ($schedule->type === 'diagnostic' ? 'Diagnóstico' : 'Trabajo') . "\n" .
            "Inmueble: " . ($ticket->apartment?->unitNumber ?? 'N/A') . "\n" .
            "Motivo: " . ($ticket->issue_type ?? $ticket->category ?? 'Requerimiento técnico') . "\n" .
            "Más info: " . route('pqrs.show-admin', ['pqrs' => $ticket->id]) . "\n";
        $ical .= "LOCATION:" . ($ticket->apartment?->address ?? 'Inmueble Cartagena Norte') . "\n";
        $ical .= "STATUS:CONFIRMED\n";
        $ical .= "END:VEVENT\n";
        $ical .= "END:VCALENDAR\n";
        
        return $ical;
    }
    
    /** 
     * Generate full calendar data for all three platforms
     * 
     * @param TicketSchedule $schedule
     * @return array Google link, Outlook link, iCal content
     */
    public static function generateAllCalendarLinks(TicketSchedule $schedule): array
    {
        return [
            'google' => self::generateGoogleCalendarLink($schedule),
            'outlook' => self::generateOutlookCalendarLink($schedule),
            'apple' => self::generateAppleCalendarContent($schedule),
            'google_url_only' => self::generateGoogleCalendarLink($schedule), // Alias for convenience
        ];
    }
    
    /** 
     * Generate WhatsApp message with calendar links
     * 
     * @param TicketSchedule $schedule
     * @param string $actionType 'visitScheduled' | 'workScheduled' | 'scheduleConfirmed'
     * @return string WhatsApp URL with message
     */
    public static function generateWhatsAppWithCalendar(TicketSchedule $schedule, string $actionType = 'visitScheduled'): string
    {
        $ticket = $schedule->ticket;
        $calendarLinks = self::generateAllCalendarLinks($schedule);
        
        $agencyPhone = config('pqrs.agency_phone', '573137915029');
        $agencyName = config('pqrs.agency_name', 'Cartagena Norte Inmobiliaria');
        
        // Formatear fecha para el mensaje
        $fecha = $schedule->scheduled_at->format('d/m/Y h:i A');
        
        // Mensaje base según tipo de acción
        $messages = [
            'visitScheduled' => "Hola *{$agencyName}*, se agenda una visita de diagnóstico para el ticket *{$ticket->ticket_number}* el *{$fecha}*.\n\n",
            'workScheduled' => "¡Buenas noticias! El presupuesto fue aprobado. Se agenda el trabajo para el ticket *{$ticket->ticket_number}* el *{$fecha}*.\n\n",
            'scheduleConfirmed' => "La visita de diagnóstico para el ticket *{$ticket->ticket_number}* ha sido confirmada para el *{$fecha}*.\n\n",
        ];
        
        $baseMessage = $messages[$actionType] ?? $messages['visitScheduled'];
        
        // Agregar información de calendario
        $calendarSection = "\n📅 AGREGAR AL CALENDARIO:\n";
        $calendarSection .= "🔗 Google Calendar: " . $calendarLinks['google'] . "\n";
        $calendarSection .= "🔗 Outlook: " . $calendarLinks['outlook'] . "\n";
        $calendarSection .= "📄 iCal (Apple): " . substr($calendarLinks['apple'], 0, 80) . "...\n";
        $calendarSection .= "\nHaz clic en los enlaces para agregar la cita a tu calendario personal.\n";
        
        $fullMessage = $baseMessage . $calendarSection;
        
        // Limpiar y formatear número de teléfono
        $phoneClean = preg_replace('/[^0-9]/', '', $agencyPhone);
        if (!str_starts_with($phoneClean, '57')) {
            $phoneClean = '57' . $phoneClean;
        }
        
        return "https://wa.me/{$phoneClear}?text=" . urlencode($fullMessage);
    }
    
    /** 
     * Get calendar summary text for display in views
     * 
     * @param TicketSchedule $schedule
     * @return string Text to display in UI
     */
    public static function getCalendarSummary(TicketSchedule $schedule): string
    {
        $ticket = $schedule->ticket;
        $fecha = $schedule->scheduled_at->format('d/m/Y H:i');
        $tipo = $schedule->type === 'diagnostic' ? 'Diagnóstico' : 'Trabajo';
        
        return "📅 Visita {$tipo} programada para {$fecha} - Ticket #{$ticket->ticket_number}";
    }
}