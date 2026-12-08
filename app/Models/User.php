<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use App\Notifications\VerifyEmailQueued;
use App\Traits\HasRoles;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasRoles, MustVerifyEmailTrait, Notifiable, SoftDeletes;
    // pengecekan role ada di trait HasRoles

    protected $fillable = [
        'vendor_id',
        'name',
        'email',
        'password',
        'phone',
        'address',
        'nik',
        'role',
        'is_active',
        'cart',
        'avatar_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'nik',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'nik' => SafeEncrypted::class,
            'password' => 'hashed',
            'is_active' => 'boolean',
            'cart' => 'array',
        ];
    }

    /**
     * Kirim notifikasi verifikasi email via queue agar tidak memblokir HTTP response.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailQueued);
    }

    public function isActive(): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function rentalsAsCustomer(): HasMany
    {
        return $this->hasMany(Rental::class, 'user_id');
    }

    public function rentalsCreated(): HasMany
    {
        return $this->hasMany(Rental::class, 'created_by');
    }

    public function paymentsReceived(): HasMany
    {
        return $this->hasMany(Payment::class, 'received_by');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class, 'user_id');
    }

    public function defaultAddress(): ?CustomerAddress
    {
        return $this->addresses()->where('is_default', true)->first()
            ?? $this->addresses()->latest('id')->first();
    }

    /**
     * Get initials from user's name (e.g. "John Doe" -> "JD", "Admin" -> "A")
     */
    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach ($words as $word) {
            if ($word !== '') {
                $initials .= mb_substr($word, 0, 1);
            }
            if (mb_strlen($initials) >= 2) {
                break;
            }
        }

        return mb_strtoupper($initials ?: 'U');
    }
}
