<?php

namespace Tests\Feature;

use App\Http\Livewire\Pqrs\CreateForm;
use App\Models\Contractor;
use App\Models\PqrsTicket;
use App\Models\TicketAttachment;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Services\Pqrs\PqrsWorkflow as W;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fotos del daño: el arrendatario las adjunta al radicar o después desde su
 * enlace, el operador puede cargarlas, y el técnico las ve antes de la visita.
 */
class PqrsDamagePhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Mail::fake();
        $this->seed(RoleSeeder::class);
    }

    private function ticket(string $status = W::CREATED): PqrsTicket
    {
        $ticket = PqrsTicket::create(['category' => 'Plomeria', 'issue_type' => 'Fuga de agua', 'reporter_name' => 'Juan Castro', 'reporter_phone' => '3000000401']);
        $ticket->forceFill(['status' => $status])->save();

        return $ticket;
    }

    private function user(string $role): User
    {
        $user = User::create(['name' => $role, 'email' => uniqid('u') . '@cartagenanorte.test', 'password' => Hash::make('x')]);
        $user->assignRole($role);

        return $user;
    }

    public function test_tenant_attaches_photos_when_filing(): void
    {
        Livewire::test(CreateForm::class)
            ->set('reporter_document', '777')
            ->call('continuar')
            ->set('reporter_name', 'Pedro Gil')
            ->set('reporter_phone', '3007770000')
            ->set('nuevasFotos', [UploadedFile::fake()->image('fuga.jpg', 800, 600), UploadedFile::fake()->image('piso.png', 400, 400)])
            ->assertCount('fotos', 2)
            ->set('nuevasFotos', [UploadedFile::fake()->image('otra.jpg')])
            ->assertCount('fotos', 3)
            ->call('quitarFoto', 1)
            ->assertCount('fotos', 2)
            ->set('category', 'Plomeria')
            ->set('issue_type', 'Fuga de agua')
            ->set('accepted_terms', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Recibimos tu solicitud');

        $ticket = PqrsTicket::latest('id')->firstOrFail();
        $fotos = $ticket->damagePhotos;
        $this->assertCount(2, $fotos);
        $this->assertSame(['fuga.jpg', 'otra.jpg'], $fotos->pluck('original_name')->all());
        $this->assertSame('Pedro Gil (arrendatario)', $fotos->first()->uploaded_by);
        Storage::disk('public')->assertExists($fotos->first()->file_path);
    }

    public function test_create_form_rejects_non_images_and_caps_at_five(): void
    {
        $form = Livewire::test(CreateForm::class)
            ->set('reporter_document', '777')
            ->call('continuar')
            ->set('nuevasFotos', [UploadedFile::fake()->create('contrato.pdf', 50, 'application/pdf')])
            ->assertHasErrors('nuevasFotos.0')
            ->assertCount('fotos', 0);

        $form->set('nuevasFotos', array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg"), range(1, 7)))
            ->assertCount('fotos', CreateForm::MAX_FOTOS);
    }

    public function test_tenant_adds_photos_later_from_tracking_link(): void
    {
        $ticket = $this->ticket();

        $this->get(route('pqrs.public.show', $ticket->public_token))->assertOk()
            ->assertSee('Fotos del daño')
            ->assertSee('Agregar fotos');

        $this->post(route('pqrs.public.photos', $ticket->public_token), ['fotos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]])
            ->assertRedirect(route('pqrs.public.show', $ticket->public_token) . '#fotos')
            ->assertSessionHas('success');

        $this->assertCount(2, $ticket->damagePhotos()->get());
        $this->assertDatabaseHas('pqrst_logs', ['ticket_id' => $ticket->id, 'event_type' => 'photos_added', 'source' => 'tenant']);

        $this->get(route('pqrs.public.show', $ticket->public_token))->assertSee('Agregar más fotos')->assertSee('/storage/tickets/' . $ticket->id . '/damage/', false);
    }

    public function test_photo_limits_and_closed_tickets(): void
    {
        $ticket = $this->ticket();
        $nueve = array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg"), range(1, 9));
        $this->post(route('pqrs.public.photos', $ticket->public_token), ['fotos' => $nueve])->assertSessionHasNoErrors();

        // Solo cabe una más del máximo de 10.
        $this->from(route('pqrs.public.show', $ticket->public_token))
            ->post(route('pqrs.public.photos', $ticket->public_token), ['fotos' => [UploadedFile::fake()->image('x.jpg'), UploadedFile::fake()->image('y.jpg')]])
            ->assertSessionHas('error', 'Solo puedes agregar 1 foto(s) más.');
        $this->assertSame(TicketAttachment::MAX_REPORT_PHOTOS - 1, $ticket->damagePhotos()->count());

        // No imágenes.
        $this->post(route('pqrs.public.photos', $ticket->public_token), ['fotos' => [UploadedFile::fake()->create('virus.exe', 10)]])
            ->assertSessionHasErrors('fotos.0');

        // Token inválido.
        $this->post(route('pqrs.public.photos', 'token-inventado'), ['fotos' => [UploadedFile::fake()->image('a.jpg')]])->assertNotFound();

        // Ticket cerrado.
        $cerrado = $this->ticket(W::CLOSED);
        $this->get(route('pqrs.public.show', $cerrado->public_token))->assertDontSee('Agregar fotos');
        $this->post(route('pqrs.public.photos', $cerrado->public_token), ['fotos' => [UploadedFile::fake()->image('a.jpg')]])->assertSessionHas('error');
        $this->assertSame(0, $cerrado->damagePhotos()->count());
    }

    public function test_viewing_the_tracking_page_does_not_use_up_the_photo_limit(): void
    {
        $ticket = $this->ticket();

        // Abrir el enlace muchas veces (dentro del límite general de 30/min) no bloquea subir fotos.
        foreach (range(1, 15) as $_) {
            $this->get(route('pqrs.public.show', $ticket->public_token))->assertOk();
        }
        $this->post(route('pqrs.public.photos', $ticket->public_token), ['fotos' => [UploadedFile::fake()->image('a.jpg')]])
            ->assertSessionHas('success');

        // El límite propio de envíos sí aplica: 10 por hora.
        foreach (range(2, 10) as $_) {
            $this->post(route('pqrs.public.photos', $ticket->public_token), ['fotos' => [UploadedFile::fake()->create('x.txt', 1)]]);
        }
        $this->post(route('pqrs.public.photos', $ticket->public_token), ['fotos' => [UploadedFile::fake()->image('b.jpg')]])
            ->assertStatus(429);
    }

    public function test_operator_requests_and_uploads_photos(): void
    {
        $operator = $this->user(RoleSeeder::ASSISTANT);
        $ticket = $this->ticket();

        $this->actingAs($operator)->get(route('pqrs.show-admin', $ticket))->assertOk()
            ->assertSee('Fotos y evidencias')
            ->assertSee('Pedir fotos al arrendatario')
            ->assertSee('Cargar fotos recibidas');
        $this->assertStringContainsString('wa.me/573000000401', $ticket->getWhatsAppLink('request_photos'));
        $this->assertStringContainsString(rawurlencode('#fotos'), $ticket->getWhatsAppLink('request_photos'));

        $this->actingAs($operator)->post(route('pqrs.photos', $ticket), ['fotos' => [UploadedFile::fake()->image('whatsapp.jpg')]])
            ->assertRedirect(route('pqrs.show-admin', $ticket) . '#fotos');

        $foto = $ticket->damagePhotos()->firstOrFail();
        $this->assertSame($operator->name . ' (operador)', $foto->uploaded_by);
        $this->assertDatabaseHas('pqrst_logs', ['ticket_id' => $ticket->id, 'event_type' => 'photos_added', 'user_id' => $operator->id]);
    }

    public function test_contractor_cannot_upload_as_operator_but_sees_photos_before_accepting(): void
    {
        $contractorUser = $this->user(RoleSeeder::CONTRACTOR);
        $contractor = Contractor::create(['user_id' => $contractorUser->id, 'name' => 'Técnico', 'email' => 't@cartagenanorte.test', 'phone' => '3000000201']);
        $ticket = $this->ticket(W::ASSIGNED_PENDING_ACCEPT);
        TicketAssignment::create(['ticket_id' => $ticket->id, 'contractor_id' => $contractor->id, 'assigned_at' => now()]);

        $this->actingAs($contractorUser)->post(route('pqrs.photos', $ticket), ['fotos' => [UploadedFile::fake()->image('a.jpg')]])->assertForbidden();

        app(\App\Services\PqrsService::class)->addDamagePhotos($ticket, [UploadedFile::fake()->image('fuga.jpg')]);

        $this->actingAs($contractorUser)->get(route('contractors.admin'))->assertOk()
            ->assertSee('Fotos del daño (1)')
            ->assertSee('/storage/tickets/' . $ticket->id . '/damage/', false)
            ->assertSee('Aceptar el caso');
    }

    public function test_contractor_evidence_is_tagged_by_stage(): void
    {
        $service = app(\App\Services\PqrsService::class);
        $ticket = $this->ticket(W::VISIT_CONFIRMED);
        \App\Models\TicketSchedule::create(['ticket_id' => $ticket->id, 'type' => 'diagnostic', 'scheduled_at' => now(), 'confirmed_at' => now()]);

        $service->reportVisit($ticket, 'Empaque dañado', null, [UploadedFile::fake()->image('diag.jpg')], $this->user(RoleSeeder::CONTRACTOR));

        $this->assertSame(TicketAttachment::STAGE_DIAGNOSTIC, $ticket->attachments()->value('stage'));
        $this->assertSame(0, $ticket->damagePhotos()->count());
    }
}
