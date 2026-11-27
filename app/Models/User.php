<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'acceso_becas' => 'boolean',
        ];
    }
     public function tutor()
    {
        return $this->hasOne(Tutor::class);
    }

    public function prematricula()
    {
        return $this->hasOne(Prematricula::class);
    }

    public function esAdmin(): bool
    {
        return in_array($this->rol, ['admin', 'superadmin'], true);
    }

    /** Auxiliar administrativa: matricula y gestiona matrículas, sin configuración. */
    public function esAuxiliar(): bool
    {
        return $this->rol === 'auxiliar';
    }

    /**
     * Puede matricular en cualquier modalidad y ver, editar y exportar
     * todas las matrículas (admin, superadmin y auxiliar administrativa).
     */
    public function gestionaMatriculas(): bool
    {
        return $this->esAdmin() || $this->esAuxiliar();
    }

    /** Nombre del tipo de cuenta para mostrar. */
    public function tipoCuenta(): string
    {
        return match ($this->rol) {
            'superadmin' => 'Superadministrador',
            'admin'      => 'Administrador',
            'auxiliar'   => 'Auxiliar administrativa',
            default      => 'Docente',
        };
    }

    /**
     * El superadmin tiene, además de todo lo de admin, acceso a acciones
     * irreversibles (por ahora, borrar un período de matrícula). Se asigna
     * manualmente vía `php artisan app:hacer-super-admin`, nunca desde el
     * formulario de gestión de docentes.
     */
    public function esSuperAdmin(): bool
    {
        return $this->rol === 'superadmin';
    }

    /**
     * Puede llenar formularios de beca (transporte y comedor). Los admin
     * siempre pueden; a los docentes se los habilita el admin uno por uno.
     */
    public function puedeGestionarBecas(): bool
    {
        return $this->esAdmin() || (bool) $this->acceso_becas;
    }

    public function modalidades()
{
    return $this->belongsToMany(Modalidad::class, 'docente_modalidad');
}
}
