@extends('admin.layout')

@section('title', 'Master Tagihan')
@section('subtitle', 'Pengaturan jenis tagihan dan nominal per tahun ajaran.')

@section('actions')
    <a class="btn" href="{{ route('admin.payments.index') }}">← Kembali ke Riwayat Pembayaran</a>
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <h2>Tambah Master Tagihan</h2>
        </div>

        <form method="post" action="{{ route('admin.payments.tuition.store') }}" class="toolbar">
            @csrf
            <input type="text" name="tahun_ajaran" value="{{ old('tahun_ajaran', '2026/2027') }}" required placeholder="Tahun Ajaran (mis: 2026/2027)" style="max-width: 180px;">
            <input type="text" name="nama_tagihan" value="{{ old('nama_tagihan') }}" required placeholder="Nama Tagihan (mis: Juli 2026)" style="min-width: 220px;">
            <input type="number" name="nominal" value="{{ old('nominal') }}" required min="0" placeholder="Nominal (Rp)" style="max-width: 160px;">
            <select name="status" required class="select" style="max-width: 120px;">
                <option value="Y">Aktif (Y)</option>
                <option value="N">Nonaktif (N)</option>
            </select>
            <button type="submit" class="btn primary">Tambah</button>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Daftar Master Tagihan</h2>
            <div class="toolbar">
                <span class="muted small">{{ number_format($tuitionFees->total(), 0, ',', '.') }} data</span>
                @include('admin.partials.export')
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tahun Ajaran</th>
                        <th>Nama Tagihan</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tuitionFees as $tf)
                        <tr>
                            <td class="mono">{{ $tf->master_spp_id }}</td>
                            <td class="strong">{{ $tf->tahun_ajaran }}</td>
                            <td>{{ $tf->nama_tagihan }}</td>
                            <td class="mono">Rp {{ number_format($tf->nominal, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $tf->status === 'Y' ? 'ok' : 'gray' }}">
                                    {{ $tf->status === 'Y' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="actions-col">
                                <button type="submit" form="del-tf-{{ $tf->master_spp_id }}" class="link danger-link"
                                        onclick="return confirm('Hapus master tagihan ini?')">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="6">Belum ada master tagihan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $tuitionFees->links('admin.partials.pagination') }}

        @foreach ($tuitionFees as $tf)
            <form id="del-tf-{{ $tf->master_spp_id }}" method="post" action="{{ route('admin.payments.tuition.destroy', $tf) }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </section>
@endsection
