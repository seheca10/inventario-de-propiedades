<?php

namespace App\Http\Livewire\Pqrs;

use App\Exceptions\InvalidPqrsTransition;
use App\Models\Apartment;
use App\Models\Owner;
use App\Models\PqrsTicket;
use App\Models\Tenant;
use App\Services\PqrsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Radicación de PQRS desde el dashboard. El operador identifica al arrendatario
 * (o lo registra) y el apartamento; el ticket nace validado.
 *
 * Si el inmueble está desocupado, el operador marca "Sin arrendatario": no se
 * pide cédula, quien reporta no puede ser el arrendatario y el ticket nace en
 * gestión interna.
 */
class AdminCreateForm extends Component
{
    public $tenant_document_type = 'cedula';
    public $tenant_document_number = '';
    public $tenant_name = '';
    public $tenant_email = '';
    public $tenant_phone = '';
    public $existTenant = null;     // null = sin buscar, true/false = resultado
    public $cedulaValidada = false;
    /** Inmueble desocupado: el ticket se radica sin arrendatario. */
    public $without_tenant = false;

    public $category = '';
    public $issue_type = '';
    public $description = '';
    public $priority = 'medium';

    // Origen: quién reporta y por dónde llegó el reporte.
    public $reporter_type = PqrsTicket::REPORTER_TENANT;
    public $reporter_relationship = '';
    public $channel = PqrsTicket::CHANNEL_INTRANET;

    public $owner_id = '';
    public $issue_property = '';

    public function updatedOwnerId(): void
    {
        $this->issue_property = '';
    }

    public function updatedCategory(): void
    {
        $this->issue_type = '';
    }

    public function updatedWithoutTenant($value): void
    {
        $this->reset(['cedulaValidada', 'existTenant', 'tenant_document_number', 'tenant_name', 'tenant_email', 'tenant_phone']);
        $this->tenant_document_type = 'cedula';
        $this->resetErrorBag();

        if ($value && $this->reporter_type === PqrsTicket::REPORTER_TENANT) {
            $this->reporter_type = PqrsTicket::REPORTER_OWNER;
        }
    }

    public function updatedTenantDocumentNumber(): void
    {
        $this->reset(['cedulaValidada', 'existTenant', 'tenant_name', 'tenant_email', 'tenant_phone', 'owner_id', 'issue_property']);
        $this->tenant_document_type = 'cedula';
    }

    public function buscarInquilino(): void
    {
        $this->validate(['tenant_document_number' => 'required|string|max:30']);

        $tenant = Tenant::where('document_number', trim($this->tenant_document_number))->first();

        $this->existTenant = $tenant !== null;
        $this->tenant_document_type = $tenant->document_type ?? 'cedula';
        $this->tenant_name = $tenant->name ?? '';
        $this->tenant_email = $tenant->email ?? '';
        $this->tenant_phone = $tenant->phone ?? '';

        // Sugerir el apartamento donde vive actualmente.
        $activeApartment = $tenant?->apartments()->wherePivot('active', true)->first();
        $this->owner_id = $activeApartment->owner_id ?? '';
        $this->issue_property = $activeApartment->id ?? '';

        $this->cedulaValidada = true;
    }

    public function submit(PqrsService $pqrs): void
    {
        if (! $this->without_tenant && ! $this->cedulaValidada) {
            $this->addError('tenant_document_number', 'Busca la cédula antes de continuar.');

            return;
        }

        $reporterTypes = $this->without_tenant
            ? array_diff(array_keys(PqrsTicket::REPORTER_TYPES), [PqrsTicket::REPORTER_TENANT])
            : array_keys(PqrsTicket::REPORTER_TYPES);

        $rules = [
            'tenant_document_number' => $this->without_tenant ? 'nullable' : 'required|string|max:30',
            'category' => 'required|string|max:100',
            'issue_type' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'priority' => 'required|in:low,medium,high,critical',
            'reporter_type' => ['required', Rule::in($reporterTypes)],
            'reporter_relationship' => ['nullable', 'required_if:reporter_type,' . PqrsTicket::REPORTER_THIRD_PARTY, 'string', 'max:255'],
            'channel' => ['required', Rule::in(PqrsTicket::STAFF_CHANNELS)],
            'owner_id' => 'required|exists:owners,id',
            'issue_property' => 'required|exists:apartments,id',
        ];

        if (! $this->without_tenant && ! $this->existTenant) {
            $rules += [
                'tenant_document_type' => 'required|string|max:50',
                'tenant_name' => 'required|string|max:255',
                'tenant_email' => 'required|email|max:255',
                'tenant_phone' => 'required|string|max:20',
            ];
        }

        $data = $this->validate($rules);

        // El apartamento debe pertenecer al propietario seleccionado.
        if (! Apartment::whereKey($data['issue_property'])->where('owner_id', $data['owner_id'])->exists()) {
            $this->addError('issue_property', 'El apartamento no pertenece al propietario seleccionado.');

            return;
        }

        try {
            $ticket = DB::transaction(function () use ($pqrs, $data) {
                $tenant = $this->without_tenant ? null : Tenant::firstOrCreate(
                    ['document_number' => trim($data['tenant_document_number'])],
                    [
                        'document_type' => $this->tenant_document_type ?: 'cedula',
                        'name' => $this->tenant_name,
                        'email' => $this->tenant_email,
                        'phone' => $this->tenant_phone,
                    ]
                );

                return $pqrs->createFromStaff([
                    'tenant_id' => $tenant?->id,
                    'apartment_id' => $data['issue_property'],
                    'category' => $data['category'],
                    'issue_type' => $data['issue_type'],
                    'priority' => $data['priority'],
                    'description' => $data['description'] ?? null,
                    'reporter_type' => $data['reporter_type'],
                    'reporter_relationship' => $data['reporter_relationship'] ?? null,
                    'channel' => $data['channel'],
                ], auth()->user());
            });
        } catch (InvalidPqrsTransition $exception) {
            $this->addError('issue_property', $exception->getMessage());

            return;
        }

        $this->resetForm();

        // Livewire 3: parámetros por nombre, deben coincidir con Table::onTicketCreated().
        $this->dispatch('ticketCreated', ticketNumber: $ticket->ticket_number, whatsapp: $ticket->getWhatsAppLink('validated'));
        $this->dispatch('close-create-modal');
    }

    public function resetForm(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function render()
    {
        $categories = config('pqrs.categories', []);

        return view('livewire.pqrs.admin-create-form', [
            'categories' => array_keys($categories),
            'reporterTypes' => $this->without_tenant
                ? array_diff_key(PqrsTicket::REPORTER_TYPES, [PqrsTicket::REPORTER_TENANT => true])
                : PqrsTicket::REPORTER_TYPES,
            'channels' => array_intersect_key(PqrsTicket::CHANNELS, array_flip(PqrsTicket::STAFF_CHANNELS)),
            'issue_types' => $categories[$this->category] ?? [],
            'owners' => Owner::orderBy('name')->get(['id', 'name']),
            'issue_properties' => $this->owner_id
                ? Apartment::with('condominio')->where('owner_id', $this->owner_id)->orderBy('id')->get()
                : collect(),
        ]);
    }
}
