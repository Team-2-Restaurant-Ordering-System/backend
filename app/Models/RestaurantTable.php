<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RestaurantTable extends Model
{
    use HasFactory;

    protected $fillable = [
        'table_number',
        'name',
        'zone',
        'shape',
        'qr_token',
        'capacity',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    public function diningSessions(): HasMany
    {
        return $this->hasMany(DiningSession::class, 'table_id');
    }

    public function activeSession(): HasOne
    {
        return $this->hasOne(DiningSession::class, 'table_id')
            ->whereIn('status', ['active', 'ordering', 'dining', 'bill_requested'])
            ->latestOfMany();
    }
}
