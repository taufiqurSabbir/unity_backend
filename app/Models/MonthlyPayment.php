<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'user_id',
        'manager_tenure_id',
        'type',
        'amount',
        'month',
        'status',
        'paid_at',
        'collected_by',
        'notes',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'month' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    // Group
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    // Member who pays
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Tenure
    public function managerTenure()
    {
        return $this->belongsTo(ManagerTenure::class);
    }

    // Manager who collected
    public function collector()
    {
        return $this->belongsTo(User::class , 'collected_by');
    }

    // Scopes
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeForMonth($query, $month)
    {
        return $query->whereMonth('month', $month->month)
            ->whereYear('month', $month->year);
    }
}
