<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\CalendarService;

/** @test */
class CalendarServiceTest extends TestCase
{
    /** @test */
    public function test_calendar_service_has_methods()
    {
        // Verificar que la clase Service existe y se puede instanciar
        $service = new CalendarService();
        $this->assertNotNull($service);
        $this->assertInstanceOf(CalendarService::class, $service);

        // Verificar métodos de instancia
        $instanceMethods = [
            'getCalendarSummary',
        ];

        foreach ($instanceMethods as $method) {
            $this->assertTrue(
                method_exists($service, $method),
                "El método de instancia {$method} debería existir"
            );
        }
    }

    /** @test */
    public function test_calendar_service_static_methods_exist()
    {
        // Verificar métodos estáticos existen
        $staticMethods = [
            'generateGoogleCalendarLink',
            'generateOutlookCalendarLink',
            'generateAppleCalendarContent',
            'generateAllCalendarLinks',
            'generateWhatsAppWithCalendar',
        ];

        foreach ($staticMethods as $method) {
            $this->assertTrue(
                method_exists(CalendarService::class, $method),
                "El método estático {$method} debería existir en CalendarService"
            );
        }
    }

    /** @test */
    public function test_service_can_be_instantiated()
    {
        // Ver que el service se puede instanciar sin errores de bootstrap
        $service = new CalendarService();
        $this->assertNotNull($service);
    }
}