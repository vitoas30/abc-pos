<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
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
        ];
    }

    /**
     * The roles that belong to the user.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Check if the user has a specific role.
     *
     * @param string $roleName
     * @return bool
     */
    public function hasRole(string $roleName): bool
    {
        foreach ($this->roles as $role) {
            if ($role->name === $roleName) {
                return true;
            }
        }
        return false;
    }

    public function userAllowances()
    {
        return $this->hasMany(UserAllowance::class);
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }

    public function employeeType()
    {
        return $this->belongsTo(EmployeeType::class, 'employee_type_id');
    }

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function contracts()
    {
        return $this->hasOne(EmployeeContract::class, 'user_id', 'id');
    }

    public function latestContract()
    {
        return $this->hasOne(EmployeeContract::class, 'user_id', 'id')
            ->orderByRaw('is_active DESC')
            ->orderBy('id', 'DESC')
            ->limit(1);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function hasPermission($name)
    {
        if (!$this->position || !$this->position->category) {
            return false;
        }

        return \App\Models\Permission::where('position_id', $this->position->category_id)
            ->where('name', $name)
            ->exists();
    }

    public function canAccessMenu($menuName)
    {
        if (!$this->position || !$this->position->category) {
            return false;
        }

        return \App\Models\Permission::where('position_id', $this->position->category_id)
            ->whereHas('menu', function ($q) use ($menuName) {
                $q->where('name', $menuName);
            })
            ->exists();
    }
}
