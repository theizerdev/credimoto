<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Estado extends Model
{
    use HasFactory;

    protected $table = 'estados';

    protected $fillable = [
        'pais_id',
        'codigo',
        'nombre',
        'capital',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function pais()
    {
        return $this->belongsTo(Pais::class, 'pais_id');
    }

    public function clientes()
    {
        return $this->hasMany(Cliente::class, 'estado_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeOrdenados($query)
    {
        return $query->orderBy('nombre');
    }

    /**
     * Listado oficial vigente de las entidades federales de Venezuela.
     *
     * @return array<int, array{codigo: string, nombre: string, capital: string}>
     */
    public static function venezuelaDefaults(): array
    {
        return [
            ['codigo' => 'VE-Z', 'nombre' => 'Amazonas', 'capital' => 'Puerto Ayacucho'],
            ['codigo' => 'VE-B', 'nombre' => 'Anzoátegui', 'capital' => 'Barcelona'],
            ['codigo' => 'VE-C', 'nombre' => 'Apure', 'capital' => 'San Fernando de Apure'],
            ['codigo' => 'VE-D', 'nombre' => 'Aragua', 'capital' => 'Maracay'],
            ['codigo' => 'VE-E', 'nombre' => 'Barinas', 'capital' => 'Barinas'],
            ['codigo' => 'VE-F', 'nombre' => 'Bolívar', 'capital' => 'Ciudad Bolívar'],
            ['codigo' => 'VE-G', 'nombre' => 'Carabobo', 'capital' => 'Valencia'],
            ['codigo' => 'VE-H', 'nombre' => 'Cojedes', 'capital' => 'San Carlos'],
            ['codigo' => 'VE-Y', 'nombre' => 'Delta Amacuro', 'capital' => 'Tucupita'],
            ['codigo' => 'VE-W', 'nombre' => 'Dependencias Federales', 'capital' => 'Gran Roque'],
            ['codigo' => 'VE-A', 'nombre' => 'Distrito Capital', 'capital' => 'Caracas'],
            ['codigo' => 'VE-I', 'nombre' => 'Falcón', 'capital' => 'Coro'],
            ['codigo' => 'VE-J', 'nombre' => 'Guárico', 'capital' => 'San Juan de los Morros'],
            ['codigo' => 'VE-X', 'nombre' => 'La Guaira', 'capital' => 'La Guaira'],
            ['codigo' => 'VE-K', 'nombre' => 'Lara', 'capital' => 'Barquisimeto'],
            ['codigo' => 'VE-L', 'nombre' => 'Mérida', 'capital' => 'Mérida'],
            ['codigo' => 'VE-M', 'nombre' => 'Miranda', 'capital' => 'Los Teques'],
            ['codigo' => 'VE-N', 'nombre' => 'Monagas', 'capital' => 'Maturín'],
            ['codigo' => 'VE-O', 'nombre' => 'Nueva Esparta', 'capital' => 'La Asunción'],
            ['codigo' => 'VE-P', 'nombre' => 'Portuguesa', 'capital' => 'Guanare'],
            ['codigo' => 'VE-R', 'nombre' => 'Sucre', 'capital' => 'Cumaná'],
            ['codigo' => 'VE-S', 'nombre' => 'Táchira', 'capital' => 'San Cristóbal'],
            ['codigo' => 'VE-T', 'nombre' => 'Trujillo', 'capital' => 'Trujillo'],
            ['codigo' => 'VE-U', 'nombre' => 'Yaracuy', 'capital' => 'San Felipe'],
            ['codigo' => 'VE-V', 'nombre' => 'Zulia', 'capital' => 'Maracaibo'],
        ];
    }
}
