<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fine extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'user_id',
        'fine_rule_id',
        'amount',
        'reason',
        'status',
        'paid_at',
        'collected_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fineRule()
    {
        return $this->belongsTo(FineRule::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class , 'collected_by');
    }
}
