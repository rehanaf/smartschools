<?php

use App\Http\Controllers\Admin\AcademicController;
use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ReportCardController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SchoolHourController;
use App\Http\Controllers\Admin\SchoolLocationController;
use App\Http\Controllers\Admin\SchoolProfileController;
use App\Http\Controllers\Admin\SourceController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentViolationController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\SyncRunController;
use App\Http\Controllers\Admin\TeachingScheduleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CbtController;
use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\PermissionRequestController;
use App\Models\Student;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::view('/', 'home', [
    'school' => config('apps.school'),
    'links' => config('apps.links'),
    'studentCount' => Schema::hasTable('students') ? Student::count() : 1445,
])->name('home');

Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('masuk', [AuthController::class, 'login'])->name('login.attempt');

    Route::middleware('portal.auth')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('absen', [DashboardController::class, 'attendanceForm'])->name('attendance.form');
        Route::post('absen', [DashboardController::class, 'submitAttendance'])->name('attendance.submit');
        Route::get('riwayat', [DashboardController::class, 'riwayat'])->name('riwayat');
        Route::get('rekap', [DashboardController::class, 'rekap'])->name('rekap');
        Route::get('izin', [DashboardController::class, 'izin'])->name('izin');
        Route::get('izin/baru', [PermissionRequestController::class, 'create'])->name('izin.create');
        Route::post('izin', [PermissionRequestController::class, 'store'])->name('izin.store');
        Route::get('jurnal', [DashboardController::class, 'jurnal'])->name('jurnal');
        Route::get('nilai', [DashboardController::class, 'nilai'])->name('nilai');
        Route::get('pembayaran', [DashboardController::class, 'pembayaran'])->name('pembayaran');
        Route::get('pelanggaran', [DashboardController::class, 'pelanggaran'])->name('pelanggaran');
        Route::get('akun', [DashboardController::class, 'akun'])->name('akun');
        Route::get('cbt', [DashboardController::class, 'cbt'])->name('cbt');
        Route::post('keluar', [AuthController::class, 'logout'])->name('logout');
    });
});

