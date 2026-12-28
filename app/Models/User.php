<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'verification_code',
        'verification_code_sent_at',
        'empresa_id',
        'sucursal_id',
        'cliente_id',
        'status',
        'two_factor_enabled',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'avatar',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'verification_code',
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
            'two_factor_enabled' => 'boolean',
            'two_factor_recovery_codes' => 'array',
            'verification_code_sent_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Get user initials from their name
     */
    public function getInitialsAttribute()
    {
        $names = explode(' ', trim($this->name));
        
        if (count($names) < 2) {
            // Si solo hay un nombre, devolver la inicial de ese nombre
            return strtoupper(substr($names[0], 0, 1));
        }
        
        // Obtener la inicial del primer nombre
        $firstInitial = strtoupper(substr($names[0], 0, 1));
        
        // Obtener la inicial del primer apellido (última palabra)
        $lastInitial = strtoupper(substr(end($names), 0, 1));
        
        return $firstInitial . $lastInitial;
    }

    /**
     * Generar un código de verificación de 6 dígitos numéricos
     */
    public function generateVerificationCode()
    {
        $code = (string) random_int(100000, 999999);

        // Almacenar el código cifrado
        $this->verification_code = Hash::make($code);
        $this->verification_code_sent_at = Carbon::now();
        $this->save();

        // Devolver el código sin cifrar para enviar
        return $code;
    }

    /**
     * Verificar si el código proporcionado es válido
     */
    public function isVerificationCodeValid($code)
    {
        // Verificar que el código exista y no haya expirado (30 minutos)
        if (!$this->verification_code || !$this->verification_code_sent_at) {
            return false;
        }

        if ($this->verification_code_sent_at->lt(Carbon::now()->subMinutes(30))) {
            return false;
        }

        // Verificar que el código coincida
        return Hash::check($code, $this->verification_code);
    }

    /**
     * Marcar el correo electrónico como verificado
     */
    public function markEmailAsVerified()
    {
        $this->email_verified_at = Carbon::now();
        $this->verification_code = null;
        $this->verification_code_sent_at = null;
        $this->save();
    }

    /**
     * Get the active sessions for the user.
     */
    public function activeSessions()
    {
        return $this->hasMany(ActiveSession::class);
    }

    /**
     * Get the empresa that owns the user.
     */
    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * Get the sucursal that belongs to the user.
     */
    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class);
    }

    /**
     * Get the user's common locations from active sessions
     */
    public function getCommonLocationsAttribute()
    {
        if (method_exists($this, 'sessions')) {
            return $this->sessions()
                ->whereNotNull('location')
                ->select('location')
                ->distinct()
                ->limit(5)
                ->get()
                ->toArray();
        }

        return [];
    }

    /**
     * Get the messages sent by the user.
     */
    public function mensajesEnviados()
    {
        return $this->hasMany(Mensaje::class, 'remitente_id');
    }

    /**
     * Get the messages received by the user.
     */
    public function mensajesRecibidos()
    {
        return $this->belongsToMany(Mensaje::class, 'mensaje_destinatarios', 'user_id', 'mensaje_id')
            ->withPivot('leido', 'leido_en', 'archivado', 'archivado_en')
            ->withTimestamps()
            ->orderBy('created_at', 'desc');
    }

    /**
     * Get the digital library files uploaded by the user.
     */
    public function archivosBiblioteca()
    {
        return $this->hasMany(BibliotecaArchivo::class, 'usuario_subida_id');
    }

    /**
     * Get the digital library files the user is authorized to access.
     */
    public function archivosBibliotecaAutorizados()
    {
        return $this->belongsToMany(BibliotecaArchivo::class, 'biblioteca_archivo_usuario', 'user_id', 'archivo_id')
            ->withTimestamps();
    }

    /**
     * Get the teacher profile for the user.
     */
    public function teacher()
    {
        return $this->hasOne(Teacher::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Administrador');
    }

    public function scopeForUser($query)
    {
        if (auth()->check() && !auth()->user()->hasRole('Super Administrador')) {
            if (auth()->user()->empresa_id) {
                $query->where('empresa_id', auth()->user()->empresa_id);
            }
            if (auth()->user()->sucursal_id) {
                $query->where('sucursal_id', auth()->user()->sucursal_id);
            }
        }
        return $query;
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function deviceTokens()
    {
        return $this->hasMany(UserDeviceToken::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public static function generateUniqueUsername(string $nombre, string $apellido): string
    {
        $firstName = \Illuminate\Support\Str::of($nombre)->trim()->explode(' ')->first();
        $lastName = \Illuminate\Support\Str::of($apellido)->trim()->explode(' ')->first();
        $base = \Illuminate\Support\Str::lower(
            \Illuminate\Support\Str::ascii(mb_substr($firstName, 0, 1) . $lastName)
        );
        $username = $base;
        $suffix = 0;
        while (static::where('username', $username)->exists()) {
            $suffix++;
            $username = $base . $suffix;
        }
        return $username;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'empresa_id', 'sucursal_id', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
