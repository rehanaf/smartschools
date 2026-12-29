<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Concerns\ResolvesPortalAccount;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use App\Models\TuitionFee;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ExportsTables, ResolvesPortalAccount;

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $payments = $this->filteredQuery($request)->orderByDesc('tanggal')->orderByDesc('pembayaran_id')->paginate(25)->withQueryString();
        $tuitionFees = TuitionFee::where('status', 'Y')->get();
        $students = Student::with('schoolClass')->orderBy('full_name')->get(['id', 'full_name', 'nisn', 'class_id']);
        $exportRoute = 'admin.payments.export';

        return view('admin.payments.index', compact('payments', 'tuitionFees', 'students', 'search', 'exportRoute'));
    }

    public function export(Request $request)
    {
        $payments = $this->filteredQuery($request)->orderByDesc('tanggal')->orderByDesc('pembayaran_id')->get();

        $rows = $payments->map(fn (Payment $payment) => [
            $payment->tanggal?->format('Y-m-d') ?? '',
            $payment->student?->full_name ?? 'Siswa #'.$payment->user_id,
            $payment->student?->nisn ?? '—',
            $payment->kelas ?? $payment->student?->schoolClass?->name ?? '—',
            ($payment->tuitionFee?->nama_tagihan ?? 'Tagihan').' ('.($payment->tuitionFee?->tahun_ajaran ?? '—').')',
            $payment->bulan ? 'Bulan ke-'.$payment->bulan : '—',
            $payment->nominal ?? 0,
            $payment->status ?? 'Lunas',
        ]);

        return $this->exportTable(
            $request,
            'Riwayat Pembayaran',
            ['Tanggal', 'Siswa', 'NISN', 'Kelas', 'Tagihan', 'Bulan', 'Nominal (Rp)', 'Status'],
            $rows,
            [$request->filled('q') ? 'Cari: '.$request->query('q') : null],
            'riwayat-pembayaran'
        );
    }

    private function filteredQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $query = Payment::with(['tuitionFee', 'student.schoolClass']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('kelas', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhereHas('student', function ($sq) use ($like) {
                        $sq->where('full_name', 'like', $like)
                            ->orWhere('nisn', 'like', $like);
                    });
            });
        }

        return $query;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'master_spp_id' => ['required', 'exists:tuition_fees,master_spp_id'],
            'user_id' => ['required', 'exists:students,id'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'nominal' => ['required', 'integer', 'min:0'],
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'string', 'max:50'],
        ]);

        $student = Student::with('schoolClass')->findOrFail($data['user_id']);
        $data['user_id'] = $this->portalAccountId($student);
        $data['kelas'] ??= $student->schoolClass?->name;
        $data['admin_id'] = auth()->id() ?? 1;
        $data['time'] = now()->format('H:i:s');

        Payment::create($data);

        return back()->with('status', 'Pembayaran berhasil dicatat.');
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();

        return back()->with('status', 'Data pembayaran dihapus.');
    }

    public function tuitionIndex()
    {
        $tuitionFees = TuitionFee::orderByDesc('tahun_ajaran')->orderBy('nama_tagihan')->paginate(20);
        $exportRoute = 'admin.payments.tuition.export';

        return view('admin.payments.tuition-index', compact('tuitionFees', 'exportRoute'));
    }

    public function tuitionExport(Request $request)
    {
        $fees = TuitionFee::orderByDesc('tahun_ajaran')->orderBy('nama_tagihan')->get();

        $rows = $fees->map(fn (TuitionFee $fee) => [
            $fee->master_spp_id,
            $fee->tahun_ajaran,
            $fee->nama_tagihan,
            $fee->nominal,
            $fee->status === 'Y' ? 'Aktif' : 'Nonaktif',
        ]);

        return $this->exportTable(
            $request,
            'Master Tagihan',
            ['ID', 'Tahun Ajaran', 'Nama Tagihan', 'Nominal (Rp)', 'Status'],
            $rows,
            [],
            'master-tagihan'
        );
    }

    public function tuitionStore(Request $request)
    {
        $data = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:50'],
            'nama_tagihan' => ['required', 'string', 'max:50'],
            'nominal' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:Y,N'],
        ]);

        TuitionFee::create($data);

        return back()->with('status', 'Master tagihan berhasil ditambahkan.');
    }

    public function tuitionDestroy(TuitionFee $tuitionFee)
    {
        $tuitionFee->delete();

        return back()->with('status', 'Master tagihan dihapus.');
    }
}
