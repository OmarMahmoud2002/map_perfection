<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Zone extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'map_id',
        'name',
        'type',
        'description',
        'polygon_json',
        'sort_order',
        'color',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'polygon_json' => 'array',
    ];

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }
}
