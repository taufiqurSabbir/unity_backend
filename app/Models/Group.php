<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'monthly_amount',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'monthly_amount' => 'decimal:2',
        ];
    }

    // Creator
    public function creator()
    {
        return $this->belongsTo(User::class , 'created_by');
    }

    // Members
    public function members()
    {
        return $this->belongsToMany(User::class , 'group_member')
            ->withPivot('status', 'joined_at')
            ->withTimestamps();
    }

    // Active members
    public function activeMembers()
    {
        return $this->members()->wherePivot('status', 'active');
    }

    // Manager tenures
    public function managerTenures()
    {
        return $this->hasMany(ManagerTenure::class);
    }

    // Current active manager tenure
    public function activeManagerTenure()
    {
        return $this->hasOne(ManagerTenure::class)->where('is_active', true);
    }

    // Monthly payments
    public function monthlyPayments()
    {
        return $this->hasMany(MonthlyPayment::class);
    }

    // Projects
    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    // Transactions
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // Calculate total savings
    public function totalSavings(): float
    {
        return $this->monthlyPayments()->where('status', 'paid')->sum('amount');
    }

    // Calculate total investment
    public function totalInvestment(): float
    {
        return $this->projects()->sum('investment_amount');
    }

    // Calculate total profit
    public function totalProfit(): float
    {
        return $this->projects()->where('status', 'completed')->sum('profit_amount');
    }
}
