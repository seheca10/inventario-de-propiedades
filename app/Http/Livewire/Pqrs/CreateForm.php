<?php

namespace App\Http\Livewire\Pqrs;

use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Tenant;
use App\Services\PqrsService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Radicación pública de PQRS por parte del arrendatario, con la menor fricción:
 *
 * 1. Digita su cédula.
 * 2. Si está registrado, no vuelve a escribir sus datos ni su inmueble: se
 *    saluda por su primer nombre y se usan los datos guardados. Si no está
 *    registrado, se piden nombre, WhatsApp y ubicación (el correo es opcional).
 * 3. Elige qué pasó y envía.
 *
 * Privacidad: nunca se muestran nombre completo, correo ni teléfono guardados
 * (solo el primer nombre y los últimos dígitos del WhatsApp), y la consulta
 * de cédulas tiene límite por IP.
 */
class CreateForm extends Component
{
    public const PASO_CEDULA = 'cedula';
    public const PASO_SOLICITUD = 'solicitud';

    #[Locked]
    public string $paso = self::PASO_CEDULA;

    public $reporter_document = '';

    // Arrendatario reconocido (lo decide el servidor, no el navegador).
    #[Locked]
    public ?int $tenantId = null;
    #[Locked]
    public ?string $saludo = null;
    #[Locked]
    public ?string $telefonoOculto = null;
    /** @var array<int, string> apartment_id => etiqueta */
    #[Locked]
    public array $inmuebles = [];
    public $apartment_id = '';

    // Solo si no está registrado (o le falta el dato).
    public $reporter_name = '';
    public $reporter_phone = '';
    public $reporter_email = '';

    // Ubicación, solo si no tiene inmueble registrado.
    public $condominio_id = '';
    public $reported_block = '';
    public $reported_unit = '';

    // Solicitud
    public $category = '';
    public $issue_type = '';
    public $description = '';
    public $accepted_terms = false;

    // Resultado (pantalla de confirmación)
    public $createdTicketNumber = null;
    public $trackingUrl = null;
    public $whatsAppUrl = null;

    protected $messages = [
        'required' => 'Este campo es obligatorio.',
        'email' => 'Ingresa un correo válido.',
        'reporter_document.regex' => 'Escribe solo los números de tu cédula.',
        'condominio_id.exists' => 'Selecciona un condominio de la lista.',
        'apartment_id.in' => 'Selecciona uno de tus inmuebles.',
        'accepted_terms.accepted' => 'Debes autorizar el tratamiento de datos para continuar.',
    ];

