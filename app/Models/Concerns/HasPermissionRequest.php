<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

trait HasPermissionRequest
{
    public const ATTACHMENT_DISK = 'local';

    public const ATTACHMENT_FOLDER = 'izin';

    protected static function bootHasPermissionRequest(): void
    {
        static::deleted(function (self $permission): void {
            if ($path = $permission->attachmentPath()) {
                Storage::disk(self::ATTACHMENT_DISK)->delete($path);
            }
        });
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', 'PENDING');
    }

    /**
     * Izin yang belum ditolak dan bertabrakan dengan rentang tanggal ini.
     */
    #[Scope]
    protected function overlapping(Builder $query, string $start, string $end): void
    {
        $query->where('status', '!=', 'N')
            ->whereDate('tanggal', '<=', $end)
            ->whereDate('tanggal_selesai', '>=', $start);
    }

    /**
     * Data dari aplikasi lama menyimpan nama berkas yang tidak ada di server ini, jadi keberadaannya selalu dicek.
     */
    public function attachmentPath(): ?string
    {
        if (blank($this->files)) {
            return null;
        }

        $path = self::ATTACHMENT_FOLDER.'/'.basename($this->files);

        return Storage::disk(self::ATTACHMENT_DISK)->exists($path) ? $path : null;
    }
}
