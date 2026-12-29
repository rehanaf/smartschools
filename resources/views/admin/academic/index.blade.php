@extends('admin.layout')

@section('title', 'Dashboard Akademik')
@section('subtitle', 'Kehadiran live dari Digisensi — dipakai untuk pemantauan harian dan BK.')

@section('actions')
    <a class="btn" href="{{ route('admin.academic.index', ['tanggal' => now()->toDateString()]) }}">Hari Ini</a>
    <a class="btn" href="{{ route('admin.academic.index', ['tanggal' => $date]) }}">Muat Ulang</a>
@endsection

@section('content')
        <section class="card">
        <div class="card-head toolbar-head">
            <form method="get" action="{{ route('admin.academic.index') }}" class="toolbar">
                <label class="inline-label">Tanggal
                    <input type="date" name="tanggal" value="{{ $date }}">
                </label>
                <button type="submit" class="btn primary">Tampilkan</button>
                <a class="btn ghost" href="{{ route('admin.students.index') }}">Data Siswa</a>
                <a class="btn ghost" href="{{ route('admin.reports.index') }}">E-Raport</a>
                <a class="btn ghost" href="{{ route('admin.schedules.index') }}">Jadwal</a>
            </form>

            <div class="toolbar">
                @include('admin.partials.export')
                <span class="badge {{ $summary['school_day'] ? 'ok' : 'gray' }}">
                {{ $summary['school_day'] ? 'Hari sekolah' : 'Bukan hari sekolah' }}
                </span>
            </div>
        </div>

        @unless ($available)
            <div class="alert danger" role="alert">
                <strong>Tidak dapat terhubung ke Digisensi.</strong>
                Dashboard akademik membaca sumber live, jadi angka tidak ditampilkan. Periksa koneksi
                <code>DIGISENSI_DB_*</code> lalu muat ulang.
            </div>
        @endunless
    </section>

    @if ($available)
        <section class="stat-grid">
            <div class="stat">
                <div class="stat-head">
                    <span class="stat-label">Siswa Aktif</span>
                    <div class="stat-icon tone-indigo"><x-portal.icon name="student" weight="fill" /></div>
                </div>
                <strong class="stat-value">{{ number_format($summary['students'], 0, ',', '.') }}</strong>
                <span class="stat-foot">Terdaftar di Digisensi</span>
            </div>
            <div class="stat">
                <div class="stat-head">
                    <span class="stat-label">Hadir</span>
                    <div class="stat-icon tone-emerald"><x-portal.icon name="check-circle" weight="fill" /></div>
                </div>
                <strong class="stat-value">{{ number_format($summary['present'], 0, ',', '.') }}</strong>
                <span class="stat-foot">
                    @if ($summary['students'] > 0)
                        {{ (int) round($summary['present'] / $summary['students'] * 100) }}% dari siswa aktif
                    @else
                        Belum ada data
                    @endif
                </span>
            </div>
            <div class="stat">
                <div class="stat-head">
                    <span class="stat-label">Terlambat</span>
                    <div class="stat-icon tone-orange"><x-portal.icon name="timer" weight="fill" /></div>
                </div>
                <strong class="stat-value">{{ number_format($summary['late'], 0, ',', '.') }}</strong>
                <span class="stat-foot">Termasuk status “Telat”</span>
            </div>
            <div class="stat">
                <div class="stat-head">
                    <span class="stat-label">Belum Absen</span>
                    <div class="stat-icon tone-rose"><x-portal.icon name="x-circle" weight="fill" /></div>
                </div>
                <strong class="stat-value">{{ number_format($summary['absent'], 0, ',', '.') }}</strong>
                <span class="stat-foot">Belum ada baris presensi</span>
            </div>
            <div class="stat">
                <div class="stat-head">
                    <span class="stat-label">Belum Pulang</span>
                    <div class="stat-icon tone-sky"><x-portal.icon name="person-simple-run" weight="fill" /></div>
                </div>
                <strong class="stat-value">{{ number_format($summary['not_out'], 0, ',', '.') }}</strong>
                <span class="stat-foot">Jam pulang masih kosong</span>
            </div>
            <div class="stat">
                <div class="stat-head">
                    <span class="stat-label">Izin {{ $events['days'] }} Hari</span>
                    <div class="stat-icon tone-teal"><x-portal.icon name="clipboard-text" weight="fill" /></div>
                </div>
                <strong class="stat-value">{{ number_format($events['izin_total'], 0, ',', '.') }}</strong>
                <span class="stat-foot">{{ number_format($events['violations'], 0, ',', '.') }} pelanggaran</span>
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Tren Kehadiran</h2>
                <span class="muted small">
                    {{ count($trend) }} hari terakhir ·
                    masuk pertama {{ $summary['first_in'] ? substr((string) $summary['first_in'], 0, 5) : '—' }} ·
                    masuk terakhir {{ $summary['last_in'] ? substr((string) $summary['last_in'], 0, 5) : '—' }}
                </span>
            </div>

            @if (count($trend))
                <div class="chart" style="display: flex; flex-direction: row; flex-wrap: nowrap; align-items: flex-end; gap: 0.5rem; height: 220px; padding: 1rem 0.5rem 0.5rem; overflow-x: auto;" role="img" aria-label="Grafik kehadiran harian">
                    @foreach ($trend as $point)
                        <div class="chart-col" style="display: flex; flex: 1 1 0; min-width: 24px; flex-direction: column; align-items: center; height: 100%; justify-content: flex-end; gap: 4px;" title="{{ $point['label'] }}: {{ $point['present'] }} hadir dari {{ $point['total'] }} ({{ $point['late_pct'] }}% terlambat)">
                            <span class="chart-value">{{ $point['late_pct'] }}%</span>
                            <div class="chart-track" style="position: relative; height: 120px; width: 100%; background: #f8fafc; border-radius: 8px;">
                                <div class="chart-bar" style="position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); width: 22px; height: {{ max(10, (int) $point['height']) }}%; background: var(--brand); border-radius: 6px 6px 2px 2px; min-height: 8px;"></div>
                            </div>
                            <span class="chart-label">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="chart-note">Tinggi batang = jumlah presensi. Angka di atas = persentase terlambat pada hari itu.</p>
            @else
                <p class="empty">Belum ada data tren.</p>
            @endif
        </section>

        <div class="split-grid">
            <section class="card">
                <div class="card-head">
                    <h2>Rekap per Kelas</h2>
                    <span class="muted small">{{ $date }}</span>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kelas</th>
                                <th class="num">Siswa</th>
                                <th class="num">Hadir</th>
                                <th class="num">Terlambat</th>
                                <th class="num">Belum</th>
                                <th>Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($classes as $class)
                                <tr>
                                    <td class="strong">{{ $class['class'] }}</td>
                                    <td class="num">{{ $class['total'] }}</td>
                                    <td class="num">{{ $class['present'] }}</td>
                                    <td class="num">{{ $class['late'] }}</td>
                                    <td class="num">{{ $class['absent'] }}</td>
                                    <td>
                                        <div class="pct-bar" title="{{ $class['present_pct'] }}% hadir">
                                            <div class="pct-fill {{ $class['present_pct'] < 80 ? 'warn' : '' }}"
                                                 style="width: {{ $class['present_pct'] }}%"></div>
                                        </div>
                                        <span class="pct-text">{{ $class['present_pct'] }}%</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="empty" colspan="6">Tidak ada data kelas pada tanggal ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <h2>Sering Terlambat</h2>
                        <span class="muted small">{{ $events['days'] }} hari</span>
                    </div>

                    <ul class="watch-list">
                        @forelse ($watchlist['late'] as $item)
                            <li>
                                <span>
                                    <strong>{{ $item['name'] }}</strong>
                                    <small>{{ $item['class'] }}</small>
                                </span>
                                <span class="badge warn">{{ $item['count'] }}×</span>
                            </li>
                        @empty
                            <li class="empty-note">Tidak ada keterlambatan tercatat.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2>Tidak Absen 3 Hari Terakhir</h2>
                        <span class="muted small">Perlu tindak lanjut BK</span>
                    </div>

                    <ul class="watch-list">
                        @forelse ($watchlist['absent'] as $item)
                            <li>
                                <span>
                                    <strong>{{ $item['name'] }}</strong>
                                    <small>{{ $item['class'] }}</small>
                                </span>
                                <span class="badge danger">Perlu cek</span>
                            </li>
                        @empty
                            <li class="empty-note">Semua siswa tercatat dalam 3 hari sekolah terakhir.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2>Izin &amp; Pelanggaran</h2>
                        <span class="muted small">Sejak {{ $events['since'] }}</span>
                    </div>

                    <ul class="mini-list">
                        @forelse ($events['izin'] as $reason => $total)
                            <li><span>{{ $reason ?: 'Lainnya' }}</span><strong>{{ number_format($total, 0, ',', '.') }}</strong></li>
                        @empty
                            <li><span>Izin</span><strong>0</strong></li>
                        @endforelse
                        <li><span>Pelanggaran</span><strong>{{ number_format($events['violations'], 0, ',', '.') }}</strong></li>
                    </ul>

                    <div class=\"note\">
                        Alpha dihitung dari hari sekolah efektif dikurangi presensi dan izin. Hari libur
                        mengikuti menu <a href=\"{{ route('admin.profile.holidays.index') }}\">Profil → Hari Libur</a>.
                    </div>
                </section>
            </div>
        </div>

            @endif

@endsection
