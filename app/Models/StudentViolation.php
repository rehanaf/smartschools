<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortalStudent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentViolation extends Model
{
    use BelongsToPortalStudent;

    protected $table = 'student_violations';

    protected $primaryKey = 'pelanggaran_id';

    public $timestamps = false;

    protected $fillable = [
        'pegawai_id',
        'kelas',
        'user_id',
        'jenis_pelanggaran',
        'violation_types',
        'bobot',
        'tanggal',
        'time',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'bobot' => 'integer',
        ];
    }

    public function violationType(): BelongsTo
    {
        return $this->belongsTo(ViolationType::class, 'jenis_pelanggaran', 'bentuk_pelanggaran_id');
    }
}
