<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Support\CatalogoPermisos;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, Concerns\RegistraActividad;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function agenteInmobiliario()
    {
        return $this->hasOne(AgenteInmobiliario::class);
    }

    public function owner()
    {
        return $this->hasOne(Owner::class);
    }

    public function inventarios()
    {
        return $this->hasMany(Inventario::class);
    }

    public function adminlte_image()
    {
        return '/assets/images/ICONO-3D-PAGINA-CARTAGENA-NORTE.png';
    }

    public function adminlte_desc()
    {
        /* return implode(User::getRoleNames()->toArray()); */
        return implode(', ', $this->getRoleNames()->toArray());
    }

    public function contractor()
    {
        return $this->hasOne(Contractor::class, 'user_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(CatalogoPermisos::SUPER_ADMIN);
    }

    /**
     * Si este usuario puede editar al otro: a un Super Administrador solo lo
     * toca otro Super Administrador (si no, un Administrador podría cambiarle
     * la contraseña y quedarse con su acceso).
     */
    public function puedeGestionarA(User $otro): bool
    {
        return $this->isSuperAdmin() || ! $otro->isSuperAdmin();
    }

    /**
     * Roles que este usuario puede asignar a otros (el Super Administrador solo
     * lo asigna otro Super Administrador).
     *
     * @return \Illuminate\Support\Collection<int, Role>
     */
    public function rolesAsignables()
    {
        return Role::where('guard_name', 'web')
            ->when(! $this->isSuperAdmin(), fn ($q) => $q->where('name', '!=', CatalogoPermisos::SUPER_ADMIN))
            ->orderBy('name')
            ->get();
    }

    /**
     * Ruta de inicio según los permisos del usuario.
     *
     * Se decide por permisos y no por nombre de rol, para que la redirección
     * nunca lleve a una pantalla que el usuario no puede abrir (403).
     */
    public function homeRouteName(): string
    {
        $routesByPermission = [
            'panel.admin' => 'dashboard',
            'contractor.admin' => 'contractors.admin',
            'inventories.list' => 'inventarios.index',
            'tickets.list' => 'pqrs.index',
        ];

        foreach ($routesByPermission as $permission => $routeName) {
            if ($this->can($permission)) {
                return $routeName;
            }
        }

        return 'home';
    }
}