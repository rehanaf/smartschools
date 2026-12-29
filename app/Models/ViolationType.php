<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViolationType extends Model
{
    protected $table = 'violation_types';
    protected $primaryKey = 'bentuk_pelanggaran_id';
    public $timestamps = false;

    protected $fillable = [
        'kategori_pelanggaran_id',
        'violation_types',
        'bobot',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'integer',
        ];
    }
}
