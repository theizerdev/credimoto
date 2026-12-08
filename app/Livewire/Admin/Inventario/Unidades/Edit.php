<?php

namespace App\Livewire\Admin\Inventario\Unidades;

use App\Models\Empresa;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\Sucursal;
use App\Traits\HandlesMotoUnidadPhotos;
use App\Traits\HasDynamicLayout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Livewire\Component;

class Edit extends Component
{
    use HasDynamicLayout, HandlesMotoUnidadPhotos;

    public MotoUnidad $unidad;
    public $moto_id = '';
    public $vin = '';
    public $numero_motor = '';
    public $numero_chasis = '';
    public $placa = '';
    public $color_especifico = '';
    public $kilometraje = 0;
    public $costo_compra = '';
    public $precio_venta = '';
    public $estado = 'disponible';
    public $condicion = 'nuevo';
    public $fecha_ingreso;
    public $notas = '';
    public $empresa_id = '';
    public $sucursal_id = '';
    public $motos;
    public $empresas;
    public $sucursales = [];

    public function mount(MotoUnidad $unidad): void
    {
        abort_unless(Auth::user()->can('edit moto unidades'), 403);

        $this->unidad = $unidad->load('fotos');
        $this->moto_id = $unidad->moto_id;
        $this->vin = $unidad->vin;
        $this->numero_motor = $unidad->numero_motor;
        $this->numero_chasis = $unidad->numero_chasis;
        $this->placa = $unidad->placa;
        $this->color_especifico = $unidad->color_especifico;
        $this->kilometraje = $unidad->kilometraje;
        $this->costo_compra = $unidad->costo_compra;
        $this->precio_venta = $unidad->precio_venta;
        $this->estado = $unidad->estado;
        $this->condicion = $unidad->condicion;
        $this->fecha_ingreso = $unidad->fecha_ingreso?->format('Y-m-d');
        $this->notas = $unidad->notas;
        $this->empresa_id = $unidad->empresa_id;
        $this->sucursal_id = $unidad->sucursal_id;

        $this->motos = Moto::query()
            ->where('activo', true)
            ->orWhere('id', $unidad->moto_id)
            ->get();
        $this->empresas = Empresa::forUser()->where('status', true)->get();
        $this->sucursales = Sucursal::where('empresa_id', $unidad->empresa_id)->get();
    }

    protected function rules(): array
    {
        return array_merge([
            'moto_id' => 'required|exists:motos,id',
            'vin' => 'nullable|string|max:50',
            'numero_motor' => 'nullable|string|max:50',
            'numero_chasis' => 'nullable|string|max:50',
            'placa' => 'nullable|string|max:20',
            'color_especifico' => 'required|string|max:50',
            'kilometraje' => 'required|integer|min:0',
            'costo_compra' => 'required|numeric|min:0',
            'precio_venta' => 'required|numeric|min:0',
            'estado' => 'required|in:disponible,reservado,vendido,mantenimiento,baja',
            'condicion' => 'required|in:nuevo,usado',
            'fecha_ingreso' => 'required|date',
            'notas' => 'nullable|string|max:500',
            'empresa_id' => 'required|exists:empresas,id',
            'sucursal_id' => 'required|exists:sucursales,id',
        ], $this->reglasFotos(max(0, 10 - $this->unidad->fotos()->count())));
    }

    public function updatedEmpresaId($value): void
    {
        $this->sucursales = Sucursal::where('empresa_id', $value)->get();
        $this->sucursal_id = '';
    }

    public function eliminarFoto(int $fotoId): void
    {
        $foto = $this->unidad->fotos()->findOrFail($fotoId);
        $ruta = $foto->ruta;

        DB::transaction(fn () => $foto->delete());

        $disk = Storage::disk('public');
        if ($disk->exists($ruta) && !$disk->delete($ruta)) {
            throw new RuntimeException('No se pudo eliminar el archivo de la foto.');
        }

        $this->unidad->unsetRelation('fotos');
    }

    public function save()
    {
        $this->validate();

        $this->guardarUnidadConFotos(function (): MotoUnidad {
            $this->unidad->update([
                'moto_id' => $this->moto_id,
                'vin' => $this->vin,
                'numero_motor' => $this->numero_motor,
                'numero_chasis' => $this->numero_chasis,
                'placa' => $this->placa ?: null,
                'color_especifico' => $this->color_especifico,
                'kilometraje' => $this->kilometraje,
                'costo_compra' => $this->costo_compra,
                'precio_venta' => $this->precio_venta,
                'estado' => $this->estado,
                'condicion' => $this->condicion,
                'fecha_ingreso' => $this->fecha_ingreso,
                'notas' => $this->notas,
                'empresa_id' => $this->empresa_id,
                'sucursal_id' => $this->sucursal_id,
            ]);

            return $this->unidad;
        });

        session()->flash('message', 'Unidad actualizada correctamente.');

        return redirect()->route('admin.inventario.unidades.show', $this->unidad->id);
    }

    public function render()
    {
        return view('livewire.admin.inventario.unidades.edit', [
            'fotosGuardadas' => $this->unidad->fotos()->get(),
        ])->layout($this->getLayout());
    }
}
