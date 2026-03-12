<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'manager_tenure_id',
        'title',
        'description',
        'type',
        'investment_amount',
        'profit_amount',
        'status',
        'start_date',
        'end_date',
    ];

    protected function casts(): array
    {
        return [
            'investment_amount' => 'decimal:2',
            'profit_amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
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

    // Expenses
    public function expenses()
    {
        return $this->hasMany(ProjectExpense::class);
    }

    // Total expenses
    public function totalExpenses(): float
    {
        return $this->expenses()->sum('amount');
    }

    // Net profit
    public function netProfit(): float
    {
        return $this->profit_amount - $this->investment_amount - $this->totalExpenses();
    }

    // Status types
    const STATUS_PLANNED = 'planned';
    const STATUS_ACTIVE = 'active';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Type constants
    const TYPE_LAND_PURCHASE = 'land_purchase';
    const TYPE_LAND_RENT = 'land_rent';
    const TYPE_CROP = 'crop';
    const TYPE_OTHER = 'other';
}
