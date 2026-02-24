<?php

namespace App\Models;

use App\Enums\TableStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Table extends Model
{
    protected $fillable = [
        'number',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => TableStatusEnum::class,
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function activeOrder(): HasOne
    {
        return $this->hasOne(Order::class)->where('status', 'open');
    }
}
