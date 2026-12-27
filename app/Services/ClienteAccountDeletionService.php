<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\ClienteBiometricDevice;
use App\Models\Contrato;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClienteAccountDeletionService
{
    /**
     * Elimina la cuenta de acceso móvil de un cliente cumpliendo con las políticas de Google Play.
     *
     * IMPORTANTE: Nunca llama a $cliente->delete() si existen contratos asociados porque
     * Cliente::boot() realiza soft-delete en cascada de los contratos.
     *
     * @return array{deleted: bool, retained_contract_records: bool, has_active_contracts: bool, message: string}
     */
    public function deleteAccount(User $user, string $password, ?string $reason = null): array
    {
        if (!Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['La contraseña actual es incorrecta.'],
            ]);
        }

        $cliente = $user->cliente_id
            ? Cliente::withoutGlobalScopes()->find($user->cliente_id)
            : null;

        if (!$cliente || !$user->status) {
            throw ValidationException::withMessages([
                'account' => ['No se encontró una cuenta de cliente activa.'],
            ]);
        }

        $hasAnyContracts = Contrato::withoutGlobalScope('multitenancy')
            ->where('cliente_id', $cliente->id)
            ->exists();

        $hasActiveContracts = Contrato::withoutGlobalScope('multitenancy')
            ->where('cliente_id', $cliente->id)
            ->whereIn('estado', ['activo', 'mora', 'reposicion'])
            ->exists();

        $timestamp = time();

        DB::transaction(function () use ($user, $cliente, $hasAnyContracts, $hasActiveContracts, $timestamp): void {
            // 1. Revocar sesiones Sanctum
            $user->tokens()->delete();

            // 2. Eliminar tokens de notificaciones push
            $user->deviceTokens()->delete();

            // 3. Eliminar notificaciones in-app del usuario
            $user->notifications()->delete();

            // 4. Eliminar autorizaciones biométricas del cliente
            ClienteBiometricDevice::query()
                ->where('cliente_id', $cliente->id)
                ->delete();

            // 5. Gestionar el registro de Cliente sin afectar contratos ni contabilidad
            if (!$hasAnyContracts) {
                $cliente->forceFill([
                    'nombre' => 'Cuenta',
                    'apellido' => 'Eliminada',
                    'documento' => 'DEL-' . $cliente->id . '-' . $timestamp,
                    'email' => null,
                    'telefono' => '',
                    'telefono_alternativo' => null,
                    'direccion' => null,
                    'ciudad' => null,
                    'estado_id' => null,
                    'estado_region' => null,
                    'ocupacion' => null,
                    'empresa_trabajo' => null,
                    'ingreso_mensual_estimado' => null,
                    'activo' => false,
                ])->save();

                $cliente->delete();
            } elseif (!$hasActiveContracts) {
                $cliente->update(['activo' => false]);
            }

            // 6. Desactivar y anonimizar el registro User (evita romper FKs como activity_log)
            $user->forceFill([
                'name' => 'Cuenta Eliminada',
                'username' => 'deleted_' . $user->id . '_' . $timestamp,
                'email' => 'deleted_' . $user->id . '_' . $timestamp . '@deleted.local',
                'password' => Hash::make(Str::random(48)),
                'status' => false,
                'cliente_id' => null,
                'remember_token' => null,
                'two_factor_enabled' => false,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
            ])->save();
        });

        return [
            'deleted' => true,
            'retained_contract_records' => $hasAnyContracts,
            'has_active_contracts' => $hasActiveContracts,
            'message' => $hasAnyContracts
                ? 'Tu cuenta de acceso en la app fue eliminada y todas tus sesiones fueron cerradas. Los registros contractuales y de pagos asociados se conservan según obligaciones legales y contables vigentes.'
                : 'Tu cuenta y tus datos personales fueron eliminados correctamente.',
        ];
    }
}
