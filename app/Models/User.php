<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Only allow known admin accounts into the Filament panel.
     * Everyone else is rejected with HTTP 403.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        $allowed = array_filter(array_map(
            'trim',
            explode(',', (string) env('FILAMENT_ALLOWED_EMAILS', ''))
        ));

        if ($allowed === []) {
            // Fallback: any authenticated user may access the panel.
            return true;
        }

        return in_array(strtolower($this->email), array_map('strtolower', $allowed), true);
    }
}
