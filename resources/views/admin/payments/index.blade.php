@extends('admin.layout')

@section('title', 'Manajemen Pembayaran')
@section('subtitle', 'Pencatatan dan riwayat pembayaran siswa.')

@section('actions')
    <a class="btn" href="{{ route('admin.payments.tuition.index') }}">⚙ Master Tagihan</a>
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <h2>Catat Pembayaran Baru</h2>
        </div>

        <form method="post" action="{{ route('admin.payments.store') }}" class="form-grid">
            @csrf
            <div class="field">
                <label>Siswa</label>
                <select name="user_id" required class="select">
                    <option value="">-- Pilih Siswa --</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->full_name }} (NISN: {{ $student->nisn ?? '-' }}, Kelas: {{ $student->schoolClass?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Jenis Tagihan</label>
                <select name="master_spp_id" required class="select">
                    <option value="">-- Pilih Tagihan --</option>
                    @foreach ($tuitionFees as $tf)
                        <option value="{{ $tf->master_spp_id }}">{{ $tf->tahun_ajaran }} - {{ $tf->nama_tagihan }} (Rp {{ number_format($tf->nominal, 0, ',', '.') }})</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Bulan Ke- (Opsional)</label>
                <input type="number" name="bulan" min="1" max="12" value="{{ old('bulan') }}" placeholder="Contoh: 7 (Juli)">
            </div>

            <div class="field">
                <label>Kelas</label>
                <input type="text" name="kelas" value="{{ old('kelas') }}" maxlength="50" placeholder="Contoh: X-IPA-1">
            </div>

            <div class="field">
                <label>Nominal Pembayaran (Rp)</label>
                <input type="number" name="nominal" required min="0" value="{{ old('nominal') }}" placeholder="Contoh: 250000">
            </div>

            <div class="field">
                <label>Tanggal</label>
                <input type="date" name="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}">
            </div>

            <div class="field">
                <label>Status</label>
                <input type="text" name="status" required value="{{ old('status', 'Lunas') }}" maxlength="50">
            </div>

            <div class="field full">
                <button type="submit" class="btn primary">Simpan Pembayaran</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Riwayat Pembayaran</h2>
            <form method="get" class="search-form">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama siswa / NISN..." aria-label="Cari">
                @if($search !== '')
                    <a href="{{ route('admin.payments.index') }}" class="btn">Reset</a>
                @endif
            </form>
            @include('admin.partials.export')
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Siswa</th>
                        <th>NISN</th>
                        <th>Kelas</th>
                        <th>Tagihan</th>
                        <th>Bulan</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="mono">{{ $payment->tanggal?->format('Y-m-d') }}</td>
                            <td class="strong">{{ $payment->student?->full_name ?? 'Siswa #'.$payment->user_id }}</td>
                            <td class="mono">{{ $payment->student?->nisn ?? '—' }}</td>
                            <td>{{ $payment->kelas ?? $payment->student?->schoolClass?->name ?? '—' }}</td>
                            <td>{{ $payment->tuitionFee?->nama_tagihan ?? 'Tagihan' }} ({{ $payment->tuitionFee?->tahun_ajaran }})</td>
                            <td>{{ $payment->bulan ? 'Bulan ke-'.$payment->bulan : '—' }}</td>
                            <td class="mono">Rp {{ number_format($payment->nominal ?? 0, 0, ',', '.') }}</td>
                            <td><span class="badge ok">{{ $payment->status ?? 'Lunas' }}</span></td>
                            <td class="actions-col">
                                <button type="submit" form="del-payment-{{ $payment->pembayaran_id }}" class="link danger-link"
                                        onclick="return confirm('Hapus data pembayaran ini?')">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="9">Belum ada data pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $payments->links('admin.partials.pagination') }}

        @foreach ($payments as $payment)
            <form id="del-payment-{{ $payment->pembayaran_id }}" method="post" action="{{ route('admin.payments.destroy', $payment) }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </section>
@endsection
