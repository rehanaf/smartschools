<?php

namespace App\Models\Concerns;

use App\Models\ExternalMap;
use App\Models\Student;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

trait BelongsToPortalStudent
{
    /**
     * user_id berisi ID akun portal (user.user_id), bukan students.id, jadi dicari lewat peta sinkronisasi.
     */
    public function student(): HasOneThrough
    {
        return $this->hasOneThrough(Student::class, ExternalMap::class, 'external_id', 'id', 'user_id', 'local_id')
            ->where('external_maps.entity', 'user')
            ->where('external_maps.local_type', Student::class);
    }
}
