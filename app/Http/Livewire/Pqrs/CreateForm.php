<?php

namespace App\Http\Livewire\Pqrs;

use App\Models\PqrsTicket;
use App\Models\Tenant;
use App\Services\PqrsService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Radicación pública de PQRS por parte del arrendatario, con la menor fricción:
 *
 * 1. Digita su cédula.
 * 2. Si está registrado, no escribe nada sobre sí mismo: se le saluda por su
 *    primer nombre y se usan sus datos guardados. Si no, deja nombre y WhatsApp
 *    (el correo es opcional).
 * 3. Elige qué pasó y envía.
 *
 * El inmueble NO se pide: si el arrendatario tiene un único apartamento activo
 * se vincula solo; en cualquier otro caso el operador lo asigna al validar.
 *
 * Privacidad: nunca se muestran nombre completo, correo, teléfono ni dirección
 * guardados (solo el primer nombre y los últimos 4 dígitos del WhatsApp), y la
 * consulta de cédulas tiene límite por IP.
 */
class CreateForm extends Component
{
    use WithFileUploads;

    /** Fotos del daño al radicar (opcionales; luego puede agregar más desde su enlace). */
    public const MAX_FOTOS = 5;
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

    // Solo si no está registrado (o no tenemos su WhatsApp).
    public $reporter_name = '';
    public $reporter_phone = '';
    public $reporter_email = '';
    /** "¿Usted es…?" (opcional, solo si no está registrado): tenant | owner | third_party. */
    public $reporter_type = '';

    // Solicitud
    public $category = '';
    public $issue_type = '';
    public $description = '';
    public $accepted_terms = false;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public $fotos = [];
    /** Tanda recién elegida; se valida y se suma a $fotos. */
    public $nuevasFotos = [];

    // Resultado (pantalla de confirmación)
    public $createdTicketNumber = null;
    public $trackingUrl = null;
    public $whatsAppUrl = null;

    private const REGLA_FOTO = 'image|mimes:jpg,jpeg,png,webp|max:8192';

    protected $messages = [
        'nuevasFotos.*.image' => 'Solo se aceptan fotos (JPG, PNG o WEBP).',
        'nuevasFotos.*.mimes' => 'Solo se aceptan fotos (JPG, PNG o WEBP).',
        'nuevasFotos.*.max' => 'Cada foto puede pesar máximo 8 MB.',
        'fotos.max' => 'Puedes adjuntar hasta ' . self::MAX_FOTOS . ' fotos.',
        'required' => 'Este campo es obligatorio.',
        'email' => 'Ingresa un correo válido.',
        'reporter_document.regex' => 'Escribe solo los números de tu cédula.',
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
        $this->paso = self::PASO_SOLICITUD;
    }

    /** "No soy yo" / corregir la cédula. */
    public function cambiarCedula(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function updatedNuevasFotos(): void
    {
        $this->validate(['nuevasFotos.*' => self::REGLA_FOTO]);

        $this->fotos = array_slice(array_merge($this->fotos, $this->nuevasFotos), 0, self::MAX_FOTOS);
        $this->nuevasFotos = [];
    }

    public function quitarFoto(int $indice): void
    {
        unset($this->fotos[$indice]);
        $this->fotos = array_values($this->fotos);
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

        $data = $this->validate($this->reglas($tenant));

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

        $ticket = $pqrs->createFromTenant([
            'reporter_document' => $this->reporter_document,
            'reporter_name' => $tenant?->name ?? $data['reporter_name'],
            'reporter_phone' => $this->telefonoDe($tenant) ?? $data['reporter_phone'],
            'reporter_email' => $tenant?->email ?: (($data['reporter_email'] ?? null) ?: null),
            'category' => $data['category'],
            'issue_type' => $data['issue_type'],
            'description' => $data['description'] ?? null,
            'reporter_type' => $tenant ? null : (($data['reporter_type'] ?? null) ?: null),
            'fotos' => $this->fotos,
        ]);

        $this->createdTicketNumber = $ticket->ticket_number;
        $this->trackingUrl = $ticket->public_url;
        $this->whatsAppUrl = $ticket->getWhatsAppLink('default');
    }

    private function reglas(?Tenant $tenant): array
    {
        $reglas = [
            'category' => 'required|string|max:100',
            'issue_type' => 'required|string|max:100',
            'description' => 'nullable|string|max:2000',
            'accepted_terms' => 'accepted',
            'fotos' => 'array|max:' . self::MAX_FOTOS,
            'fotos.*' => self::REGLA_FOTO,
        ];

        if (! $tenant) {
            $reglas['reporter_name'] = 'required|string|max:255';
            $reglas['reporter_email'] = 'nullable|email|max:255';
            $reglas['reporter_type'] = ['nullable', Rule::in(PqrsTicket::PUBLIC_REPORTER_TYPES)];
        }

        if (! $this->telefonoDe($tenant)) {
            $reglas['reporter_phone'] = 'required|string|max:20';
        }

        return $reglas;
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

    public function render()
    {
        $categories = config('pqrs.categories', []);

        return view('livewire.pqrs.create-form', [
            'categories' => array_keys($categories),
            'issueTypes' => $categories[$this->category] ?? [],
            'pidePhone' => ! $this->telefonoOculto,
        ]);
    }
}
