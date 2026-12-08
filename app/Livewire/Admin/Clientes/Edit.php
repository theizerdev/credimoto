<?php

namespace App\Livewire\Admin\Clientes;

use App\Traits\HasDynamicLayout;
use Livewire\Component;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Estado;

class Edit extends Component
{
    use HasDynamicLayout;

    public $cliente;
    public $empresa_id = '';
    public $nombre = '';
    public $apellido = '';
    public $documento = '';
    public $tipo_documento = 'CI';
    public $email = '';
    public $telefono = '';
    public $telefono_alternativo = '';
    public $direccion = '';
    public $ciudad = '';
    public $estado_id = '';
    public $estado_region = '';
    public $ocupacion = '';
    public $empresa_trabajo = '';
    public $ingreso_mensual_estimado = '';
    public $activo = true;

    public $empresas;
    public $estados = [];

    protected $rules = [
        'empresa_id' => 'required|exists:empresas,id',
        'nombre' => 'required|string|max:255',
        'apellido' => 'required|string|max:255',
        'documento' => 'required|string|max:50',
        'tipo_documento' => 'required|string|max:20',
        'email' => 'nullable|email|max:255',
        'telefono' => 'required|string|max:20',
        'telefono_alternativo' => 'nullable|string|max:20',
        'direccion' => 'nullable|string',
        'ciudad' => 'nullable|string|max:100',
        'estado_id' => 'nullable|exists:estados,id',
        'estado_region' => 'nullable|string|max:100',
        'ocupacion' => 'nullable|string|max:255',
        'empresa_trabajo' => 'nullable|string|max:255',
        'ingreso_mensual_estimado' => 'nullable|numeric|min:0',
        'activo' => 'boolean',
    ];

    public function mount(Cliente $cliente)
    {
        $this->cliente = $cliente;
        $this->empresa_id = $cliente->empresa_id;
        $this->nombre = $cliente->nombre;
        $this->apellido = $cliente->apellido;
        $this->documento = $cliente->documento;
        $this->tipo_documento = $cliente->tipo_documento;
        $this->email = $cliente->email;
        $this->telefono = $cliente->telefono;
        $this->telefono_alternativo = $cliente->telefono_alternativo;
        $this->direccion = $cliente->direccion;
        $this->ciudad = $cliente->ciudad;
        $this->estado_id = $cliente->estado_id ?? '';
        $this->estado_region = $cliente->estado_region;
        $this->ocupacion = $cliente->ocupacion;
        $this->empresa_trabajo = $cliente->empresa_trabajo;
        $this->ingreso_mensual_estimado = $cliente->ingreso_mensual_estimado;
        $this->activo = $cliente->activo;

        $this->empresas = Empresa::forUser()->where('status', true)->get();
        $this->estados = Estado::activos()->ordenados()->get();
    }

    public function save()
    {
        $this->validate([
            'documento' => 'required|string|max:50|unique:clientes,documento,' . $this->cliente->id,
        ] + $this->rules);

        $estado = $this->estado_id ? Estado::find($this->estado_id) : null;

        $this->cliente->update([
            'empresa_id' => $this->empresa_id,
            'nombre' => $this->nombre,
            'apellido' => $this->apellido,
            'documento' => $this->documento,
            'tipo_documento' => $this->tipo_documento,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'telefono_alternativo' => $this->telefono_alternativo,
            'direccion' => $this->direccion,
            'ciudad' => $this->ciudad,
            'estado_id' => $estado?->id,
            'estado_region' => $estado?->nombre ?? $this->estado_region,
            'ocupacion' => $this->ocupacion,
            'empresa_trabajo' => $this->empresa_trabajo,
            'ingreso_mensual_estimado' => $this->ingreso_mensual_estimado ?: null,
            'activo' => $this->activo,
        ]);

        session()->flash('message', 'Cliente actualizado correctamente.');

        return redirect()->route('admin.clientes.index');
    }

    public function render()
    {
        return view('livewire.admin.clientes.edit')->layout($this->getLayout());
    }
}
