<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\DigisensiPortal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly DigisensiPortal $portal)
    {
    }

    public function showLogin(Request $request)
    {
        if ($request->session()->has('portal.user')) {
            return redirect()->route('portal.dashboard');
        }

        $roleQuery = $request->query('role');
        $role = in_array($roleQuery, ['wali', 'guru'], true) ? $roleQuery : 'siswa';

        return view('portal.login', [
            'role' => $role,
            'schoolName' => $this->portal->schoolName(),
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'role' => ['required', 'in:siswa,wali,guru'],
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $key = 'portal-login|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'identifier' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $account = match ($data['role']) {
            'wali' => $this->portal->authenticateWali($data['identifier'], $data['password']),
            'guru' => $this->portal->authenticateGuru($data['identifier'], $data['password']),
            default => $this->portal->authenticateSiswa($data['identifier'], $data['password']),
        };

        if (! $account) {
            RateLimiter::hit($key, 60);

            $errorMsg = match ($data['role']) {
                'wali' => 'Email atau password wali murid salah.',
                'guru' => 'NIP atau password salah.',
                default => 'NISN atau password salah.',
            };

            throw ValidationException::withMessages([
                'identifier' => $errorMsg,
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();
        $request->session()->put('portal.user', $account);
        $request->session()->put('portal.password', $data['password']);

        return redirect()->intended(route('portal.dashboard'));
    }


    public function showRoleLogin(Request $request, string $role)
    {
        abort_unless(in_array($role, ["siswa", "guru", "wali"], true), 404);

        if ($request->session()->has("portal.user")) {
            return redirect()->route("portal.dashboard");
        }

        $roleLabel = match ($role) {
            "guru" => "Guru",
            "wali" => "Wali Murid",
            default => "Siswa",
        };

        return view("portal.login-role", [
            "role" => $role,
            "roleLabel" => $roleLabel,
            "schoolName" => $this->portal->schoolName(),
            "brandUrl" => route("login.portal", ["role" => $role]),
        ]);
    }

    public function loginRole(Request $request, string $role)
    {
        abort_unless(in_array($role, ["siswa", "guru", "wali"], true), 404);

        $data = $request->validate([
            "identifier" => ["required", "string", "max:120"],
            "password" => ["required", "string", "max:200"],
        ]);

        $key = "portal-login|".$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                "identifier" => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $account = match ($role) {
            "wali" => $this->portal->authenticateWali($data["identifier"], $data["password"]),
            "guru" => $this->portal->authenticateGuru($data["identifier"], $data["password"]),
            default => $this->portal->authenticateSiswa($data["identifier"], $data["password"]),
        };

        if (! $account) {
            RateLimiter::hit($key, 60);

            $errorMsg = match ($role) {
                "wali" => "Email atau password wali murid salah.",
                "guru" => "NIP atau password salah.",
                default => "NISN atau password salah.",
            };

            throw ValidationException::withMessages([
                "identifier" => $errorMsg,
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();
        $request->session()->put("portal.user", $account);
        $request->session()->put("portal.password", $data["password"]);

        return redirect()->intended(route("portal.dashboard"));
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['portal.user', 'portal.password']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }
}