    public function continuar(): void
    {
        $this->reporter_document = preg_replace('/[\s.\-]/', '', (string) $this->reporter_document);
        $this->validate(['reporter_document' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z]+$/']]);

        // Evita recorrer cédulas al azar desde una misma IP.
        $clave = 'pqrs-public-lookup:' . request()->ip();
        if (RateLimiter::tooManyAttempts($clave, 10)) {
            $this->addError('reporter_document', 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.');

            return;
        }
        RateLimiter::hit($clave, 60);

        $tenant = $this->tenant();

        $this->tenantId = $tenant?->id;
        $this->saludo = $tenant ? (explode(' ', trim($tenant->name))[0] ?: null) : null;
        $this->telefonoOculto = ($telefono = $this->telefonoDe($tenant)) ? substr($telefono, -4) : null;
        $this->inmuebles = $tenant ? $this->inmueblesDe($tenant) : [];
        $this->apartment_id = count($this->inmuebles) === 1 ? (string) array_key_first($this->inmuebles) : '';
        $this->paso = self::PASO_SOLICITUD;
    }

    /** "No soy yo" / corregir la cédula. */
    public function cambiarCedula(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function updatedCategory(): void
    {
        $this->issue_type = '';
    }

    public function submit(PqrsService $pqrs)
    {
        if ($this->paso !== self::PASO_SOLICITUD) {
            return;
        }

        // Se vuelve a resolver en el servidor: no se confía en lo que diga el navegador.
        $tenant = $this->tenant();
        if ($tenant?->id !== $this->tenantId) {
            $this->cambiarCedula();
            $this->addError('reporter_document', 'Vuelve a escribir tu cédula.');

            return;
        }

        $inmuebles = $tenant ? $this->inmueblesDe($tenant) : [];
        $data = $this->validate($this->reglas($tenant, $inmuebles));

        if (! in_array($data['issue_type'], config("pqrs.categories.{$data['category']}", []), true)) {
            $this->addError('issue_type', 'Selecciona un tipo de problema de la lista.');

            return;
        }

        // Formulario público: máximo 5 radicaciones por hora por IP.
        $clave = 'pqrs-public-create:' . request()->ip();
        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $this->addError('category', 'Has enviado varias solicitudes seguidas. Intenta de nuevo en unos minutos o escríbenos por WhatsApp.');

            return;
        }
        RateLimiter::hit($clave, 3600);

        $ticket = $pqrs->createFromTenant($this->datosDelTicket($data, $tenant));

        $this->createdTicketNumber = $ticket->ticket_number;
        $this->trackingUrl = $ticket->public_url;
        $this->whatsAppUrl = $ticket->getWhatsAppLink('default');
    }

    private function reglas(?Tenant $tenant, array $inmuebles): array
    {
        $reglas = [
            'category' => 'required|string|max:100',
            'issue_type' => 'required|string|max:100',
            'description' => 'nullable|string|max:2000',
            'accepted_terms' => 'accepted',
        ];

        if (! $tenant) {
            $reglas['reporter_name'] = 'required|string|max:255';
            $reglas['reporter_email'] = 'nullable|email|max:255';
        }

        if (! $this->telefonoDe($tenant)) {
            $reglas['reporter_phone'] = 'required|string|max:20';
        }

        if ($inmuebles) {
            $reglas['apartment_id'] = 'required|in:' . implode(',', array_keys($inmuebles));
        } else {
            $reglas['condominio_id'] = 'required|exists:condominios,id';
            $reglas['reported_block'] = 'required|string|max:50';
            $reglas['reported_unit'] = 'required|string|max:50';
        }

        return $reglas;
    }

    /** Datos para PqrsService::createFromTenant (la identidad sale de la BD si está registrado). */
    private function datosDelTicket(array $data, ?Tenant $tenant): array
    {
        $apartamento = isset($data['apartment_id']) ? Apartment::findOrFail($data['apartment_id']) : null;

        return [
            'reporter_document' => $this->reporter_document,
            'reporter_name' => $tenant?->name ?? $data['reporter_name'],
            'reporter_phone' => $this->telefonoDe($tenant) ?? $data['reporter_phone'],
            'reporter_email' => $tenant?->email ?: ($data['reporter_email'] ?? null ?: null),
            'condominio_id' => $apartamento?->condominio_id ?? $data['condominio_id'],
            'reported_block' => $apartamento?->bloque ?? $data['reported_block'],
            'reported_unit' => $apartamento?->numero_apartamento ?? $data['reported_unit'],
            'category' => $data['category'],
            'issue_type' => $data['issue_type'],
            'description' => $data['description'] ?? null,
        ];
    }

    /** WhatsApp guardado del arrendatario, solo dígitos; null si no tiene uno usable. */
    private function telefonoDe(?Tenant $tenant): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $tenant?->phone);

        return strlen($digitos) >= 7 ? $digitos : null;
    }

    private function tenant(): ?Tenant
    {
        $documento = trim((string) $this->reporter_document);

        return $documento === '' ? null : Tenant::where('document_number', $documento)->first();
    }

    /** @return array<int, string> */
    private function inmueblesDe(Tenant $tenant): array
    {
        return $tenant->apartments()
            ->wherePivot('active', true)
            ->with('condominio')
            ->orderBy('apartments.id')
            ->get()
            ->mapWithKeys(fn (Apartment $a) => [$a->id => trim(sprintf(
                '%s · %s · Apto %s',
                $a->condominio?->nombre ?? 'Condominio',
                $a->bloque ? 'Bloque ' . $a->bloque : 'Sin bloque',
                $a->numero_apartamento
            ))])
            ->all();
    }

    public function render()
    {
        $categories = config('pqrs.categories', []);

        return view('livewire.pqrs.create-form', [
            'categories' => array_keys($categories),
            'issueTypes' => $categories[$this->category] ?? [],
            'condominiums' => $this->paso === self::PASO_SOLICITUD && ! $this->inmuebles
                ? Condominio::orderBy('nombre')->get(['id', 'nombre'])
                : collect(),
            'pidePhone' => ! $this->tenantId || ! $this->telefonoOculto,
        ]);
    }
}
