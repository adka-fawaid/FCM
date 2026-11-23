<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'mst_anggota';

    protected $primaryKey = 'id_anggota';

    public $timestamps = false;

    protected $fillable = [
        'nik',
        'nama',
        'jenis_kelamin',
        'email',
        'status_hapus',
        'freeze',
        'password_hash',
        'role',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'status_hapus' => 'boolean',
        'freeze' => 'boolean',
    ];

    /**
     * Custom password column for Laravel Authentication.
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }
}
