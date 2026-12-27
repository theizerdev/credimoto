<?php

namespace App\Http\Controllers\Api\V1\Cliente;

use App\Models\Cliente;
use App\Models\ClienteBiometricDevice;
use App\Models\Empresa;
use App\Models\Estado;
use App\Models\Sucursal;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\ClienteAccountDeletionService;
use App\Services\ZonaFinanciamientoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AuthController extends BaseClienteController
{
    public function estados(): JsonResponse
    {
        $estados = Estado::activos()
            ->ordenados()
            ->get(['id', 'codigo', 'nombre', 'capital']);

        return response()->json([
            'data' => $estados,
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $login = trim($validated['login']);

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if (!$user) {
            $clienteByDocumento = $this->findClienteByDocumento($login);

            if ($clienteByDocumento) {
                $user = User::query()
                    ->where('cliente_id', $clienteByDocumento->id)
                    ->orderByDesc('status')
                    ->orderBy('id')
                    ->first();
            }
        }

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        if (!$user->status || !$user->cliente_id) {
            return response()->json([
                'message' => 'Esta cuenta no tiene acceso habilitado para la app de clientes.',
            ], 403);
        }

        $cliente = $user->cliente()->withoutGlobalScopes()->with(['empresa', 'sucursal', 'estado'])->first();

        if (!$cliente || !$cliente->activo) {
            return response()->json([
                'message' => 'Esta cuenta no tiene acceso habilitado para la app de clientes.',
            ], 403);
        }

        $deviceName = trim($validated['device_name'] ?? '') ?: 'mobile-app';
        $token = $user->createToken($deviceName, ['cliente'])->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'must_change_password' => (bool) $user->must_change_password,
                'user' => $this->formatUser($user),
                'cliente' => $this->formatCliente($cliente),
                'empresa' => $this->formatEmpresa($cliente),
                'sucursal' => $this->formatSucursal($cliente),
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'apellido' => ['required', 'string', 'max:120'],
            'tipo_documento' => ['nullable', 'in:CI,V,E,J,P,RIF,Pasaporte'],
            'documento' => ['required', 'string', 'min:5', 'max:30', 'unique:clientes,documento'],
            'telefono' => ['required', 'string', 'min:7', 'max:30'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'direccion' => ['nullable', 'string', 'max:500'],
            'ciudad' => ['nullable', 'string', 'max:100'],
            'estado_id' => ['nullable', 'exists:estados,id'],
            'ocupacion' => ['nullable', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'empresa_id' => ['nullable', 'exists:empresas,id'],
            'sucursal_id' => ['nullable', 'exists:sucursales,id'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $empresa = !empty($validated['empresa_id'])
            ? Empresa::findOrFail((int) $validated['empresa_id'])
            : Empresa::where('status', true)->orderBy('id')->firstOrFail();

        $sucursal = !empty($validated['sucursal_id'])
            ? Sucursal::where('empresa_id', $empresa->id)->find($validated['sucursal_id'])
            : Sucursal::where('empresa_id', $empresa->id)->orderBy('id')->first();

        $estado = !empty($validated['estado_id'])
            ? Estado::find((int) $validated['estado_id'])
            : null;

        [$user, $cliente] = DB::transaction(function () use ($validated, $empresa, $sucursal, $estado): array {
            $cliente = Cliente::create([
                'nombre' => trim($validated['nombre']),
                'apellido' => trim($validated['apellido']),
                'tipo_documento' => $validated['tipo_documento'] ?? 'CI',
                'documento' => trim($validated['documento']),
                'telefono' => trim($validated['telefono']),
                'email' => strtolower(trim($validated['email'])),
                'direccion' => isset($validated['direccion']) ? trim($validated['direccion']) : null,
                'ciudad' => isset($validated['ciudad']) ? trim($validated['ciudad']) : null,
                'estado_id' => $estado?->id,
                'estado_region' => $estado?->nombre,
                'ocupacion' => isset($validated['ocupacion']) ? trim($validated['ocupacion']) : null,
                'activo' => true,
                'empresa_id' => $empresa->id,
                'sucursal_id' => $sucursal?->id,
            ]);

            $username = User::generateUniqueUsername($cliente->nombre, $cliente->apellido);

            $user = User::create([
                'name' => $cliente->nombre_completo,
                'username' => $username,
                'email' => $cliente->email,
                'password' => Hash::make($validated['password']),
                'empresa_id' => $empresa->id,
                'sucursal_id' => $sucursal?->id,
                'cliente_id' => $cliente->id,
                'status' => true,
                'must_change_password' => false,
            ]);

            if (class_exists(Role::class) && Role::where('name', 'Cliente')->exists()) {
                $user->assignRole('Cliente');
            }

            return [$user, $cliente];
        });

        $cliente->load(['empresa', 'sucursal', 'estado']);
        $deviceName = trim($validated['device_name'] ?? '') ?: 'mobile-app';
        $token = $user->createToken($deviceName, ['cliente'])->plainTextToken;

        return response()->json([
            'message' => 'Cuenta creada correctamente.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'must_change_password' => false,
                'user' => $this->formatUser($user),
                'cliente' => $this->formatCliente($cliente),
                'empresa' => $this->formatEmpresa($cliente),
                'sucursal' => $this->formatSucursal($cliente),
            ],
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $pushToken = $request->input('push_token');

        if (is_string($pushToken) && trim($pushToken) !== '') {
            UserDeviceToken::query()
                ->where('user_id', $user->id)
                ->where('token', trim($pushToken))
                ->delete();
        }

        $currentToken = $user->currentAccessToken();
        if ($currentToken) {
            $currentToken->delete();
        }

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->deviceTokens()->delete();

        return response()->json([
            'message' => 'Se cerraron todas las sesiones activas.',
        ]);
    }

    public function deleteAccount(
        Request $request,
        ClienteAccountDeletionService $deletionService
    ): JsonResponse {
        $validated = $request->validate([
            'password' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $deletionService->deleteAccount(
            $request->user(),
            $validated['password'],
            $validated['reason'] ?? null
        );

        return response()->json([
            'message' => $result['message'],
            'data' => [
                'deleted' => $result['deleted'],
                'retained_contract_records' => $result['retained_contract_records'],
                'has_active_contracts' => $result['has_active_contracts'],
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $cliente = $this->resolveCliente($request)->loadMissing(['empresa', 'sucursal', 'estado']);

        return response()->json([
            'data' => [
                'user' => $this->formatUser($user),
                'cliente' => $this->formatCliente($cliente),
                'empresa' => $this->formatEmpresa($cliente),
                'sucursal' => $this->formatSucursal($cliente),
            ],
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $cliente = $this->resolveCliente($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'telefono' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:500'],
            'ciudad' => ['nullable', 'string', 'max:100'],
            'estado_id' => ['nullable', 'exists:estados,id'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $clienteData = [
            'telefono' => $validated['telefono'] ?? $cliente->telefono,
            'direccion' => $validated['direccion'] ?? $cliente->direccion,
        ];

        if (array_key_exists('ciudad', $validated)) {
            $clienteData['ciudad'] = $validated['ciudad'] !== null ? trim((string) $validated['ciudad']) : null;
        }

        if (array_key_exists('estado_id', $validated)) {
            $estado = $validated['estado_id'] ? Estado::find((int) $validated['estado_id']) : null;
            $clienteData['estado_id'] = $estado?->id;
            $clienteData['estado_region'] = $estado?->nombre;
        }

        $cliente->update($clienteData);

        $cliente->refresh()->loadMissing(['empresa', 'sucursal', 'estado']);

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'data' => [
                'user' => $this->formatUser($user->fresh()),
                'cliente' => $this->formatCliente($cliente),
            ],
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'La contraseña actual es incorrecta.',
                'errors' => [
                    'current_password' => ['La contraseña actual es incorrecta.'],
                ],
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        $sessions = $user->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($token) use ($currentTokenId) {
                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'created_at' => $token->created_at?->toIso8601String(),
                    'is_current' => $currentTokenId !== null && $token->id === $currentTokenId,
                ];
            })
            ->values();

        return response()->json([
            'data' => $sessions,
        ]);
    }

    public function revokeSession(Request $request, int $tokenId): JsonResponse
    {
        $token = $request->user()->tokens()->where('id', $tokenId)->first();

        if (!$token) {
            return response()->json([
                'message' => 'Sesión no encontrada.',
            ], 404);
        }

        $token->delete();

        return response()->json([
            'message' => 'Sesión revocada correctamente.',
        ]);
    }

    public function registerPushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['required', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'app_version' => ['nullable', 'string', 'max:30'],
        ]);

        $deviceToken = UserDeviceToken::updateOrCreate(
            ['token' => trim($validated['token'])],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'],
                'device_name' => $validated['device_name'] ?? null,
                'app_version' => $validated['app_version'] ?? null,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Dispositivo registrado correctamente.',
            'data' => [
                'id' => $deviceToken->id,
                'token' => $deviceToken->token,
                'platform' => $deviceToken->platform,
                'device_name' => $deviceToken->device_name,
                'app_version' => $deviceToken->app_version,
                'last_used_at' => $deviceToken->last_used_at?->toIso8601String(),
            ],
        ]);
    }

    public function removePushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        UserDeviceToken::query()
            ->where('user_id', $request->user()->id)
            ->where('token', trim($validated['token']))
            ->delete();

        return response()->json([
            'message' => 'Token de notificaciones eliminado.',
        ]);
    }

    public function biometricDeviceStatus(Request $request): JsonResponse
    {
        $cliente = $this->resolveCliente($request);
        $deviceId = trim((string) $request->query('device_id', ''));

        $devices = ClienteBiometricDevice::query()
            ->where('cliente_id', $cliente->id)
            ->where('activo', true)
            ->orderByDesc('last_used_at')
            ->orderByDesc('updated_at')
            ->get();

        $currentDevice = $deviceId !== ''
            ? $devices->firstWhere('device_id', $deviceId)
            : null;

        return response()->json([
            'data' => [
                'authorized' => $currentDevice !== null,
                'current_device' => $currentDevice ? [
                    'id' => $currentDevice->id,
                    'device_id' => $currentDevice->device_id,
                    'device_name' => $currentDevice->device_name,
                    'platform' => $currentDevice->platform,
                    'last_used_at' => $currentDevice->last_used_at?->toIso8601String(),
                    'created_at' => $currentDevice->created_at?->toIso8601String(),
                ] : null,
                'devices' => $devices->map(fn (ClienteBiometricDevice $d) => [
                    'id' => $d->id,
                    'device_id' => $d->device_id,
                    'device_name' => $d->device_name,
                    'platform' => $d->platform,
                    'is_current' => $deviceId !== '' && $d->device_id === $deviceId,
                    'last_used_at' => $d->last_used_at?->toIso8601String(),
                    'created_at' => $d->created_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    public function enableBiometric(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => ['required', 'string', 'min:8', 'max:120'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'platform' => ['nullable', 'in:android,ios,web'],
        ]);

        $user = $request->user();
        $cliente = $this->resolveCliente($request);
        $deviceId = trim($validated['device_id']);
        $deviceName = trim((string) ($validated['device_name'] ?? '')) ?: 'Dispositivo móvil';
        $platform = $validated['platform'] ?? 'android';

        // Generate a fresh cryptographically strong secret (stored hashed in DB, returned once to device SecureStore)
        $plainSecret = Str::random(64);
        $secretHash = hash('sha256', $plainSecret);

        $record = ClienteBiometricDevice::updateOrCreate(
            [
                'cliente_id' => $cliente->id,
                'device_id' => $deviceId,
            ],
            [
                'user_id' => $user->id,
                'device_name' => $deviceName,
                'platform' => $platform,
                'biometric_secret_hash' => $secretHash,
                'activo' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Acceso biométrico activado y dispositivo autorizado correctamente.',
            'data' => [
                'id' => $record->id,
                'cliente_id' => $cliente->id,
                'cliente_nombre' => $cliente->nombre_completo,
                'device_id' => $record->device_id,
                'device_name' => $record->device_name,
                'platform' => $record->platform,
                'biometric_secret' => $plainSecret,
                'authorized' => true,
            ],
        ], 201);
    }

    public function disableBiometric(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => ['required', 'string', 'max:120'],
        ]);

        $cliente = $this->resolveCliente($request);

        ClienteBiometricDevice::query()
            ->where('cliente_id', $cliente->id)
            ->where('device_id', trim($validated['device_id']))
            ->delete();

        return response()->json([
            'message' => 'Acceso biométrico desactivado para este dispositivo.',
        ]);
    }

    public function biometricStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cliente_id' => ['required', 'integer'],
            'device_id' => ['required', 'string', 'max:120'],
        ]);

        $record = ClienteBiometricDevice::query()
            ->where('cliente_id', (int) $validated['cliente_id'])
            ->where('device_id', trim($validated['device_id']))
            ->where('activo', true)
            ->first();

        if (!$record) {
            return response()->json([
                'data' => [
                    'authorized' => false,
                ],
            ]);
        }

        $user = $record->user;
        $cliente = Cliente::withoutGlobalScopes()->find($record->cliente_id);

        if (!$user || !$user->status || !$cliente || !$cliente->activo) {
            return response()->json([
                'data' => [
                    'authorized' => false,
                ],
            ]);
        }

        return response()->json([
            'data' => [
                'authorized' => true,
                'cliente_id' => $cliente->id,
                'cliente_nombre' => $cliente->nombre_completo,
                'device_name' => $record->device_name,
                'last_used_at' => $record->last_used_at?->toIso8601String(),
            ],
        ]);
    }

    public function biometricLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cliente_id' => ['required', 'integer'],
            'device_id' => ['required', 'string', 'max:120'],
            'biometric_secret' => ['required', 'string', 'min:32', 'max:128'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $record = ClienteBiometricDevice::query()
            ->where('cliente_id', (int) $validated['cliente_id'])
            ->where('device_id', trim($validated['device_id']))
            ->where('activo', true)
            ->first();

        $providedHash = hash('sha256', $validated['biometric_secret']);

        if (!$record || !hash_equals($record->biometric_secret_hash, $providedHash)) {
            return response()->json([
                'message' => 'Este dispositivo no está autorizado para acceso biométrico. Inicia sesión con tu contraseña.',
            ], 401);
        }

        $user = $record->user;
        $cliente = Cliente::withoutGlobalScopes()
            ->with(['empresa', 'sucursal', 'estado'])
            ->find($record->cliente_id);

        if (!$user || !$user->status || !$cliente || !$cliente->activo) {
            return response()->json([
                'message' => 'Esta cuenta no tiene acceso habilitado para la app de clientes.',
            ], 403);
        }

        $record->update([
            'last_used_at' => now(),
            'device_name' => trim((string) ($validated['device_name'] ?? '')) ?: $record->device_name,
        ]);

        $tokenName = ($record->device_name ?: 'mobile-app') . ' (Biométrico)';
        $token = $user->createToken($tokenName, ['cliente'])->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'must_change_password' => (bool) $user->must_change_password,
                'user' => $this->formatUser($user),
                'cliente' => $this->formatCliente($cliente),
                'empresa' => $this->formatEmpresa($cliente),
                'sucursal' => $this->formatSucursal($cliente),
            ],
        ]);
    }

    private function findClienteByDocumento(string $input): ?Cliente
    {
        $exact = Cliente::withoutGlobalScopes()
            ->where('documento', $input)
            ->first();

        if ($exact) {
            return $exact;
        }

        // Normalize input: remove dots, dashes, spaces, and optional Venezuelan prefix (V, E, J, P, CI)
        $clean = preg_replace('/[\s.\-]+/', '', strtoupper($input)) ?? '';
        $digitsOnly = preg_replace('/^(?:CI|[VEJP])/', '', $clean) ?? '';

        if ($clean === '' && $digitsOnly === '') {
            return null;
        }

        $candidates = [$clean, $digitsOnly];
        if ($digitsOnly !== '' && ctype_digit($digitsOnly)) {
            $candidates[] = 'V' . $digitsOnly;
            $candidates[] = 'E' . $digitsOnly;
            $candidates[] = 'CI' . $digitsOnly;
        }
        $candidates = array_values(array_unique(array_filter($candidates)));

        return Cliente::withoutGlobalScopes()
            ->where(function ($query) use ($candidates): void {
                foreach ($candidates as $candidate) {
                    $query->orWhereRaw(
                        "UPPER(REPLACE(REPLACE(REPLACE(documento, '.', ''), '-', ''), ' ', '')) = ?",
                        [$candidate]
                    );
                }
            })
            ->first();
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'must_change_password' => (bool) $user->must_change_password,
            'created_at' => $user->created_at?->toDateString(),
        ];
    }

    private function formatCliente(Cliente $cliente): array
    {
        return [
            'id' => $cliente->id,
            'nombre' => $cliente->nombre,
            'apellido' => $cliente->apellido,
            'nombre_completo' => $cliente->nombre_completo,
            'tipo_documento' => $cliente->tipo_documento,
            'documento' => $cliente->documento,
            'telefono' => $cliente->telefono,
            'email' => $cliente->email,
            'direccion' => $cliente->direccion,
            'ciudad' => $cliente->ciudad,
            'estado_id' => $cliente->estado_id,
            'estado_region' => $cliente->estado?->nombre ?? $cliente->estado_region,
            'estado' => $cliente->estado ? [
                'id' => $cliente->estado->id,
                'codigo' => $cliente->estado->codigo,
                'nombre' => $cliente->estado->nombre,
            ] : null,
            'politica_financiamiento' => app(ZonaFinanciamientoService::class)->getPolicyForCliente($cliente),
        ];
    }

    private function formatEmpresa(Cliente $cliente): ?array
    {
        $empresa = $cliente->empresa;

        if (!$empresa) {
            return null;
        }

        return [
            'id' => $empresa->id,
            'nombre' => $empresa->razon_social,
            'rif' => $empresa->documento,
            'telefono' => $empresa->telefono,
            'whatsapp_phone' => $empresa->whatsapp_phone,
            'email' => $empresa->email,
        ];
    }

    private function formatSucursal(Cliente $cliente): ?array
    {
        $sucursal = $cliente->sucursal;

        if (!$sucursal) {
            return null;
        }

        return [
            'id' => $sucursal->id,
            'nombre' => $sucursal->nombre,
            'telefono' => $sucursal->telefono,
            'direccion' => $sucursal->direccion,
        ];
    }
}
