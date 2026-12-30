<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id', 'branch_id', 'name', 'email', 'phone',
        'password', 'avatar', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    public function hasRole(string|array $roles): bool
    {
        $slug = $this->role?->slug;
        if (!$slug) {
            return false;
        }
        return is_array($roles) ? in_array($slug, $roles, true) : $slug === $roles;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isStaff(): bool
    {
        return $this->hasRole(['super_admin', 'manager', 'rental_officer', 'accountant']);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole('customer');
    }

    public function isDriver(): bool
    {
        return $this->hasRole('driver');
    }

    public function hasPermission(string $permission): bool
    {
        if (!$this->role) {
            return false;
        }
        if ($this->role->slug === 'super_admin') {
            return true;
        }
        if ($this->relationLoaded('role') && $this->role->relationLoaded('permissions')) {
            return $this->role->permissions->contains('slug', $permission);
        }
        return $this->role->permissions()->where('slug', $permission)->exists();
    }

    public function canAccessBranch(?int $branchId): bool
    {
        if ($this->isSuperAdmin() || !$this->branch_id) {
            return true;
        }
        return (int) $this->branch_id === (int) $branchId;
    }
}
