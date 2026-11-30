<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// 'role' is deliberately NOT fillable: a patient could otherwise send role=admin
// in the sign-up form (mass assignment). Roles are set explicitly in code.
#[Fillable(['name', 'email', 'phone', 'password', 'privacy_accepted_at'])]
#[Hidden(['password', 'remember_token', 'telegram_chat_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'role' => 'patient',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function isPatient(): bool
    {
        return $this->role === Role::Patient;
    }

    public function isStaff(): bool
    {
        return $this->role === Role::Staff;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Where to send this user right after log-in. */
    public function homeRoute(): string
    {
        return match ($this->role) {
            Role::Admin => route('admin.dashboard'),
            Role::Staff => route('staff.dashboard'),
            default => route('patient.dashboard'),
        };
    }
}
