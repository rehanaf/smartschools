<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortalStudent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToPortalStudent;

    protected $table = 'payments';

    protected $primaryKey = 'pembayaran_id';

    public $timestamps = false;

    protected $fillable = [
        'master_spp_id',
        'admin_id',
        'user_id',
        'kelas',
        'bulan',
        'nominal',
        'tanggal',
        'time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'integer',
        ];
    }

    public function tuitionFee(): BelongsTo
    {
        return $this->belongsTo(TuitionFee::class, 'master_spp_id', 'master_spp_id');
    }
}
