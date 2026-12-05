<?php

namespace App\Http\Livewire;

use App\Models\Apartment;
use App\Models\Condominio;
use App\Models\Inventario;
use App\Services\Inventarios\InventoryPropertyResolver;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Vinculación manual de un inventario con su inmueble del módulo PQRS
 * (spec sprint 7): buscador condominio → agrupación/unidad. Sirve para los
 * inventarios que no se vincularon solos (datos v1, dirección distinta,
 * conflicto) y para corregir un vínculo equivocado.
 *
 * Se abre desde el listado de inventarios con el evento "link-inventory".
 * Requiere owners.manage, verificado en el servidor en cada acción.
 */
class InventoryApartmentLink extends Component
{
    public ?int $inventarioId = null;
    public bool $open = false;
    public ?int $condominioId = null;
    public string $search = '';

    #[On('link-inventory')]
    public function openFor(int $inventarioId): void
    {
        $this->authorizeLinking();

        $inventario = Inventario::findOrFail($inventarioId);
        $condominio = trim((string) $inventario->condominio);

        $this->inventarioId = $inventario->id;
        $this->condominioId = ctype_digit($condominio) ? (int) $condominio : null;
        $this->search = '';
        $this->resetErrorBag();
        $this->open = true;
    }

    public function close(): void
    {
        $this->reset(['inventarioId', 'open', 'condominioId', 'search']);
    }

    public function link(int $apartmentId)
    {
        $this->authorizeLinking();

        $inventario = Inventario::findOrFail($this->inventarioId);
        $apartment = Apartment::with('condominio')->findOrFail($apartmentId);

        app(InventoryPropertyResolver::class)->link($inventario, $apartment, Inventario::LINK_MANUAL, auth()->user());

        session()->flash('success', "Inventario #{$inventario->id} vinculado a {$apartment->address_label}.");

        return redirect()->route('inventarios.index');
    }

    public function unlink()
    {
        $this->authorizeLinking();

        app(InventoryPropertyResolver::class)->unlink(Inventario::findOrFail($this->inventarioId), auth()->user());

        session()->flash('success', "Inventario #{$this->inventarioId} desvinculado de su inmueble.");

        return redirect()->route('inventarios.index');
    }

    public function render()
    {
        $inventario = $this->open && $this->inventarioId
            ? Inventario::with('apartment.condominio')->find($this->inventarioId)
            : null;

        $sugerido = $inventario && $inventario->apartment_id === null
            ? app(InventoryPropertyResolver::class)->findApartment($inventario)
            : null;

        $apartamentos = $inventario && $this->condominioId
            ? Apartment::with(['condominio', 'owner'])
                ->where('condominio_id', $this->condominioId)
                ->when(trim($this->search) !== '', function ($q) {
                    $termino = '%' . str_replace(' ', '', trim($this->search)) . '%';
                    $q->where(fn ($q) => $q
                        ->whereRaw("REPLACE(numero_apartamento, ' ', '') LIKE ?", [$termino])
                        ->orWhereRaw("REPLACE(bloque, ' ', '') LIKE ?", [$termino]));
                })
                ->orderBy('bloque')->orderBy('numero_apartamento')
                ->limit(30)
                ->get()
            : collect();

        return view('livewire.inventory-apartment-link', [
            'inventario' => $inventario,
            'sugerido' => $sugerido,
            'apartamentos' => $apartamentos,
            'condominios' => $this->open ? Condominio::orderBy('nombre')->get(['id', 'nombre']) : collect(),
        ]);
    }

    private function authorizeLinking(): void
    {
        abort_unless(auth()->user()?->can('owners.manage'), 403);
    }
}
