<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_BM = 'bm';

    public const ROLE_ADM = 'adm';

    public const ROLE_ADDITIONAL_ACCOUNT = 'additional_account';

    public const ROLE_CAA_OFFICER = 'caa_officer';

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'allotted_userid',
        'password',
        'department_id',
        'role',
        'status',
        'profile_image',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $user): void {
            if ($user->isForceDeleting()) {
                return;
            }

            // Free unique login keys so soft-deleted users are not reused/recognized.
            $dirty = false;

            if (filled($user->email) && ! str_starts_with((string) $user->email, 'deleted+')) {
                $user->email = 'deleted+'.$user->getKey().'.'.$user->email;
                $dirty = true;
            }

            if (filled($user->allotted_userid) && ! str_contains((string) $user->allotted_userid, '__deleted_')) {
                $suffix = '__deleted_'.$user->getKey();
                $base = (string) $user->allotted_userid;
                $maxBase = max(1, 120 - strlen($suffix));
                $user->allotted_userid = substr($base, 0, $maxBase).$suffix;
                $dirty = true;
            }

            if ($dirty) {
                $user->saveQuietly();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_BM => 'BM',
            self::ROLE_ADM => 'ADM',
            self::ROLE_ADDITIONAL_ACCOUNT => 'Additional Account',
            self::ROLE_CAA_OFFICER => 'CAA Officer',
        ];
    }

    public function roleLabel(): string
    {
        return self::roleOptions()[$this->role] ?? 'Super Admin';
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdditionalAccount(): bool
    {
        return $this->role === self::ROLE_ADDITIONAL_ACCOUNT;
    }

    public function isCaaOfficer(): bool
    {
        return $this->role === self::ROLE_CAA_OFFICER;
    }

    /**
     * Staff roles that see the full admin portal menus.
     */
    public function canAccessAdminMenus(): bool
    {
        return ! $this->isAdditionalAccount() && ! $this->isCaaOfficer();
    }

    /**
     * Super Admin, BM, and ADM can view every public grievance ticket.
     */
    public function canViewAllGrievances(): bool
    {
        return in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_BM,
            self::ROLE_ADM,
        ], true);
    }

    public function canAccessGrievances(): bool
    {
        return $this->canViewAllGrievances() || $this->isAdditionalAccount();
    }

    /**
     * Super Admin, BM, and ADM can view every progress report for generation.
     */
    public function canViewAllProgressReports(): bool
    {
        return in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_BM,
            self::ROLE_ADM,
        ], true);
    }

    /**
     * Super Admin and Additional Account can add/update daily progress reports.
     */
    public function canManageProgressReports(): bool
    {
        return $this->isAdmin() || $this->isAdditionalAccount();
    }

    public function canAccessProgressReports(): bool
    {
        return $this->canViewAllProgressReports() || $this->isAdditionalAccount();
    }

    /**
     * Super Admin, BM, and ADM can view every meeting resolution.
     */
    public function canViewAllMeetingResolutions(): bool
    {
        return in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_BM,
            self::ROLE_ADM,
        ], true);
    }

    /**
     * Super Admin, BM, and ADM can manage meeting points, attendance, and PDFs.
     */
    public function canManageMeetingResolutions(): bool
    {
        return $this->canViewAllMeetingResolutions();
    }

    public function canAccessMeetingResolutions(): bool
    {
        return $this->canViewAllMeetingResolutions() || $this->isAdditionalAccount();
    }

    /**
     * Super Admin, BM, and ADM can view every pending task.
     */
    public function canViewAllPendingTasks(): bool
    {
        return in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_BM,
            self::ROLE_ADM,
        ], true);
    }

    /**
     * Super Admin, BM, and ADM can create and assign pending tasks.
     */
    public function canManagePendingTasks(): bool
    {
        return $this->canViewAllPendingTasks();
    }

    public function canAccessPendingTasks(): bool
    {
        return $this->canViewAllPendingTasks() || $this->isAdditionalAccount();
    }

    /**
     * Super Admin, BM, ADM, Additional Account, and CAA Officer can view CAA Operation records.
     */
    public function canAccessCaaOperations(): bool
    {
        return in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_BM,
            self::ROLE_ADM,
            self::ROLE_ADDITIONAL_ACCOUNT,
            self::ROLE_CAA_OFFICER,
        ], true);
    }

    /**
     * Super Admin, BM, ADM, and Additional Account can import sheets and delete CAA records.
     */
    public function canManageCaaOperations(): bool
    {
        return in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_BM,
            self::ROLE_ADM,
            self::ROLE_ADDITIONAL_ACCOUNT,
        ], true);
    }

    /**
     * Managers and CAA Officers can update CAA File Status (bulk / selected).
     */
    public function canUpdateCaaStatus(): bool
    {
        return $this->canManageCaaOperations() || $this->isCaaOfficer();
    }

    /**
     * Allotted Userid used to scope CAA Form records for this officer.
     */
    public function caaAssignedUserid(): ?string
    {
        if (! $this->isCaaOfficer()) {
            return null;
        }

        return filled($this->allotted_userid) ? (string) $this->allotted_userid : null;
    }

    public function hasProfileImage(): bool
    {
        return filled($this->profile_image);
    }

    public function profileImageUrl(): ?string
    {
        if (! $this->hasProfileImage()) {
            return null;
        }

        return asset('storage/'.$this->profile_image);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
