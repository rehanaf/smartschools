<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolHour extends Model
{
    public const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public const TYPES = ['siswa' => 'Siswa', 'guru' => 'Guru', 'staff' => 'Tenaga Kependidikan'];

    protected $fillable = [
        'day',
        'type',
        'check_in',
        'late_after',
        'check_out',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    /**
     * Tanpa batas terlambat, jam masuk yang menjadi batasnya.
     */
    public function isLate(string $time): bool
    {
        $limit = $this->late_after ?? $this->check_in;

        return $limit !== null && $time > $limit;
    }

    public function shortTime(?string $value): string
    {
        return $value ? substr($value, 0, 5) : '';
    }
}
