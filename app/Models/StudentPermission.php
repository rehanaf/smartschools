<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortalStudent;
use App\Models\Concerns\HasPermissionRequest;
use Illuminate\Database\Eloquent\Model;

class StudentPermission extends Model
{
    use BelongsToPortalStudent, HasPermissionRequest;

    protected $table = 'student_permissions';

    protected $primaryKey = 'izin_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nama_lengkap',
        'tanggal',
        'tanggal_selesai',
        'files',
        'alasan',
        'keterangan',
        'time',
        'date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_selesai' => 'date',
            'date' => 'date',
        ];
    }
}
