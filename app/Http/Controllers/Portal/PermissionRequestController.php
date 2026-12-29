<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\EmployeePermission;
use App\Models\StudentPermission;
use App\Services\DigisensiPortal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PermissionRequestController extends Controller
{
    private const STUDENT_REASONS = ['Sakit' => 'Sakit', 'Izin' => 'Izin', 'Dispen' => 'Dispensasi'];

    private const EMPLOYEE_REASONS = ['Sakit' => 'Sakit', 'Izin' => 'Izin', 'Cuti' => 'Cuti', 'Dinas Luar' => 'Dinas Luar'];

    private const DAYS_BACK = 7;

    private const MONTHS_AHEAD = 6;

    public function __construct(private readonly DigisensiPortal $portal) {}

    public function create(Request $request): View|RedirectResponse
    {
        $auth = $request->session()->get('portal.user');
        $person = $this->portal->personForAccount($auth);

        if (! $person) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.izin-baru', [
            'auth' => $auth,
            'person' => $person,
            'schoolName' => $this->portal->schoolName(),
            'reasons' => $this->reasons($auth['role']),
            'earliest' => $this->earliestDate(),
            'latest' => $this->latestDate(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $auth = $request->session()->get('portal.user');
        $person = $this->portal->personForAccount($auth);

        if (! $person) {
            return redirect()->route('portal.dashboard');
        }

        $data = $request->validate([
            'alasan' => ['required', Rule::in(array_keys($this->reasons($auth['role'])))],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->earliestDate()],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal', 'before_or_equal:'.$this->latestDate()],
            'keterangan' => ['required', 'string', 'max:150'],
            'surat' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ], [
            'alasan.*' => 'Pilih jenis izin.',
            'tanggal.after_or_equal' => 'Tanggal mulai paling lama '.self::DAYS_BACK.' hari yang lalu.',
            'tanggal.*' => 'Isi tanggal mulai.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'tanggal_selesai.before_or_equal' => 'Tanggal selesai paling jauh '.self::MONTHS_AHEAD.' bulan dari sekarang.',
            'tanggal_selesai.*' => 'Isi tanggal selesai.',
            'keterangan.max' => 'Keterangan paling panjang 150 huruf.',
            'keterangan.*' => 'Isi keterangan singkat.',
            'surat.mimes' => 'Surat harus berupa foto (JPG, PNG, WebP) atau PDF.',
            'surat.*' => 'Ukuran surat paling besar 2 MB.',
        ]);

        [$model, $key] = $auth['role'] === 'guru'
            ? [EmployeePermission::class, 'pegawai_id']
            : [StudentPermission::class, 'user_id'];

        if ($model::query()->where($key, $person['id'])->overlapping($data['tanggal'], $data['tanggal_selesai'])->exists()) {
            throw ValidationException::withMessages([
                'tanggal' => 'Sudah ada izin yang diajukan atau disetujui pada tanggal ini.',
            ]);
        }

        $attachment = null;

        if ($request->hasFile('surat')) {
            $path = $request->file('surat')->store($model::ATTACHMENT_FOLDER, $model::ATTACHMENT_DISK);

            if (! $path) {
                throw ValidationException::withMessages(['surat' => 'Surat gagal disimpan. Coba kirim lagi.']);
            }

            $attachment = basename($path);
        }

        $model::create([
            $key => $person['id'],
            'nama_lengkap' => mb_substr($person['name'], 0, 80),
            'tanggal' => $data['tanggal'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'files' => $attachment,
            'alasan' => $data['alasan'],
            'keterangan' => $data['keterangan'],
            'time' => now()->format('H:i:s'),
            'date' => now()->toDateString(),
            'status' => 'PENDING',
        ]);

        return redirect()->route('portal.izin')->with('status', 'Pengajuan terkirim. Tunggu persetujuan admin sekolah.');
    }

    /**
     * @return array<string, string>
     */
    private function reasons(string $role): array
    {
        return $role === 'guru' ? self::EMPLOYEE_REASONS : self::STUDENT_REASONS;
    }

    private function earliestDate(): string
    {
        return today()->subDays(self::DAYS_BACK)->toDateString();
    }

    private function latestDate(): string
    {
        return today()->addMonths(self::MONTHS_AHEAD)->toDateString();
    }
}
