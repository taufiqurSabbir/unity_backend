<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FineRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'missed_payments_threshold',
        'fine_amount',
        'description',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'fine_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class , 'created_by');
    }
}
