<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'manager_tenure_id',
        'type',
        'category',
        'amount',
        'description',
        'date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'datetime',
        ];
    }

    // Group
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    // Tenure
    public function managerTenure()
    {
        return $this->belongsTo(ManagerTenure::class);
    }

    // Creator
    public function creator()
    {
        return $this->belongsTo(User::class , 'created_by');
    }

    // Scopes
    public function scopeIncome($query)
    {
        return $query->where('type', 'income');
    }

    public function scopeExpense($query)
    {
        return $query->where('type', 'expense');
    }

    // Type constants
    const TYPE_INCOME = 'income';
    const TYPE_EXPENSE = 'expense';
}
