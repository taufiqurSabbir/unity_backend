<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'password',
        'avatar',
        'is_active',
        'joined_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'joined_at' => 'date',
        ];
    }

    // Groups this user belongs to
    public function groups()
    {
        return $this->belongsToMany(Group::class , 'group_member')
            ->withPivot('status', 'joined_at')
            ->withTimestamps();
    }

    // Manager tenures
    public function managerTenures()
    {
        return $this->hasMany(ManagerTenure::class);
    }

    // Payments made by this user
    public function payments()
    {
        return $this->hasMany(MonthlyPayment::class);
    }

    // Is this user currently a manager of any group?
    public function isActiveManager(): bool
    {
        return $this->managerTenures()->where('is_active', true)->exists();
    }

    // Get active manager tenure
    public function activeManagerTenure()
    {
        return $this->managerTenures()->where('is_active', true)->first();
    }
}
