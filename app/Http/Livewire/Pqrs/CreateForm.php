<?php

namespace App\Http\Livewire\Pqrs;

use App\Mail\PqrsTicketCreated;
use App\Models\Condominio;
use App\Models\Tenant;
use App\Services\PqrsService;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class CreateForm extends Component
{
    public $tenant_name = '';
    public $tenant_email = '';
    public $tenant_phone = '';
    public $tenant_document_number = '';

    public $cedulaValidada = false;
    public $existTenant = null;

    public $description = '';
    public $category = '';
    public $issue_type = '';

    public $condominiums = [];
    public $condominiumID = '';
    public $bloque = '';
    public $apartmentNumber = '';

    protected $categoryData = [
        'Plomeria' => [
            'Fuga de agua',
            'Tubería rota',
            'Lavamanos tapado',
            'Sanitario tapado',
            'Daño en ducha',
            'Daño en grifería',
        ],
        'Electrico' => [
            'Sin energía',
            'Tomacorriente dañado',
            'Interruptor dañado',
            'Lámpara dañada',
            'Cortocircuito',
        ],
        'Carpinteria' => [
            'Puerta dañada',
            'Ventana dañada',
            'Closet dañado',
            'Bisagras dañadas',
        ],
        'Pintura' => [
            'Humedad en pared',
            'Pintura deteriorada',
            'Manchas de humedad',
        ],
        'Electrodomesticos' => [
            'Aire acondicionado',
            'Estufa',
            'Campana extractora',
            'Calentador',
            'Otro electrodoméstico',
        ],
        'Limpieza' => [
            'Limpieza general',
            'Retiro de escombros',
            'Control de plagas',
        ],
        'Otro' => [
            'Otro',
        ],
    ];

    public function updatedCategory()
    {
        $this->issue_type = '';
    }

    public function updatedTenantDocumentNumber($value)
    {
        $value = trim($value);

        $this->cedulaValidada = false;
        $this->existTenant = null;

        if ($value === '') {
            $this->tenant_name = '';
            $this->tenant_email = '';
            $this->tenant_phone = '';
        }
    }

    public function validarCedula()
    {
        $this->validate([
            'tenant_document_number' => 'required|string|max:255',
        ]);

        $tenant = Tenant::where(
            'document_number',
            trim($this->tenant_document_number)
        )->first();

        if ($tenant) {
            $this->existTenant = true;
            $this->tenant_name = $tenant->name;
            $this->tenant_email = $tenant->email;
            $this->tenant_phone = $tenant->phone;
        } else {
            $this->existTenant = false;
            $this->tenant_name = '';
            $this->tenant_email = '';
            $this->tenant_phone = '';
        }

        $this->cedulaValidada = true;
    }

    public function submit(PqrsService $pqrsService)
    {
        $rules = [
            'tenant_document_number' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'required|string|max:255',
            'issue_type' => 'required|string|max:255',
            'condominiumID' => 'required|exists:condominios,id',
            'bloque' => 'required',
            'apartmentNumber' => 'required|string',
        ];

        if (!$this->cedulaValidada) {
            $this->addError(
                'tenant_document_number',
                'Debes validar tu número de cédula antes de continuar.'
            );

            return;
        }

        if ($this->existTenant === false) {
            $rules['tenant_name'] = 'required|string|max:255';
            $rules['tenant_email'] = 'required|email|max:255';
            $rules['tenant_phone'] = 'required|string|max:20';
        }

        if ($this->existTenant === true) {
            $tenant = Tenant::where(
                'document_number',
                trim($this->tenant_document_number)
            )->first();

            if (!$tenant) {
                $this->cedulaValidada = false;
                $this->existTenant = null;

                $this->addError(
                    'tenant_document_number',
                    'No encontramos un tenant con esta cédula. Vuelve a validarla.'
                );

                return;
            }

            $this->tenant_name = $tenant->name;
            $this->tenant_email = $tenant->email;
            $this->tenant_phone = $tenant->phone;
        }

        $validatedData = $this->validate($rules);

        $ticket = $pqrsService->create($validatedData);

        Mail::to($ticket->tenant_email)
            ->send(new PqrsTicketCreated($ticket));

        $whatsAppLink = $ticket->getWhatsAppLink('default');

        $this->reset();

        $this->cedulaValidada = false;
        $this->existTenant = null;

        return redirect()->away($whatsAppLink);
    }

    public function render()
    {
        $issue_types = $this->categoryData[$this->category] ?? [];
        
        $this->condominiums = Condominio::orderBy('nombre', 'asc')->get();

        return view('livewire.pqrs.create-form', [
            'categories' => array_keys($this->categoryData),
            'issue_types' => $issue_types,
            'condominiums' => $this->condominiums
        ]);
    }
}