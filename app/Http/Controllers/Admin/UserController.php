<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use ExportsTables;

    public function index()
    {
        $rows = User::orderBy('name')->paginate(25);
        $columns = $this->tableColumns();

        return view('admin.crud.index', [
            'title' => 'Pengguna Admin',
            'subtitle' => 'Akun yang boleh masuk ke panel admin. Portal siswa/wali memakai akun Digisensi, bukan tabel ini.',
            'columns' => $columns,
            'rows' => $rows,
            'search' => '',
            'searchPlaceholder' => null,
            'filters' => [],
            'sort' => 'name',
            'dir' => 'asc',
            'exportRoute' => 'admin.users.export',
            'editUrl' => fn (User $u) => route('admin.users.edit', $u),
            'createUrl' => route('admin.users.create'),
        ]);
    }

    public function export()
    {
        $users = User::orderBy('name')->get();
        $columns = $this->tableColumns();

        return $this->exportTable(
            request(),
            'Pengguna Admin',
            $this->exportHeaders($columns),
            $this->exportRows($columns, $users),
            [],
            'pengguna-admin'
        );
    }

    private function tableColumns(): array
    {
        return [
            ['label' => 'Nama', 'value' => fn (User $u) => $u->name, 'class' => 'strong'],
            ['label' => 'Email', 'value' => fn (User $u) => $u->email],
            ['label' => 'Dibuat', 'value' => fn (User $u) => $u->created_at?->translatedFormat('d M Y H:i') ?? '—', 'class' => 'tiny'],
            ['label' => 'Akses', 'badge' => fn () => ['label' => 'Admin', 'tone' => 'info']],
        ];
    }

    public function create()
    {
        return $this->form(new User());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($data);

        \Illuminate\Support\Facades\DB::table('pegawai')->updateOrInsert(
            ['email' => $data['email']],
            [
                'nama_lengkap' => $data['name'],
                'password' => $data['password'],
                'jabatan' => 'guru',
                'active' => 'Y',
                'tanggal_registrasi' => now(),
                'tanggal_login' => now(),
            ]
        );

        return redirect()->route('admin.users.index')->with('status', 'Pengguna admin ditambahkan.');
    }

    public function edit(User $user)
    {
        return $this->form($user);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('status', 'Pengguna admin diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();

        return back()->with('status', 'Pengguna admin dihapus.');
    }

    private function form(User $model)
    {
        return view('admin.crud.form', [
            'title' => $model->exists ? 'Ubah Pengguna' : 'Tambah Pengguna',
            'subtitle' => $model->exists ? $model->email : 'Akun admin baru',
            'model' => $model,
            'action' => $model->exists ? route('admin.users.update', $model) : route('admin.users.store'),
            'method' => $model->exists ? 'PUT' : 'POST',
            'backUrl' => route('admin.users.index'),
            'deleteUrl' => $model->exists ? route('admin.users.destroy', $model) : null,
            'fields' => [
                ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'maxlength' => 100],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
                [
                    'name' => 'password',
                    'label' => $model->exists ? 'Password baru' : 'Password',
                    'type' => 'password',
                    'required' => ! $model->exists,
                    'help' => $model->exists ? 'Biarkan kosong bila tidak ingin mengganti password.' : 'Minimal 8 karakter.',
                ],
                [
                    'name' => 'password_confirmation',
                    'label' => 'Ulangi password',
                    'type' => 'password',
                    'required' => ! $model->exists,
                    'help' => 'Ketik ulang password di atas.',
                ],
            ],
        ]);
    }
}
