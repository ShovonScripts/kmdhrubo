<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsSalt extends Model
{
    protected $primaryKey = 'date';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'date',
        'salt',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'salt' => 'encrypted',
            'created_at' => 'datetime',
        ];
    }
}
