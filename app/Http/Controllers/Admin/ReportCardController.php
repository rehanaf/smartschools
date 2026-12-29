<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Services\DigisensiPortal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportCardController extends Controller
{
    use ExportsTables;

    public const SEMESTERS = ['Ganjil', 'Genap'];

    public const COMPONENTS = Grade::COMPONENTS;

    public function index(Request $request)
    {
        $classes = SchoolClass::withCount('students')
            ->orderBy('name')
            ->get();
        $classId = $request->integer('class_id') ?: null;
        $search = trim((string) $request->query('search', ''));

        $students = $this->studentListQuery($request)
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.index', compact('classes', 'classId', 'search', 'students') + [
            'exportRoute' => 'admin.reports.export',
        ]);
    }

    public function export(Request $request)
    {
        $students = $this->studentListQuery($request)->orderBy('full_name')->get();

        $rows = $students->map(fn (Student $student) => [
            $student->full_name,
            $student->nisn ?: '—',
            $student->schoolClass?->name ?? '—',
            $student->status === 'active' ? 'Aktif' : 'Nonaktif',
        ]);

        return $this->exportTable(
            $request,
            'E-Raport — Daftar Siswa',
            ['Nama Siswa', 'NISN', 'Kelas', 'Status'],
            $rows,
            [
                $request->filled('class_id') ? 'Kelas: '.(SchoolClass::find($request->query('class_id'))?->name ?? $request->query('class_id')) : null,
                $request->filled('search') ? 'Cari: '.$request->query('search') : null,
            ],
            'daftar-siswa-eraport'
        );
    }

    private function studentListQuery(Request $request)
    {
        $classId = $request->integer('class_id') ?: null;
        $search = trim((string) $request->query('search', ''));

        return Student::query()
            ->with('schoolClass')
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($search, function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(fn ($nested) => $nested->where('full_name', 'like', $like)->orWhere('nisn', 'like', $like));
            });
    }

    public function matrixIndex(Request $request)
    {
        $classes = SchoolClass::withCount('students')->get()
            ->sortBy(fn (SchoolClass $class) => $class->name, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $subjects = Subject::orderBy('name')->get();
        $years = $this->yearOptions();

        $classId = $request->integer('class_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;
        $year = (string) $request->query('academic_year', $this->defaultYear($years));
        $semester = (string) $request->query('semester', 'Ganjil');
        if (! in_array($semester, self::SEMESTERS, true)) {
            $semester = 'Ganjil';
        }

        $selectedClass = $classId ? SchoolClass::find($classId) : null;
        $selectedSubject = $subjectId ? Subject::find($subjectId) : null;
        $rows = collect();

        if ($selectedClass && $selectedSubject) {
            $rows = $this->matrixRows($selectedClass, $selectedSubject, $year, $semester);
        }

        return view('admin.reports.matrix', compact(
            'classes',
            'subjects',
            'years',
            'classId',
            'subjectId',
            'year',
            'semester',
            'selectedClass',
            'selectedSubject',
            'rows'
        ) + ['exportRoute' => 'admin.reports.matrix-export']);
    }

    public function exportMatrix(Request $request)
    {
        $classId = $request->integer('class_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;
        $selectedClass = $classId ? SchoolClass::find($classId) : null;
        $selectedSubject = $subjectId ? Subject::find($subjectId) : null;

        if (! $selectedClass || ! $selectedSubject) {
            return redirect()->route('admin.reports.matrix-index')
                ->with('error', 'Pilih kelas dan mata pelajaran terlebih dahulu sebelum export.');
        }

        $years = $this->yearOptions();
        $year = (string) $request->query('academic_year', $this->defaultYear($years));
        $semester = (string) $request->query('semester', 'Ganjil');
        if (! in_array($semester, self::SEMESTERS, true)) {
            $semester = 'Ganjil';
        }

        $rows = $this->matrixRows($selectedClass, $selectedSubject, $year, $semester)
            ->map(fn ($row) => [
                $row['student']->full_name,
                $row['student']->nisn ?: '—',
                $row['tugas'] ?? '—',
                $row['uts'] ?? '—',
                $row['uas'] ?? '—',
                $row['final'] ?? '—',
                $row['letter'] ?? '—',
            ]);

        $filename = 'nilai-'.strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $selectedClass->name))
            .'-'.strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $selectedSubject->name))
            .'-'.strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $year))
            .'-'.strtolower($semester);

        return $this->exportTable(
            $request,
            'Nilai '.$selectedClass->name.' — '.$selectedSubject->name,
            ['Nama Siswa', 'NISN', 'Tugas', 'UTS', 'UAS', 'Nilai Akhir', 'Predikat'],
            $rows,
            ['Kelas: '.$selectedClass->name, 'Mapel: '.$selectedSubject->name, 'Tahun: '.$year, 'Semester: '.$semester],
            $filename
        );
    }

    private function matrixRows(SchoolClass $class, Subject $subject, string $year, string $semester)
    {
        $students = Student::where('class_id', $class->id)
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();

        $grades = Grade::whereIn('student_id', $students->pluck('id'))
            ->where('subject_id', $subject->id)
            ->where('academic_year', $year)
            ->where('semester', $semester)
            ->whereIn('type', array_keys(self::COMPONENTS))
            ->get()
            ->groupBy('student_id');

        return $students->map(function (Student $student) use ($grades) {
            $byType = $grades->get($student->id, collect())->keyBy('type');
            $tugas = $this->numeric($byType->get('tugas')?->score);
            $uts = $this->numeric($byType->get('uts')?->score);
            $uas = $this->numeric($byType->get('uas')?->score);
            $final = $this->finalScore($tugas, $uts, $uas);

            return [
                'student' => $student,
                'tugas' => $tugas,
                'uts' => $uts,
                'uas' => $uas,
                'final' => $final,
                'letter' => $this->letter($final),
            ];
        });
    }

    public function matrixStore(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(self::SEMESTERS)],
            'scores' => ['required', 'array'],
            'scores.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'scores.*.tugas' => ['nullable', 'numeric', 'between:0,100'],
            'scores.*.uts' => ['nullable', 'numeric', 'between:0,100'],
            'scores.*.uas' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        $saved = 0;

        foreach ($data['scores'] as $row) {
            foreach (array_keys(self::COMPONENTS) as $type) {
                $conditions = [
                    'student_id' => $row['student_id'],
                    'subject_id' => $data['subject_id'],
                    'academic_year' => $data['academic_year'],
                    'semester' => $data['semester'],
                    'type' => $type,
                ];

                $value = $row[$type] ?? null;
                if ($value === null || $value === '') {
                    Grade::where($conditions)->delete();
                    continue;
                }

                Grade::updateOrCreate($conditions, [
                    'score' => $value,
                    'max_score' => 100,
                    'grade_letter' => $this->letter((float) $value),
                ]);
                $saved++;
            }
        }

        return redirect()->route('admin.reports.matrix-index', [
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
            'academic_year' => $data['academic_year'],
            'semester' => $data['semester'],
        ])->with('status', $saved.' nilai disimpan.');
    }

    public function matrixTemplate(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(self::SEMESTERS)],
        ]);

        $class = SchoolClass::findOrFail($data['class_id']);
        $subject = Subject::findOrFail($data['subject_id']);

        $students = Student::where('class_id', $class->id)
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();

        $grades = Grade::whereIn('student_id', $students->pluck('id'))
            ->where('subject_id', $subject->id)
            ->where('academic_year', $data['academic_year'])
            ->where('semester', $data['semester'])
            ->whereIn('type', array_keys(self::COMPONENTS))
            ->get()
            ->groupBy('student_id');

        $filename = 'template-nilai-'
            .preg_replace('/[^A-Za-z0-9]+/', '-', strtolower($class->name))
            .'-'.preg_replace('/[^A-Za-z0-9]+/', '-', strtolower($subject->name))
            .'-'.preg_replace('/[^A-Za-z0-9]+/', '-', strtolower($data['academic_year']))
            .'-'.strtolower($data['semester']).'.csv';

        return response()->streamDownload(function () use ($students, $grades) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NISN', 'Nama Siswa', 'Tugas', 'UTS', 'UAS'], ',', '"', '');

            foreach ($students as $student) {
                $byType = $grades->get($student->id, collect())->keyBy('type');
                $row = [$student->nisn ?? '', $student->full_name];
                foreach (array_keys(self::COMPONENTS) as $type) {
                    $score = $this->numeric($byType->get($type)?->score);
                    $row[] = $score === null ? '' : rtrim(rtrim(number_format($score, 2, '.', ''), '0'), '.');
                }
                fputcsv($out, $row, ',', '"', '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function matrixImport(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(self::SEMESTERS)],
            'file' => ['required', 'file', 'max:2048', function (string $attribute, mixed $value, \Closure $fail) {
                $extension = strtolower((string) $value->getClientOriginalExtension());
                if (! in_array($extension, ['csv', 'txt'], true)) {
                    $fail('File import harus berformat CSV.');
                }
            }],
        ]);

        $students = Student::where('class_id', $data['class_id'])
            ->where('status', 'active')
            ->get();

        $byNisn = $students->filter(fn (Student $s) => filled($s->nisn))
            ->keyBy(fn (Student $s) => trim((string) $s->nisn));
        $byName = $students->keyBy(fn (Student $s) => mb_strtolower(trim($s->full_name)));

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'File import tidak dapat dibaca.');
        }

        $firstLine = (string) fgets($handle);
        rewind($handle);

        $delimiter = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, $delimiter)) {
            $delimiter = ';';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, $delimiter)) {
            $delimiter = "\t";
        }

        $header = fgetcsv($handle, 0, $delimiter, '"', '');
        if (! is_array($header)) {
            fclose($handle);

            return back()->with('error', 'Header file import tidak valid.');
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($header[0] ?? ''));
        $aliases = [
            'nisn' => ['nisn'],
            'nama' => ['nama', 'nama siswa', 'name', 'full_name'],
            'tugas' => ['tugas'],
            'uts' => ['uts'],
            'uas' => ['uas'],
        ];
        $index = [];

        foreach ($header as $i => $label) {
            $normalized = mb_strtolower(trim((string) $label));
            foreach ($aliases as $key => $candidates) {
                if (! in_array($normalized, $candidates, true)) {
                    continue;
                }
                $index[$key] = $i;
                break;
            }
        }

        if (! isset($index['tugas'], $index['uts'], $index['uas'])) {
            fclose($handle);

            return back()->with('error', 'Header file harus berisi kolom Tugas, UTS, dan UAS. Gunakan template yang disediakan.');
        }

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $nisn = isset($index['nisn']) ? trim((string) ($row[$index['nisn']] ?? '')) : '';
            $name = isset($index['nama']) ? trim((string) ($row[$index['nama']] ?? '')) : '';

            $student = $nisn !== '' ? $byNisn->get($nisn) : null;
            if (! $student && $name !== '') {
                $student = $byName->get(mb_strtolower($name));
            }

            if (! $student) {
                $skipped++;
                continue;
            }

            foreach (['tugas', 'uts', 'uas'] as $type) {
                $raw = trim((string) ($row[$index[$type]] ?? ''));
                $conditions = [
                    'student_id' => $student->id,
                    'subject_id' => $data['subject_id'],
                    'academic_year' => $data['academic_year'],
                    'semester' => $data['semester'],
                    'type' => $type,
                ];

                if ($raw === '') {
                    Grade::where($conditions)->delete();
                    continue;
                }

                $value = (float) str_replace(',', '.', $raw);
                if ($value < 0 || $value > 100) {
                    $skipped++;
                    continue;
                }

                Grade::updateOrCreate($conditions, [
                    'score' => $value,
                    'max_score' => 100,
                    'grade_letter' => $this->letter($value),
                ]);
                $imported++;
            }
        }

        fclose($handle);

        return redirect()->route('admin.reports.matrix-index', [
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
            'academic_year' => $data['academic_year'],
            'semester' => $data['semester'],
        ])->with('status', "Import selesai — {$imported} nilai diproses, {$skipped} baris dilewati.");
    }

    public function editStudent(Request $request, Student $student)
    {
        $years = $this->yearOptions();
        $year = (string) $request->query('academic_year', $this->defaultYear($years));
        $semester = (string) $request->query('semester', 'Ganjil');
        if (! in_array($semester, self::SEMESTERS, true)) {
            $semester = 'Ganjil';
        }

        $rows = $this->studentRows($student, $year, $semester);

        return view('admin.reports.edit-student', compact(
            'student',
            'rows',
            'year',
            'semester',
            'years'
        ) + ['exportRoute' => 'admin.reports.student-export', 'exportParams' => ['student' => $student]]);
    }

    public function exportStudent(Request $request, Student $student)
    {
        $years = $this->yearOptions();
        $year = (string) $request->query('academic_year', $this->defaultYear($years));
        $semester = (string) $request->query('semester', 'Ganjil');
        if (! in_array($semester, self::SEMESTERS, true)) {
            $semester = 'Ganjil';
        }

        $rows = $this->studentRows($student, $year, $semester)
            ->map(fn ($row) => [
                $row['subject']->name,
                $row['tugas'] ?? '—',
                $row['uts'] ?? '—',
                $row['uas'] ?? '—',
                $row['final'] ?? '—',
                $row['letter'] ?? '—',
            ]);

        $filename = 'nilai-'.strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $student->full_name))
            .'-'.strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $year))
            .'-'.strtolower($semester);

        return $this->exportTable(
            $request,
            'Nilai Raport — '.$student->full_name,
            ['Mata Pelajaran', 'Tugas', 'UTS', 'UAS', 'Nilai Akhir', 'Predikat'],
            $rows,
            [
                'Siswa: '.$student->full_name,
                'NISN: '.($student->nisn ?: '—'),
                'Kelas: '.($student->schoolClass?->name ?? '—'),
                'Tahun: '.$year,
                'Semester: '.$semester,
            ],
            $filename
        );
    }

    private function studentRows(Student $student, string $year, string $semester)
    {
        $subjects = Subject::orderBy('name')->get();
        $grades = Grade::where('student_id', $student->id)
            ->where('academic_year', $year)
            ->where('semester', $semester)
            ->whereIn('type', array_keys(self::COMPONENTS))
            ->get()
            ->groupBy('subject_id');

        return $subjects->map(function (Subject $subject) use ($grades) {
            $byType = $grades->get($subject->id, collect())->keyBy('type');
            $tugas = $this->numeric($byType->get('tugas')?->score);
            $uts = $this->numeric($byType->get('uts')?->score);
            $uas = $this->numeric($byType->get('uas')?->score);
            $final = $this->finalScore($tugas, $uts, $uas);

            return [
                'subject' => $subject,
                'tugas' => $tugas,
                'uts' => $uts,
                'uas' => $uas,
                'final' => $final,
                'letter' => $this->letter($final),
            ];
        });
    }

    public function updateStudent(Request $request, Student $student)
    {
        $data = $request->validate([
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(self::SEMESTERS)],
            'scores' => ['required', 'array'],
            'scores.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'scores.*.tugas' => ['nullable', 'numeric', 'between:0,100'],
            'scores.*.uts' => ['nullable', 'numeric', 'between:0,100'],
            'scores.*.uas' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        $saved = 0;

        foreach ($data['scores'] as $row) {
            foreach (array_keys(self::COMPONENTS) as $type) {
                $conditions = [
                    'student_id' => $student->id,
                    'subject_id' => $row['subject_id'],
                    'academic_year' => $data['academic_year'],
                    'semester' => $data['semester'],
                    'type' => $type,
                ];

                $value = $row[$type] ?? null;
                if ($value === null || $value === '') {
                    Grade::where($conditions)->delete();
                    continue;
                }

                Grade::updateOrCreate($conditions, [
                    'score' => $value,
                    'max_score' => 100,
                    'grade_letter' => $this->letter((float) $value),
                ]);
                $saved++;
            }
        }

        return redirect()->route('admin.reports.edit-student', [
            'student' => $student,
            'academic_year' => $data['academic_year'],
            'semester' => $data['semester'],
        ])->with('status', 'Nilai siswa berhasil diperbarui.');
    }

    public function show(Request $request, Student $student, DigisensiPortal $portal)
    {
        $years = $this->yearOptions();
        $year = (string) $request->query('academic_year', $this->defaultYear($years));
        $semester = (string) $request->query('semester', 'Ganjil');
        if (! in_array($semester, self::SEMESTERS, true)) {
            $semester = 'Ganjil';
        }

        $rows = $this->studentRows($student, $year, $semester);

        $finals = $rows->pluck('final')->filter(fn ($value) => $value !== null);
        $average = $finals->isNotEmpty() ? round($finals->avg(), 1) : null;

        $attendance = null;
        try {
            if (filled($student->nisn)) {
                $live = $portal->studentByNisn($student->nisn);
                if ($live) {
                    $attendance = $portal->attendanceSnapshot($live);
                }
            }
        } catch (\Throwable) {
            $attendance = null;
        }

        $school = SchoolProfile::current();

        return view('admin.reports.show', compact(
            'student',
            'school',
            'rows',
            'average',
            'year',
            'semester',
            'years',
            'attendance'
        ));
    }

    private function yearOptions()
    {
        $years = AcademicYear::orderByDesc('name')->pluck('name')->unique()->values();

        return $years->isEmpty() ? collect(['2026/2027']) : $years;
    }

    private function defaultYear($years): string
    {
        $active = AcademicYear::where('is_active', true)->value('name');

        return (string) ($active ?: $years->first());
    }

    private function numeric(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }

    private function finalScore(?float $tugas, ?float $uts, ?float $uas): ?float
    {
        return Grade::finalScore(['tugas' => $tugas, 'uts' => $uts, 'uas' => $uas]);
    }

    private function letter(?float $score): ?string
    {
        return Grade::letter($score);
    }
}
