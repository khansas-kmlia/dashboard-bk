<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'nip', 'email', 'role', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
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
            'role' => UserRole::class,
        ];
    }

    /**
     * Check if the user has one of the given roles.
     *
     * @param  UserRole|string  ...$roles
     */
    public function hasRole(UserRole|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $roleValue = $role instanceof UserRole ? $role->value : $role;
            if ($this->role->value === $roleValue) {
                return true;
            }
        }

        return false;
    }

    /**
     * Super Admin only: can manage user accounts and master data.
     */
    public function canManageUsers(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin);
    }

    /**
     * Super Admin, Psikologi, Staff: can access and manage Identitas.
     */
    public function canAccessIdentitas(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin, UserRole::Psikologi, UserRole::Staff);
    }

    /**
     * Super Admin, Psikologi, Staff: can access and record counseling schedules.
     */
    public function canAccessSchedules(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin, UserRole::Psikologi, UserRole::Staff);
    }

    /**
     * Super Admin, Psikologi, Staff: can open the create form and submit new counseling records.
     */
    public function canCreateCounselingCases(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin, UserRole::Psikologi, UserRole::Staff);
    }

    /**
     * Super Admin & Psikologi: full access to edit/delete counseling cases, results, follow-up & categories.
     */
    public function canManageCounselingCases(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin, UserRole::Psikologi);
    }

    /**
     * Super Admin & Psikologi: may view all cases, counseling results, and print official sheets.
     */
    public function canAccessRekap(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin, UserRole::Psikologi);
    }

    /**
     * Super Admin, Psikologi, Staff, Kepala Unit Bimbingan Konseling: access BK reports.
     */
    public function canAccessLaporan(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin, UserRole::Psikologi, UserRole::Staff, UserRole::Atasan);
    }
}
