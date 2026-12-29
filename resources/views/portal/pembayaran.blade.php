@extends('portal.page')

@section('title', 'Pembayaran')

@section('content')
    <ul class="bg-white divide-y divide-slate-100 border-b border-slate-100">
        @forelse ($payments as $payment)
            @php
                $month = $payment->bulan ? \Illuminate\Support\Carbon::create(2000, $payment->bulan)->translatedFormat('F') : null;
                $paid = in_array(mb_strtolower((string) $payment->status), ['lunas', 'berhasil'], true);
            @endphp
            <li class="px-4 sm:px-6 py-3.5 flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-teal-500 text-white flex items-center justify-center shrink-0">
                    <x-portal.icon name="credit-card" weight="fill" class="text-lg" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold">{{ trim(($payment->tuitionFee?->nama_tagihan ?? 'Tagihan').' '.$month) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Dibayar {{ $payment->tanggal?->translatedFormat('j F Y') ?? '—' }}</p>
                    @if ($payment->tuitionFee?->tahun_ajaran)
                        <p class="text-xs text-slate-500">Tahun ajaran {{ $payment->tuitionFee->tahun_ajaran }}</p>
                    @endif
                </div>
                <div class="shrink-0 text-right">
                    <p class="text-sm font-bold tabular-nums">Rp{{ number_format((int) $payment->nominal, 0, ',', '.') }}</p>
                    @if ($payment->status)
                        <p class="text-xs mt-0.5 {{ $paid ? 'text-emerald-600' : 'text-slate-500' }}">{{ ucfirst($payment->status) }}</p>
                    @endif
                </div>
            </li>
        @empty
            <li class="px-4 py-10 text-center text-sm text-slate-500">Belum ada pembayaran yang tercatat.</li>
        @endforelse
    </ul>
    @include('portal._pager', ['records' => $payments])
    <p class="px-4 sm:px-6 py-4 text-xs text-slate-500">Hanya pembayaran yang sudah dicatat sekolah. Tagihan yang belum dibayar tidak tampil di sini.</p>
@endsection
