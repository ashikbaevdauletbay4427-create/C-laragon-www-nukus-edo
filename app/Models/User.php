<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'department_id', 'role', 'position'])]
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
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function hasGlobalDocumentAccess(): bool
    {
        $role = Str::lower(trim((string)$this->role));

        return in_array($role, ['admin', 'director', 'rector', 'direktor', 'rahbar'], true);
    }

    public function canDecideDocumentExecution(): bool
    {
        if ($this->hasGlobalDocumentAccess()) {
            return true;
        }

        $role = Str::lower(trim((string)$this->role));
        $position = Str::lower(trim((string)$this->position));

        if (in_array($role, [
            'super_admin',
            'deputy_director',
            'vice_director',
            'zam_direktor',
            'direktor_orinbosari',
            'direktor_o‘rinbosari',
            'prorector',
            'proraktor',
        ], true)) {
            return true;
        }

        return Str::contains($position, [
            'direktor o‘rinbosar',
            'direktor orinbosar',
            'zam direktor',
            'o‘rinbosar',
            'orinbosar',
            'prorektor',
        ]);
    }

    public function isUnitHead(): bool
    {
        $role = Str::lower(trim((string)$this->role));
        $position = Str::lower(trim((string)$this->position));

        if (in_array($role, [
            'unit_head',
            'dept_head',
            'department_head',
            'chair_head',
            'head_of_department',
            'bolim_boshligi',
            'kafedra_mudiri',
            'manager',
        ], true)) {
            return true;
        }

        return Str::contains($position, [
            'bo‘lim boshlig',
            'bolim boshlig',
            'kafedra mudir',
            'boshlig',
            'mudir',
            'rahbar',
        ]);
    }
}