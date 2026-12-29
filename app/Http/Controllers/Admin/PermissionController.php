<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Concerns\ResolvesPortalAccount;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeePermission;
use App\Models\Student;
use App\Models\StudentPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PermissionController extends Controller
{
    use ExportsTables, ResolvesPortalAccount;

    public function studentIndex(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $permissions = $this->studentQuery($request)->orderByDesc('tanggal')->orderByDesc('izin_id')->paginate(25)->withQueryString();
        $students = Student::orderBy('full_name')->get(['id', 'full_name', 'nisn']);
        $exportRoute = 'admin.permissions.student.export';

        return view('admin.permissions.student-index', compact('permissions', 'students', 'search', 'exportRoute'));
    }

    public function studentExport(Request $request)
    {
        $permissions = $this->studentQuery($request)->orderByDesc('tanggal')->orderByDesc('izin_id')->get();

        $rows = $permissions->map(fn (StudentPermission $p) => [
            $p->date?->format('Y-m-d') ?? $p->tanggal?->format('Y-m-d') ?? '',
            $p->nama_lengkap ?? $p->student?->full_name ?? '—',
            $p->student?->schoolClass?->name ?? '—',
            $p->alasan,
            ($p->tanggal?->format('Y-m-d') ?? '—').' s.d '.($p->tanggal_selesai?->format('Y-m-d') ?? '—'),
            $p->keterangan ?: '—',
            match ($p->status) {
                'Y' => 'Disetujui',
                'PENDING' => 'Pending',
                'N' => 'Ditolak',
                default => (string) $p->status,
            },
        ]);

        return $this->exportTable(
            $request,
            'Izin & Sakit Siswa',
            ['Tanggal Pengajuan', 'Siswa', 'Kelas', 'Alasan', 'Durasi', 'Keterangan', 'Status'],
            $rows,
            [
                $request->filled('q') ? 'Cari: '.$request->query('q') : null,
                $request->filled('status') ? 'Status: '.$request->query('status') : null,
            ],
            'izin-siswa'
        );
    }

    private function studentQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $query = StudentPermission::with('student.schoolClass');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('nama_lengkap', 'like', $like)
                    ->orWhere('alasan', 'like', $like)
                    ->orWhere('keterangan', 'like', $like);
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return $query;
    }

    public function studentStore(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:students,id'],
            'tanggal' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal'],
            'alasan' => ['required', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'in:PENDING,Y,N'],
        ]);

        $student = Student::findOrFail($data['user_id']);

        StudentPermission::create([
            'user_id' => $this->portalAccountId($student),
            'nama_lengkap' => $student->full_name,
            'tanggal' => $data['tanggal'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'alasan' => $data['alasan'],
            'keterangan' => $data['keterangan'] ?? '',
            'time' => now()->format('H:i:s'),
            'date' => now()->format('Y-m-d'),
            'status' => $data['status'],
        ]);

        return back()->with('status', 'Pengajuan izin siswa berhasil dicatat.');
    }

    public function studentUpdateStatus(Request $request, StudentPermission $studentPermission)
    {
        $data = $request->validate([
            'status' => ['required', 'in:PENDING,Y,N'],
        ]);

        $studentPermission->update(['status' => $data['status']]);

        return back()->with('status', 'Status izin siswa diperbarui.');
    }

    public function studentDestroy(StudentPermission $studentPermission)
    {
        $studentPermission->delete();

        return back()->with('status', 'Data izin siswa dihapus.');
    }

    public function studentAttachment(StudentPermission $studentPermission): StreamedResponse
    {
        return $this->attachment($studentPermission);
    }

    public function employeeAttachment(EmployeePermission $employeePermission): StreamedResponse
    {
        return $this->attachment($employeePermission);
    }

    private function attachment(StudentPermission|EmployeePermission $permission): StreamedResponse
    {
        $path = $permission->attachmentPath();

        abort_if($path === null, 404);

        return Storage::disk($permission::ATTACHMENT_DISK)->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function employeeIndex(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $permissions = $this->employeeQuery($request)->orderByDesc('tanggal')->orderByDesc('izin_id')->paginate(25)->withQueryString();
        $employees = Employee::orderBy('nama_lengkap')->get(['pegawai_id as id', 'nama_lengkap as full_name', 'nip']);
        $exportRoute = 'admin.permissions.employee.export';

        return view('admin.permissions.employee-index', compact('permissions', 'employees', 'search', 'exportRoute'));
    }

    public function employeeExport(Request $request)
    {
        $permissions = $this->employeeQuery($request)->orderByDesc('tanggal')->orderByDesc('izin_id')->get();

        $rows = $permissions->map(fn (EmployeePermission $p) => [
            $p->date?->format('Y-m-d') ?? $p->tanggal?->format('Y-m-d') ?? '',
            $p->nama_lengkap ?? $p->employee?->nama_lengkap ?? '—',
            $p->alasan,
            ($p->tanggal?->format('Y-m-d') ?? '—').' s.d '.($p->tanggal_selesai?->format('Y-m-d') ?? '—'),
            $p->keterangan ?: '—',
            match ($p->status) {
                'Y' => 'Disetujui',
                'PENDING' => 'Pending',
                'N' => 'Ditolak',
                default => (string) $p->status,
            },
        ]);

        return $this->exportTable(
            $request,
            'Izin & Sakit Pegawai',
            ['Tanggal Pengajuan', 'Pegawai', 'Alasan', 'Durasi', 'Keterangan', 'Status'],
            $rows,
            [
                $request->filled('q') ? 'Cari: '.$request->query('q') : null,
                $request->filled('status') ? 'Status: '.$request->query('status') : null,
            ],
            'izin-pegawai'
        );
    }

    private function employeeQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $query = EmployeePermission::with('employee');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('nama_lengkap', 'like', $like)
                    ->orWhere('alasan', 'like', $like)
                    ->orWhere('keterangan', 'like', $like);
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return $query;
    }

    public function employeeStore(Request $request)
    {
        $data = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,pegawai_id'],
            'tanggal' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal'],
            'alasan' => ['required', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'in:PENDING,Y,N'],
        ]);

        $employee = Employee::findOrFail($data['pegawai_id']);

        EmployeePermission::create([
            'pegawai_id' => $employee->pegawai_id,
            'nama_lengkap' => $employee->nama_lengkap,
            'tanggal' => $data['tanggal'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'alasan' => $data['alasan'],
            'keterangan' => $data['keterangan'] ?? '',
            'time' => now()->format('H:i:s'),
            'date' => now()->format('Y-m-d'),
            'status' => $data['status'],
        ]);

        return back()->with('status', 'Pengajuan izin pegawai berhasil dicatat.');
    }

    public function employeeUpdateStatus(Request $request, EmployeePermission $employeePermission)
    {
        $data = $request->validate([
            'status' => ['required', 'in:PENDING,Y,N'],
        ]);

        $employeePermission->update(['status' => $data['status']]);

        return back()->with('status', 'Status izin pegawai diperbarui.');
    }

    public function employeeDestroy(EmployeePermission $employeePermission)
    {
        $employeePermission->delete();

        return back()->with('status', 'Data izin pegawai dihapus.');
    }
}
