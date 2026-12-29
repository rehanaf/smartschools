<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeachingScheduleController extends Controller
{
    use ExportsTables;

    public function index(Request $request)
    {
        $day = (string) $request->query('day', '');
        $classId = $request->integer('class_id') ?: null;
        $employeeId = $request->integer('employee_id') ?: null;

        $days = TeachingSchedule::DAYS;
        $schedules = $this->sortedSchedules($this->scheduleQuery($request));

        $classes = $this->sortedClasses();
        $employees = Employee::orderBy('nama_lengkap')->get();
        $subjects = Subject::orderBy('name')->get();
        $years = AcademicYear::orderByDesc('name')->get();

        $gridClass = $classId ? SchoolClass::find($classId) : null;
        $grid = collect();
        if ($gridClass) {
            $grid = $schedules->where('class_id', $gridClass->id)->groupBy('day');
        }

        return view('admin.schedules.index', compact(
            'schedules',
            'classes',
            'employees',
            'subjects',
            'years',
            'days',
            'day',
            'classId',
            'employeeId',
            'gridClass',
            'grid'
        ) + ['exportRoute' => 'admin.schedules.export']);
    }

    public function export(Request $request)
    {
        $schedules = $this->sortedSchedules($this->scheduleQuery($request));

        $rows = $schedules->map(fn (TeachingSchedule $schedule) => [
            $schedule->day,
            $schedule->timeRange(),
            $schedule->schoolClass?->name ?? '—',
            $schedule->subject?->name ?? '—',
            $schedule->employee?->nama_lengkap ?? '—',
            $schedule->room ?: '—',
            $schedule->is_active ? 'Aktif' : 'Nonaktif',
        ]);

        return $this->exportTable(
            $request,
            'Jadwal Mengajar',
            ['Hari', 'Jam', 'Kelas', 'Mapel', 'Guru', 'Ruang', 'Status'],
            $rows,
            [
                $request->filled('day') ? 'Hari: '.$request->query('day') : null,
                $request->filled('class_id') ? 'Kelas: '.(SchoolClass::find($request->query('class_id'))?->name ?? $request->query('class_id')) : null,
                $request->filled('employee_id') ? 'Guru: '.(Employee::find($request->query('employee_id'))?->nama_lengkap ?? $request->query('employee_id')) : null,
            ],
            'jadwal-mengajar'
        );
    }

    private function scheduleQuery(Request $request)
    {
        $day = (string) $request->query('day', '');
        $classId = $request->integer('class_id') ?: null;
        $employeeId = $request->integer('employee_id') ?: null;

        $query = TeachingSchedule::with(['schoolClass', 'subject', 'employee', 'academicYear']);

        if (in_array($day, TeachingSchedule::DAYS, true)) {
            $query->where('day', $day);
        }
        if ($classId) {
            $query->where('class_id', $classId);
        }
        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        return $query;
    }

    private function sortedSchedules($query)
    {
        $days = TeachingSchedule::DAYS;

        return $query->get()->sortBy(function (TeachingSchedule $schedule) use ($days) {
            $index = array_search($schedule->day, $days, true);

            return sprintf('%02d-%s-%06d', $index === false ? 99 : $index, (string) $schedule->start_time, $schedule->id);
        })->values();
    }

    public function create()
    {
        return $this->form(new TeachingSchedule(['is_active' => true, 'day' => 'Senin']));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($conflict = $this->conflict($data)) {
            return back()->withErrors(['start_time' => $conflict])->withInput();
        }

        TeachingSchedule::create($data);

        return redirect()->route('admin.schedules.index')->with('status', 'Jadwal mengajar ditambahkan.');
    }

    public function edit(TeachingSchedule $schedule)
    {
        return $this->form($schedule);
    }

    public function update(Request $request, TeachingSchedule $schedule)
    {
        $data = $this->validated($request);

        if ($conflict = $this->conflict($data, $schedule->id)) {
            return back()->withErrors(['start_time' => $conflict])->withInput();
        }

        $schedule->update($data);

        return redirect()->route('admin.schedules.index', ['class_id' => $schedule->class_id])
            ->with('status', 'Jadwal mengajar disimpan.');
    }

    public function destroy(TeachingSchedule $schedule)
    {
        $schedule->delete();

        return back()->with('status', 'Jadwal mengajar dihapus.');
    }

    private function form(TeachingSchedule $model)
    {
        $data = [
            'model' => $model,
            'classes' => $this->sortedClasses(),
            'employees' => Employee::orderBy('nama_lengkap')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'years' => AcademicYear::orderByDesc('name')->get(),
            'days' => TeachingSchedule::DAYS,
            'action' => $model->exists ? route('admin.schedules.update', $model) : route('admin.schedules.store'),
            'method' => $model->exists ? 'PUT' : 'POST',
            'backUrl' => route('admin.schedules.index', $model->exists ? ['class_id' => $model->class_id] : []),
            'deleteUrl' => $model->exists ? route('admin.schedules.destroy', $model) : null,
        ];

        return view('admin.schedules.form', $data);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'employee_id' => ['nullable', 'integer', 'exists:pegawai,pegawai_id'],
            'day' => ['required', Rule::in(TeachingSchedule::DAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function conflict(array $data, ?int $ignoreId = null): ?string
    {
        $base = TeachingSchedule::query()
            ->where('day', $data['day'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time']);

        $classConflict = (clone $base)->with(['subject', 'schoolClass'])->where('class_id', $data['class_id'])->first();
        if ($classConflict) {
            return sprintf(
                'Bentrok: kelas %s sudah punya %s pada %s–%s.',
                $classConflict->schoolClass?->name ?? '-',
                $classConflict->subject?->name ?? 'mapel lain',
                substr((string) $classConflict->start_time, 0, 5),
                substr((string) $classConflict->end_time, 0, 5)
            );
        }

        if (! empty($data['employee_id'])) {
            $teacherConflict = (clone $base)->with(['subject', 'schoolClass'])->where('employee_id', $data['employee_id'])->first();
            if ($teacherConflict) {
                return sprintf(
                    'Bentrok guru: sudah mengajar %s di %s pada %s–%s.',
                    $teacherConflict->subject?->name ?? 'mapel lain',
                    $teacherConflict->schoolClass?->name ?? '-',
                    substr((string) $teacherConflict->start_time, 0, 5),
                    substr((string) $teacherConflict->end_time, 0, 5)
                );
            }
        }

        return null;
    }

    private function sortedClasses()
    {
        return SchoolClass::orderBy('name')->get()
            ->sortBy(fn (SchoolClass $class) => $class->name, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
