<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClienteBiometricDevice extends Model
{
    use HasFactory;

    protected $table = 'cliente_biometric_devices';

    protected $fillable = [
        'user_id',
        'cliente_id',
        'device_id',
        'device_name',
        'platform',
        'biometric_secret_hash',
        'activo',
        'last_used_at',
    ];

    protected $hidden = [
        'biometric_secret_hash',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }
}