/*
|--------------------------------------------------------------------------
| Panel admin (Blade kustom, bukan Filament)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('masuk', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('masuk', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');

    Route::middleware('auth')->group(function () {
        Route::post('keluar', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('sinkron', [AdminDashboardController::class, 'sync'])->name('sync');

        Route::get('akademik', [AcademicController::class, 'index'])->name('academic.index');
        Route::get('akademik/kehadiran', [AcademicController::class, 'attendance'])->name('academic.attendance');
        Route::get('akademik/kehadiran/siswa', [AcademicController::class, 'attendanceStudents'])->name('academic.attendance.students');
        Route::get('akademik/kehadiran/guru', [AcademicController::class, 'attendanceTeachers'])->name('academic.attendance.teachers');
        Route::get('akademik/export', [AcademicController::class, 'export'])->name('academic.export');
        Route::get('akademik/kehadiran/export', [AcademicController::class, 'exportAttendance'])->name('academic.attendance-export');

        Route::get('siswa', [StudentController::class, 'index'])->name('students.index');
        Route::get('siswa/export', [StudentController::class, 'export'])->name('students.export');
        Route::get('siswa/baru', [StudentController::class, 'create'])->name('students.create');
        Route::post('siswa', [StudentController::class, 'store'])->name('students.store');
        Route::get('siswa/{student}/ubah', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('siswa/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('siswa/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

        Route::get('kelas', [SchoolClassController::class, 'index'])->name('classes.index');
        Route::get('kelas/export', [SchoolClassController::class, 'export'])->name('classes.export');
        Route::get('kelas/baru', [SchoolClassController::class, 'create'])->name('classes.create');
        Route::post('kelas', [SchoolClassController::class, 'store'])->name('classes.store');
        Route::get('kelas/{schoolClass}/ubah', [SchoolClassController::class, 'edit'])->name('classes.edit');
        Route::put('kelas/{schoolClass}', [SchoolClassController::class, 'update'])->name('classes.update');
        Route::delete('kelas/{schoolClass}', [SchoolClassController::class, 'destroy'])->name('classes.destroy');

        Route::get('pegawai', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('pegawai/export', [EmployeeController::class, 'export'])->name('employees.export');
        Route::get('pegawai/baru', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('pegawai', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('pegawai/{employee}/ubah', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('pegawai/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('pegawai/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

        Route::prefix('mapel')->name('subjects.')->group(function () {
            Route::get('/', [SubjectController::class, 'index'])->name('index');
            Route::get('export', [SubjectController::class, 'export'])->name('export');
            Route::get('baru', [SubjectController::class, 'create'])->name('create');
            Route::post('/', [SubjectController::class, 'store'])->name('store');
            Route::get('{subject}/ubah', [SubjectController::class, 'edit'])->name('edit');
            Route::put('{subject}', [SubjectController::class, 'update'])->name('update');
            Route::delete('{subject}', [SubjectController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('jadwal')->name('schedules.')->group(function () {
            Route::get('/', [TeachingScheduleController::class, 'index'])->name('index');
            Route::get('export', [TeachingScheduleController::class, 'export'])->name('export');
            Route::get('baru', [TeachingScheduleController::class, 'create'])->name('create');
            Route::post('/', [TeachingScheduleController::class, 'store'])->name('store');
            Route::get('{schedule}/ubah', [TeachingScheduleController::class, 'edit'])->name('edit');
            Route::put('{schedule}', [TeachingScheduleController::class, 'update'])->name('update');
            Route::delete('{schedule}', [TeachingScheduleController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('raport')->name('reports.')->group(function () {
            Route::get('/', [ReportCardController::class, 'index'])->name('index');
            Route::get('export', [ReportCardController::class, 'export'])->name('export');
            Route::get('per-mapel', [ReportCardController::class, 'matrixIndex'])->name('matrix-index');
            Route::post('per-mapel', [ReportCardController::class, 'matrixStore'])->name('matrix-store');
            Route::get('per-mapel/export', [ReportCardController::class, 'exportMatrix'])->name('matrix-export');
            Route::get('per-mapel/template', [ReportCardController::class, 'matrixTemplate'])->name('matrix-template');
            Route::post('per-mapel/import', [ReportCardController::class, 'matrixImport'])->name('matrix-import');
            Route::get('siswa/{student}/export', [ReportCardController::class, 'exportStudent'])->name('student-export');
            Route::get('siswa/{student}', [ReportCardController::class, 'editStudent'])->name('edit-student');
            Route::put('siswa/{student}', [ReportCardController::class, 'updateStudent'])->name('update-student');
            Route::get('{student}', [ReportCardController::class, 'show'])->name('show');
        });

        Route::prefix('profil')->name('profile.')->group(function () {
            Route::get('/', [SchoolProfileController::class, 'edit'])->name('edit');
            Route::put('/', [SchoolProfileController::class, 'update'])->name('update');

            Route::get('jam', [SchoolHourController::class, 'index'])->name('hours.index');
            Route::get('jam/export', [SchoolHourController::class, 'export'])->name('hours.export');
            Route::post('jam', [SchoolHourController::class, 'store'])->name('hours.store');
            Route::put('jam', [SchoolHourController::class, 'update'])->name('hours.update');
            Route::delete('jam/{hour}', [SchoolHourController::class, 'destroy'])->name('hours.destroy');

            Route::get('lokasi', [SchoolLocationController::class, 'index'])->name('locations.index');
            Route::get('lokasi/export', [SchoolLocationController::class, 'export'])->name('locations.export');
            Route::get('lokasi/baru', [SchoolLocationController::class, 'create'])->name('locations.create');
            Route::post('lokasi', [SchoolLocationController::class, 'store'])->name('locations.store');
            Route::get('lokasi/{location}/ubah', [SchoolLocationController::class, 'edit'])->name('locations.edit');
            Route::put('lokasi/{location}', [SchoolLocationController::class, 'update'])->name('locations.update');
            Route::delete('lokasi/{location}', [SchoolLocationController::class, 'destroy'])->name('locations.destroy');

            Route::get('libur', [HolidayController::class, 'index'])->name('holidays.index');
            Route::get('libur/export', [HolidayController::class, 'export'])->name('holidays.export');
            Route::post('libur', [HolidayController::class, 'store'])->name('holidays.store');
            Route::delete('libur/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

            Route::get('tahun-ajaran', [AcademicYearController::class, 'index'])->name('years.index');
            Route::get('tahun-ajaran/export', [AcademicYearController::class, 'export'])->name('years.export');
            Route::post('tahun-ajaran', [AcademicYearController::class, 'store'])->name('years.store');
            Route::post('tahun-ajaran/{year}/aktifkan', [AcademicYearController::class, 'activate'])->name('years.activate');
            Route::delete('tahun-ajaran/{year}', [AcademicYearController::class, 'destroy'])->name('years.destroy');
        });

        Route::get('sumber', [SourceController::class, 'index'])->name('sources.index');
        Route::get('sumber/export', [SourceController::class, 'export'])->name('sources.export');
        Route::get('sumber/{source}/ubah', [SourceController::class, 'edit'])->name('sources.edit');
        Route::put('sumber/{source}', [SourceController::class, 'update'])->name('sources.update');

        Route::get('log-sinkron', [SyncRunController::class, 'index'])->name('sync-runs.index');
        Route::get('log-sinkron/export', [SyncRunController::class, 'export'])->name('sync-runs.export');
        Route::get('log-sinkron/{syncRun}', [SyncRunController::class, 'show'])->name('sync-runs.show');

        Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('pengguna/export', [UserController::class, 'export'])->name('users.export');
        Route::get('pengguna/baru', [UserController::class, 'create'])->name('users.create');
        Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('pengguna/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
        Route::put('pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::prefix('pembayaran')->name('payments.')->group(function () {
            Route::get('/', [PaymentController::class, 'index'])->name('index');
            Route::get('export', [PaymentController::class, 'export'])->name('export');
            Route::post('/', [PaymentController::class, 'store'])->name('store');
            Route::delete('{payment}', [PaymentController::class, 'destroy'])->name('destroy');

            Route::get('master', [PaymentController::class, 'tuitionIndex'])->name('tuition.index');
            Route::get('master/export', [PaymentController::class, 'tuitionExport'])->name('tuition.export');
            Route::post('master', [PaymentController::class, 'tuitionStore'])->name('tuition.store');
            Route::delete('master/{tuitionFee}', [PaymentController::class, 'tuitionDestroy'])->name('tuition.destroy');
        });

        Route::prefix('pelanggaran')->name('violations.')->group(function () {
            Route::get('/', [StudentViolationController::class, 'index'])->name('index');
            Route::get('export', [StudentViolationController::class, 'export'])->name('export');
            Route::post('/', [StudentViolationController::class, 'store'])->name('store');
            Route::delete('{studentViolation}', [StudentViolationController::class, 'destroy'])->name('destroy');

            Route::get('master', [StudentViolationController::class, 'typesIndex'])->name('types.index');
            Route::get('master/export', [StudentViolationController::class, 'typesExport'])->name('types.export');
            Route::post('master', [StudentViolationController::class, 'typesStore'])->name('types.store');
            Route::delete('master/{violationType}', [StudentViolationController::class, 'typesDestroy'])->name('types.destroy');
        });

        Route::prefix('izin')->name('permissions.')->group(function () {
            Route::get('siswa', [PermissionController::class, 'studentIndex'])->name('student.index');
            Route::get('siswa/export', [PermissionController::class, 'studentExport'])->name('student.export');
            Route::post('siswa', [PermissionController::class, 'studentStore'])->name('student.store');
            Route::put('siswa/{studentPermission}', [PermissionController::class, 'studentUpdateStatus'])->name('student.status');
            Route::delete('siswa/{studentPermission}', [PermissionController::class, 'studentDestroy'])->name('student.destroy');
            Route::get('siswa/{studentPermission}/surat', [PermissionController::class, 'studentAttachment'])->name('student.attachment');

            Route::get('pegawai', [PermissionController::class, 'employeeIndex'])->name('employee.index');
            Route::get('pegawai/export', [PermissionController::class, 'employeeExport'])->name('employee.export');
            Route::post('pegawai', [PermissionController::class, 'employeeStore'])->name('employee.store');
            Route::put('pegawai/{employeePermission}', [PermissionController::class, 'employeeUpdateStatus'])->name('employee.status');
            Route::delete('pegawai/{employeePermission}', [PermissionController::class, 'employeeDestroy'])->name('employee.destroy');
            Route::get('pegawai/{employeePermission}/surat', [PermissionController::class, 'employeeAttachment'])->name('employee.attachment');
        });
    });
});

Route::get('cbt', [CbtController::class, 'index'])->name('cbt.index');
Route::get('cbt/kuis/{quiz}', [CbtController::class, 'showQuiz'])->name('cbt.quiz');

/*
|--------------------------------------------------------------------------
| Login khusus per role (untuk APK Admin/Guru/Siswa/Wali)
| Route lama /admin/masuk dan /portal/masuk tetap dipertahankan.
|--------------------------------------------------------------------------
*/
Route::prefix('masuk')->name('login.')->group(function () {
    Route::get('admin', [AdminAuthController::class, 'showRoleLogin'])->name('admin');
    Route::post('admin', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('admin.attempt');

    Route::get('{role}', [AuthController::class, 'showRoleLogin'])
        ->whereIn('role', ['siswa', 'guru', 'wali'])
        ->name('portal');
    Route::post('{role}', [AuthController::class, 'loginRole'])
        ->whereIn('role', ['siswa', 'guru', 'wali'])
        ->name('portal.attempt');
});

Route::get('backup/download/{file}', function (string $file) {
    abort_unless(basename($file) === $file && str_ends_with($file, '.tar.gz'), 404);
    $path = storage_path('app/backups/'.$file);
    abort_unless(is_file($path), 404);

    return response()->download($path, $file, [
        'Content-Type' => 'application/gzip',
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
})->middleware('signed')->name('backup.download');

Route::get('apk', function () {
    $apk = public_path('app/smartschool.apk');
    abort_unless(is_file($apk), 404);

    return response()->download($apk, 'smartschool.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
})->name('apk.download');

Route::get('apk/{role}', function (string $role) {
    $apk = public_path("app/{$role}/smartschool-{$role}.apk");
    abort_unless(is_file($apk), 404);

    return response()->download($apk, "smartschool-{$role}.apk", [
        'Content-Type' => 'application/vnd.android.package-archive',
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
})->whereIn('role', ['admin', 'guru', 'siswa', 'wali'])->name('apk.role.download');
