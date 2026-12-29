<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Student;
use App\Services\DigisensiPortal;
use Illuminate\Validation\ValidationException;

trait ResolvesPortalAccount
{
    /**
     * ID akun portal milik siswa yang dipilih di formulir admin.
     *
     * @throws ValidationException
     */
    private function portalAccountId(Student $student): int
    {
        return app(DigisensiPortal::class)->accountIdForStudent($student)
            ?? throw ValidationException::withMessages([
                'user_id' => 'Data belum disimpan: siswa ini tidak punya akun portal. Periksa NISN-nya di data siswa.',
            ]);
    }
}
