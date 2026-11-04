<?php

namespace App\Http\Livewire\Pqrs;

use App\Models\Condominio;
use App\Services\PqrsService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Radicación pública de PQRS por parte del arrendatario.
 *
 * Por privacidad, nunca muestra datos guardados (antes, escribir una cédula
 * revelaba nombre, correo y teléfono de esa persona). Quien radica digita sus
 * datos; si coinciden con el arrendatario del apartamento, el ticket se vincula,
 * y si no, el operador verifica al validar.
 */
class CreateForm extends Component
{
    // Datos de contacto
    public $reporter_document = '';
    public $reporter_name = '';
    public $reporter_phone = '';
    public $reporter_email = '';

    // Ubicación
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

    protected $rules = [
        'reporter_document' => 'required|string|max:30',
        'reporter_name' => 'required|string|max:255',
        'reporter_phone' => 'required|string|max:20',
        'reporter_email' => 'required|email|max:255',
        'condominio_id' => 'required|exists:condominios,id',
        'reported_block' => 'required|string|max:50',
        'reported_unit' => 'required|string|max:50',
        'category' => 'required|string|max:100',
        'issue_type' => 'required|string|max:100',
        'description' => 'nullable|string|max:2000',
        'accepted_terms' => 'accepted',
    ];

    protected $messages = [
        'required' => 'Este campo es obligatorio.',
        'email' => 'Ingresa un correo válido.',
        'condominio_id.exists' => 'Selecciona un condominio de la lista.',
        'accepted_terms.accepted' => 'Debes autorizar el tratamiento de datos para continuar.',
    ];

    public function updatedCategory(): void
    {
        $this->issue_type = '';
    }

    public function submit(PqrsService $pqrs)
    {
        $data = $this->validate();

        // Formulario público: máximo 5 radicaciones por hora por IP.
        $throttleKey = 'pqrs-public-create:' . request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('reporter_document', 'Has enviado varias solicitudes seguidas. Intenta de nuevo en unos minutos o escríbenos por WhatsApp.');

            return;
        }

        RateLimiter::hit($throttleKey, 3600);

        // Solo se aceptan categorías y tipos del catálogo configurado.
        if (! in_array($data['issue_type'], config("pqrs.categories.{$data['category']}", []), true)) {
            $this->addError('issue_type', 'Selecciona un tipo de problema de la lista.');

            return;
        }

        $ticket = $pqrs->createFromTenant($data);

        $this->createdTicketNumber = $ticket->ticket_number;
        $this->trackingUrl = $ticket->public_url;
        $this->whatsAppUrl = $ticket->getWhatsAppLink('default');
    }

    public function render()
    {
        $categories = config('pqrs.categories', []);

        return view('livewire.pqrs.create-form', [
            'categories' => array_keys($categories),
            'issueTypes' => $categories[$this->category] ?? [],
            'condominiums' => Condominio::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }
}
