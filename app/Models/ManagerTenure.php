<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManagerTenure extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'user_id',
        'start_date',
        'end_date',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    // Group
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    // Manager (User)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Payments collected during this tenure
    public function payments()
    {
        return $this->hasMany(MonthlyPayment::class);
    }

    // Projects during this tenure
    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    // Transactions during this tenure
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // Total collected during this tenure
    public function totalCollected(): float
    {
        return $this->payments()->where('status', 'paid')->sum('amount');
    }

    // Total invested during this tenure
    public function totalInvested(): float
    {
        return $this->projects()->sum('investment_amount');
    }

    // Total profit during this tenure
    public function totalProfit(): float
    {
        return $this->projects()->where('status', 'completed')->sum('profit_amount');
    }

    // Total expenses during this tenure
    public function totalExpenses(): float
    {
        return $this->transactions()->where('type', 'expense')->sum('amount');
    }

    // Total income during this tenure
    public function totalIncome(): float
    {
        return $this->transactions()->where('type', 'income')->sum('amount');
    }

    // Scope: active tenures
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
