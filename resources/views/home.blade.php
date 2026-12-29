<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $school['name'] }} — {{ $school['tagline'] }}</title>
    @php($faviconUrl = \App\Models\SchoolProfile::faviconUrl())
    @if ($faviconUrl)<link rel="icon" href="{{ $faviconUrl }}">@endif
    <!-- Fonts & Tailwind CSS CDN -->
    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            blue: '#0F52BA',
                            darkBlue: '#0A387E',
                            accent: '#F59E0B',
                            light: '#F3F4F6'
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="font-sans text-gray-800 bg-slate-50 antialiased selection:bg-blue-600 selection:text-white min-h-screen flex flex-col">

    <!-- TOP NAVBAR -->
    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-gray-200/80 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex justify-between items-center">
            <!-- Brand / Logo -->
            <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 bg-brand-blue rounded-xl flex items-center justify-center text-white font-bold text-lg shadow-md group-hover:bg-brand-darkBlue transition overflow-hidden">
                    @if ($faviconUrl)
                        <img src="{{ $faviconUrl }}" alt="Logo {{ $school['name'] }}" class="w-full h-full object-cover">
                    @else
                        <i class="fa-solid fa-graduation-cap"></i>
                    @endif
                </div>
                <div>
                    <h1 class="font-extrabold text-base sm:text-lg text-brand-darkBlue tracking-tight leading-tight">{{ $school['name'] }}</h1>
                    <p class="text-[10px] sm:text-xs text-gray-500 font-medium tracking-wide uppercase">Smart Schools &middot; NPSN {{ $school['npsn'] }}</p>
                </div>
            </a>

            <!-- Right Actions -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-2 bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-full text-xs font-semibold border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Sistem Normal
                </div>
                <a href="/admin" class="px-4 py-2 bg-brand-darkBlue hover:bg-brand-blue text-white font-bold text-xs rounded-xl shadow-sm transition flex items-center gap-2">
                    <i class="fa-solid fa-user-shield"></i>
                    <span>Admin Panel</span>
                </a>
            </div>
        </div>
    </header>

    <!-- HERO & SEARCH BANNER -->
    <section class="relative bg-gradient-to-br from-brand-darkBlue via-brand-blue to-blue-700 text-white py-14 sm:py-20 overflow-hidden">
        <!-- Decorative Background Patterns -->
        <div class="absolute inset-0 opacity-10">
            <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-white blur-3xl"></div>
            <div class="absolute bottom-0 right-0 w-80 h-80 rounded-full bg-brand-accent blur-3xl"></div>
        </div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 relative z-10 text-center">
            <span class="inline-flex items-center gap-2 bg-white/15 backdrop-blur-sm border border-white/20 text-blue-100 px-3.5 py-1 rounded-full text-xs font-semibold uppercase tracking-wider mb-4">
                <i class="fa-solid fa-microchip"></i> HUB SMART SCHOOLS
            </span>
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-extrabold tracking-tight mb-3">
                {{ $school['name'] }}
            </h2>
            <p class="text-base sm:text-lg font-semibold text-amber-300 max-w-2xl mx-auto mb-2">
                {{ $school['tagline'] }}
            </p>
            <p class="text-xs sm:text-sm text-blue-100/90 italic max-w-xl mx-auto mb-8 tracking-wide">
                "Digital School, Smart Management, Better Education."
            </p>

            <!-- Search & Filter Bar -->
            <div class="max-w-xl mx-auto">
                <div class="relative flex items-center">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 text-gray-400"></i>
                    <input 
                        type="text" 
                        id="searchInput" 
                        onkeyup="filterPortals()"
                        placeholder="Cari portal atau layanan (misal: Siswa, Wali, Guru, CBT, Admin)..." 
                        class="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-white text-gray-800 placeholder-gray-400 text-sm shadow-xl focus:outline-none focus:ring-4 focus:ring-amber-400/50 transition"
                    >
                </div>
            </div>
        </div>
    </section>

    <!-- MAIN CONTENT: 4 CORE PORTALS -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20 pb-20 w-full">

        <!-- Grid 4 Portal Utama -->
        <div id="portalGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            
            <!-- 1. PORTAL SISWA -->
            <div class="portal-card bg-white rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between overflow-hidden group" data-category="siswa" data-keywords="portal siswa murid pelajar e-learning cbt ujian jadwal tugas absensi">
                <div>
                    <div class="h-2 w-full bg-emerald-600"></div>
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-5">
                            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl group-hover:bg-emerald-600 group-hover:text-white transition duration-300 shadow-inner">
                                <i class="fa-solid fa-user-graduate"></i>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Live
                            </span>
                        </div>
                        
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Peserta Didik</span>
                        <h3 class="text-xl font-extrabold text-gray-900 mt-1 mb-2">Portal Siswa</h3>
                        <p class="text-xs text-gray-600 leading-relaxed mb-4">
                            Portal live siswa untuk melihat absensi harian, rekap kehadiran, riwayat izin, jadwal mengajar, dan profil akademik.
                        </p>

                        <ul class="space-y-1.5 text-xs text-gray-500 border-t border-gray-100 pt-4">
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-500"></i> Absensi & Riwayat Kehadiran</li>
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-500"></i> Login NISN Terintegrasi</li>
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-emerald-500"></i> Jadwal Pelajaran Kelas</li>
                        </ul>
                    </div>
                </div>

                <div class="p-6 pt-0 mt-2 flex flex-col gap-2">
                    <a href="/portal/masuk" class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl flex items-center justify-center gap-2 shadow-sm transition">
                        <span>Masuk Portal Siswa</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="/apk/siswa" class="w-full py-2.5 px-4 border border-emerald-600 text-emerald-700 hover:bg-emerald-50 font-bold text-xs rounded-xl flex items-center justify-center gap-2 transition">
                        <i class="fa-solid fa-download"></i>
                        <span>Unduh APK Siswa</span>
                    </a>
                </div>
            </div>

            <!-- 2. PORTAL WALI -->
            <div class="portal-card bg-white rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between overflow-hidden group" data-category="wali" data-keywords="portal wali murid orang tua pantau absensi kehadiran izin rekap rapor">
                <div>
                    <div class="h-2 w-full bg-amber-500"></div>
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-5">
                            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl group-hover:bg-amber-500 group-hover:text-white transition duration-300 shadow-inner">
                                <i class="fa-solid fa-people-roof"></i>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Live
                            </span>
                        </div>
                        
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Orang Tua / Wali Murid</span>
                        <h3 class="text-xl font-extrabold text-gray-900 mt-1 mb-2">Portal Wali Murid</h3>
                        <p class="text-xs text-gray-600 leading-relaxed mb-4">
                            Layanan pemantauan kehadiran, izin, pelanggaran, serta rekapitulasi perkembangan akademik putra-putri secara real-time.
                        </p>

                        <ul class="space-y-1.5 text-xs text-gray-500 border-t border-gray-100 pt-4">
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-amber-500"></i> Pantau Kehadiran Anak</li>
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-amber-500"></i> Catatan Pelanggaran & Izin</li>
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-amber-500"></i> Akun Wali Terverifikasi</li>
                        </ul>
                    </div>
                </div>

                <div class="p-6 pt-0 mt-2 flex flex-col gap-2">
                    <a href="/portal/masuk?role=wali" class="w-full py-3 px-4 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs rounded-xl flex items-center justify-center gap-2 shadow-sm transition">
                        <span>Masuk Portal Wali</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="/apk/wali" class="w-full py-2.5 px-4 border border-amber-500 text-amber-700 hover:bg-amber-50 font-bold text-xs rounded-xl flex items-center justify-center gap-2 transition">
                        <i class="fa-solid fa-download"></i>
                        <span>Unduh APK Wali</span>
                    </a>
                </div>
            </div>

            <!-- 3. PORTAL GURU -->
            <div class="portal-card bg-white rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between overflow-hidden group" data-category="guru" data-keywords="portal guru pendidik pengajar e-rapor nilai jurnal mengajar mapel">
                <div>
                    <div class="h-2 w-full bg-brand-blue"></div>
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-5">
                            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-brand-blue flex items-center justify-center text-2xl group-hover:bg-brand-blue group-hover:text-white transition duration-300 shadow-inner">
                                <i class="fa-solid fa-chalkboard-user"></i>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Siap
                            </span>
                        </div>
                        
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-blue">Tenaga Pendidik</span>
                        <h3 class="text-xl font-extrabold text-gray-900 mt-1 mb-2">Portal Guru</h3>
                        <p class="text-xs text-gray-600 leading-relaxed mb-4">
                            Sistem informasi pendidik untuk pengelolaan jadwal mengajar, mata pelajaran, jurnal, dan absensi guru.
                        </p>

                        <ul class="space-y-1.5 text-xs text-gray-500 border-t border-gray-100 pt-4">
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-blue"></i> Jadwal Mengajar & Mapel</li>
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-blue"></i> Absensi Guru</li>
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-blue"></i> Akses Akun NIP Terdaftar</li>
                        </ul>
                    </div>
                </div>

                <div class="p-6 pt-0 mt-2 flex flex-col gap-2">
                    <a href="/portal/masuk?role=guru" class="w-full py-3 px-4 bg-brand-blue hover:bg-brand-darkBlue text-white font-bold text-xs rounded-xl flex items-center justify-center gap-2 shadow-sm transition">
                        <span>Masuk Portal Guru</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="/apk/guru" class="w-full py-2.5 px-4 border border-blue-600 text-blue-700 hover:bg-blue-50 font-bold text-xs rounded-xl flex items-center justify-center gap-2 transition">
                        <i class="fa-solid fa-download"></i>
                        <span>Unduh APK Guru</span>
                    </a>
                </div>
            </div>

            <!-- 4. PORTAL ADMIN -->
            <div class="portal-card bg-white rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between overflow-hidden group" data-category="admin" data-keywords="panel admin administrator operator tata usaha profil sekolah e-raport sinkronisasi">
                <div>
                    <div class="h-2 w-full bg-rose-600"></div>
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-5">
                            <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl group-hover:bg-rose-600 group-hover:text-white transition duration-300 shadow-inner">
                                <i class="fa-solid fa-user-shield"></i>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Live
                            </span>
                        </div>
                        
                        <span class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Manajemen & Operator</span>
                        <h3 class="text-xl font-extrabold text-gray-900 mt-1 mb-2">Panel Admin</h3>
                        <p class="text-xs text-gray-600 leading-relaxed mb-4">
                            Pusat kendali hub untuk profil sekolah, E-Raport, manajemen kelas, jadwal, mata pelajaran, dan log sinkronisasi Digisensi.
                        </p>

                        <ul class="space-y-1.5 text-xs text-gray-500 border-t border-gray-100 pt-4">
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-rose-500"></i> Manajemen Data Induk & E-Raport</li>
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-rose-500"></i> Jadwal Mengajar & Bentrok Cek</li>
                            <li class="flex items-center gap-2"><i class="fa-solid fa-check text-rose-500"></i> Sinkronisasi Digisensi & Moodle</li>
                        </ul>
                    </div>
                </div>

                <div class="p-6 pt-0 mt-2 flex flex-col gap-2">
                    <a href="/admin" class="w-full py-3 px-4 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl flex items-center justify-center gap-2 shadow-sm transition">
                        <span>Buka Panel Admin</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="/apk/admin" class="w-full py-2.5 px-4 border border-rose-600 text-rose-700 hover:bg-rose-50 font-bold text-xs rounded-xl flex items-center justify-center gap-2 transition">
                        <i class="fa-solid fa-download"></i>
                        <span>Unduh APK Admin</span>
                    </a>
                </div>
            </div>

        </div>

        <!-- Empty State saat pencarian tidak cocok -->
        <div id="emptyState" class="hidden text-center py-16 bg-white rounded-2xl border border-gray-200 mt-6">
            <div class="w-16 h-16 bg-gray-100 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-folder-open"></i>
            </div>
            <h4 class="text-lg font-bold text-gray-800">Portal tidak ditemukan</h4>
            <p class="text-xs text-gray-500 mt-1">Coba gunakan kata kunci lain seperti "Siswa", "Wali", "Guru", "CBT", atau "Admin".</p>
        </div>

        <!-- SECONDARY SECTION: DIGISENSI DAN MOODLE CBT DIBAWAH -->
        <div class="mt-16">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg sm:text-xl font-extrabold text-gray-900">Sistem Terintegrasi & Layanan Utama</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Moodle CBT Ujian Online dan Digisensi Sumber Data Akademik</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- 1. MOODLE CBT -->
                <div class="bg-white rounded-2xl border border-gray-200/80 p-6 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-4 mb-4">
                            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0 font-bold">
                                <i class="fa-solid fa-laptop-code"></i>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 bg-blue-50 px-2.5 py-0.5 rounded-full">Ujian Online</span>
                                <h4 class="font-extrabold text-base text-gray-900 mt-0.5">CBT / Ujian Online</h4>
                            </div>
                        </div>
                        <p class="text-xs text-gray-600 leading-relaxed mb-4">
                            Platform Computer Based Test (CBT) Moodle untuk pelaksanaan ujian semester, kuis, penilaian harian, dan bank soal digital bagi seluruh siswa SMAN 7 Cirebon. Akun siswa dan data dummy nilai sudah tersinkron otomatis.
                        </p>
                        <div class="flex flex-wrap gap-2 text-[11px] text-gray-500 mb-6">
                            <span class="bg-gray-100 px-2.5 py-1 rounded-lg">37 Course Kelas</span>
                            <span class="bg-gray-100 px-2.5 py-1 rounded-lg">{{ number_format($studentCount ?? 1445, 0, ',', '.') }}+ Siswa Terdaftar</span>
                            <span class="bg-gray-100 px-2.5 py-1 rounded-lg">Modul Tugas & Nilai</span>
                        </div>
                    </div>
                    <a href="https://cbt-sman7.semestalink.id" target="_blank" rel="noopener" class="w-full py-2.5 px-4 bg-slate-900 hover:bg-brand-blue text-white font-bold text-xs rounded-xl flex items-center justify-center gap-2 transition">
                        <span>Buka CBT / Ujian Online</span>
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>

                <!-- 2. DIGISENSI -->
                <div class="bg-white rounded-2xl border border-gray-200/80 p-6 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-4 mb-4">
                            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0 font-bold">
                                <i class="fa-solid fa-database"></i>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-2.5 py-0.5 rounded-full">Sumber Data Live</span>
                                <h4 class="font-extrabold text-base text-gray-900 mt-0.5">Digisensi</h4>
                            </div>
                        </div>
                        <p class="text-xs text-gray-600 leading-relaxed mb-4">
                            Sistem absensi dan administrasi utama sekolah yang menjadi sumber data live untuk siswa, pegawai, kelas, dan catatan kehadiran harian yang disinkronkan ke hub Smart Schools secara real-time.
                        </p>
                        <div class="flex flex-wrap gap-2 text-[11px] text-gray-500 mb-6">
                            <span class="bg-gray-100 px-2.5 py-1 rounded-lg">Absensi & Izin Live</span>
                            <span class="bg-gray-100 px-2.5 py-1 rounded-lg">API Integrasi v1</span>
                            <span class="bg-gray-100 px-2.5 py-1 rounded-lg">Database Digisensi</span>
                        </div>
                    </div>
                    <a href="https://digisensi-sman7.semestalink.id" target="_blank" rel="noopener" class="w-full py-2.5 px-4 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl flex items-center justify-center gap-2 transition">
                        <span>Buka Digisensi</span>
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="bg-white border-t border-gray-200 py-6 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-gray-500">
            <p>&copy; {{ date('Y') }} {{ $school['name'] }} &middot; Smart Schools Hub.</p>
            <div class="flex items-center gap-4 text-center sm:text-right">
                <span>{{ $school['address'] }} &middot; NPSN {{ $school['npsn'] }}</span>
            </div>
        </div>
    </footer>

    <!-- MODAL KONFIRMASI AKSES PORTAL -->
    <div id="portalModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100 transform transition-all">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold uppercase tracking-wider text-brand-blue bg-blue-50 px-3 py-1 rounded-full">Akses Layanan</span>
                <button onclick="closePortalModal()" class="text-gray-400 hover:text-gray-700 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            
            <h3 id="modalTitle" class="text-xl font-extrabold text-gray-900 mb-2">Portal</h3>
            <p id="modalDesc" class="text-xs text-gray-600 leading-relaxed mb-4">Panduan login...</p>
            
            <!-- URL Box + Copy -->
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 mb-6 flex items-center justify-between gap-2">
                <code id="modalUrl" class="text-xs text-brand-darkBlue font-semibold truncate">https://...</code>
                <button onclick="copyPortalUrl()" class="text-xs bg-white border border-gray-200 hover:bg-gray-100 text-gray-700 px-2.5 py-1.5 rounded-lg font-medium shrink-0 transition flex items-center gap-1">
                    <i class="fa-regular fa-copy"></i> <span id="copyText">Salin</span>
                </button>
            </div>

            <div class="flex gap-3">
                <button onclick="closePortalModal()" class="flex-1 py-2.5 px-4 rounded-xl border border-gray-200 text-gray-700 font-semibold text-xs hover:bg-gray-50 transition">
                    Batal
                </button>
                <a id="modalProceedBtn" href="#" target="_blank" onclick="closePortalModal()" class="flex-1 py-2.5 px-4 rounded-xl bg-brand-blue text-white font-bold text-xs text-center hover:opacity-90 transition flex items-center justify-center gap-2">
                    <span>Lanjut Login</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT INTERACTION -->
    <script>
        // Filter berdasarkan input pencarian
        function filterPortals() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.portal-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const keywords = card.getAttribute('data-keywords').toLowerCase();
                const textContent = card.innerText.toLowerCase();

                const matchesSearch = (query === '' || keywords.includes(query) || textContent.includes(query));

                if (matchesSearch) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            // Tampilkan empty state jika hasil 0
            const emptyState = document.getElementById('emptyState');
            if (visibleCount === 0) {
                emptyState.classList.remove('hidden');
            } else {
                emptyState.classList.add('hidden');
            }
        }

        // Modal Logic
        function openPortalModal(title, url, desc, btnColorClass) {
            document.getElementById('modalTitle').innerText = title;
            document.getElementById('modalUrl').innerText = url;
            document.getElementById('modalDesc').innerText = desc;
            
            const proceedBtn = document.getElementById('modalProceedBtn');
            proceedBtn.href = url;
            proceedBtn.className = `flex-1 py-2.5 px-4 rounded-xl ${btnColorClass} text-white font-bold text-xs text-center hover:opacity-90 transition flex items-center justify-center gap-2`;

            document.getElementById('copyText').innerText = 'Salin';
            const modal = document.getElementById('portalModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closePortalModal() {
            const modal = document.getElementById('portalModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function copyPortalUrl() {
            const urlText = document.getElementById('modalUrl').innerText;
            const tempInput = document.createElement('input');
            tempInput.value = urlText;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy');
            document.body.removeChild(tempInput);

            document.getElementById('copyText').innerText = 'Tersalin!';
            setTimeout(() => {
                document.getElementById('copyText').innerText = 'Salin';
            }, 2000);
        }

        // Tutup modal saat klik area luar
        document.getElementById('portalModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePortalModal();
            }
        });
    </script>
</body>
</html>
