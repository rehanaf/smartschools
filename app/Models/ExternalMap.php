<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ExternalMap extends Model
{
    protected $fillable = [
        'source_id',
        'entity',
        'external_id',
        'local_type',
        'local_id',
        'meta',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function local(): MorphTo
    {
        return $this->morphTo('local', 'local_type', 'local_id');
    }
}
