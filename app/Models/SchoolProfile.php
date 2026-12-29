<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolProfile extends Model
{
    protected $fillable = [
        'name',
        'npsn',
        'ministry',
        'address',
        'village',
        'district',
        'city',
        'province',
        'phone',
        'email',
        'website',
        'headmaster_name',
        'headmaster_nip',
        'timezone',
        'motto',
        'logo',
        'favicon',
        'letterhead',
        'signature',
        'stamp',
    ];

    /**
     * Profil sekolah adalah data tunggal (satu baris).
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'name' => 'SMAN 7 Cirebon',
                'timezone' => 'Asia/Jakarta',
            ]
        );
    }

    public static function faviconUrl(): ?string
    {
        try {
            return static::current()->imageUrl('favicon');
        } catch (\Throwable) {
            return null;
        }
    }

    public function imageUrl(string $field): ?string
    {
        $file = $this->getAttribute($field);

        if (! is_string($file) || trim($file) === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $file)) {
            return $file;
        }

        return asset('sw-content/'.ltrim($file, '/'));
    }

    public function addressLine(): string
    {
        return collect([$this->address, $this->village, $this->district, $this->city, $this->province])
            ->filter(fn ($part) => filled($part))
            ->implode(', ');
    }
}
