<?php

namespace App\Models;

use App\Mail\PasswordReset;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Mail;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'code_used',
        'address',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'code_used' => 'boolean',
        ];
    }

    /** Mail met de link om een nieuw wachtwoord te kiezen. */
    public function sendPasswordResetNotification($token): void
    {
        $url = route('password.reset', ['token' => $token, 'email' => $this->email]);

        Mail::to($this->email)->send(new PasswordReset($this->name, $url));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Bewerker: medewerker die bestellingen inpakt en de status bijwerkt. */
    public function isBewerker(): bool
    {
        return $this->role === 'bewerker';
    }

    /** Beheerders en bewerkers: mogen inloggen via /admin en bestellingen beheren. */
    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isBewerker();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Beheerder',
            'bewerker' => 'Bewerker',
            default => 'Medewerker',
        };
    }

    public function assignedCodes(): HasMany
    {
        return $this->hasMany(Code::class, 'assigned_to');
    }

    public function assignedCode(): HasOne
    {
        return $this->hasOne(Code::class, 'assigned_to')->where('used', false);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }
}
