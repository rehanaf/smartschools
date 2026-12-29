<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TuitionFee extends Model
{
    protected $table = 'tuition_fees';
    protected $primaryKey = 'master_spp_id';
    public $timestamps = false;

    protected $fillable = [
        'tahun_ajaran',
        'nama_tagihan',
        'nominal',
        'status',
    ];
}
