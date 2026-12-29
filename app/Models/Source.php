<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'base_url',
        'is_active',
        'config',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    public function externalMaps(): HasMany
    {
        return $this->hasMany(ExternalMap::class);
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }
}
