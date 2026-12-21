<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class AffiliateUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    
    /** Role yang memiliki akses halaman admin dan boleh membuat akun affiliator. */
    public const ADMIN_ROLES = ['admin', 'superadmin'];

    public function isAdmin(): bool
    {
        return in_array($this->role, self::ADMIN_ROLES, true);
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'master_password',
        'role',
        'referral_code',
        'jagotes_kerja_acc_id',
        'jagotes_kuliah_acc_id',
        'linktree_sort'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
    
    protected $casts = [
        'email_verified_at' => 'datetime',
        'linktree_sort' => 'array', 
    ];
}
