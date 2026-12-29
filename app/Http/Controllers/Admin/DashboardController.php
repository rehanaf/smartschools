<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Source;
use App\Models\Student;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'students' => Student::count(),
            'classes' => SchoolClass::count(),
            'employees' => Employee::count(),
            'users' => User::count(),
            'sources' => Source::count(),
            'sync_runs' => SyncRun::count(),
        ];

        $quality = [
            'no_nisn' => Student::where(fn ($q) => $q->whereNull('nisn')->orWhere('nisn', ''))->count(),
            'no_class' => Student::whereNull('class_id')->count(),
            'no_phone' => Student::where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''))->count(),
        ];

        $runs = SyncRun::with('source')->latest('id')->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'quality', 'runs'));
    }

    public function sync()
    {
        @set_time_limit(180);

        try {
            Artisan::call('sync:digisensi-api');
            $output = trim(Artisan::output());

            return back()
                ->with('status', 'Sinkronisasi Digisensi selesai.')
                ->with('sync_output', $output);
        } catch (\Throwable $e) {
            return back()->with('error', 'Sinkronisasi gagal: '.$e->getMessage());
        }
    }
}
