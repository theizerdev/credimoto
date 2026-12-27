<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\ClienteAccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function privacy(): View
    {
        return view('legal.privacy', [
            'company' => $this->companyInfo(),
        ]);
    }

    public function terms(): View
    {
        return view('legal.terms', [
            'company' => $this->companyInfo(),
        ]);
    }

    public function deleteAccountForm(): View
    {
        return view('legal.delete-account', [
            'company' => $this->companyInfo(),
        ]);
    }

    public function deleteAccountSubmit(
        Request $request,
        ClienteAccountDeletionService $deletionService
    ): RedirectResponse {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'confirm_deletion' => ['accepted'],
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'login.required' => 'Ingresa tu cédula, usuario o correo electrónico.',
            'password.required' => 'Ingresa tu contraseña actual.',
            'confirm_deletion.accepted' => 'Debes confirmar que deseas eliminar tu cuenta.',
        ]);

        $login = trim($validated['login']);

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if (!$user) {
            $clienteByDocumento = Cliente::withoutGlobalScopes()
                ->where('documento', $login)
                ->first();

            if ($clienteByDocumento) {
                $user = User::query()->where('cliente_id', $clienteByDocumento->id)->first();
            }
        }

        if (!$user || !$user->status || !$user->cliente_id || !Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors(['login' => 'Credenciales inválidas o cuenta no activa.'])
                ->withInput($request->only('login', 'reason'));
        }

        $result = $deletionService->deleteAccount(
            $user,
            $validated['password'],
            $validated['reason'] ?? null
        );

        return back()->with('deletion_result', $result);
    }

    public function support(): View
    {
        return view('legal.support', [
            'company' => $this->companyInfo(),
        ]);
    }

    /**
     * @return array{app_name: string, company_name: string, rif: string, email: string, phone: string, whatsapp_digits: string, address: string, website: string}
     */
    private function companyInfo(): array
    {
        $empresa = Empresa::query()->where('status', true)->orderBy('id')->first();
        $sucursal = $empresa
            ? Sucursal::query()->where('empresa_id', $empresa->id)->orderBy('id')->first()
            : null;

        $phone = $sucursal?->telefono ?: $empresa?->whatsapp_phone ?: $empresa?->telefono ?: '';
        $digits = preg_replace('/[^0-9]/', '', (string) $phone) ?: '';
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '58' . substr($digits, 1);
        }

        return [
            'app_name' => 'CrediMoto Clientes',
            'company_name' => $empresa?->razon_social ?: 'Inversiones Danger 3000 C.A.',
            'rif' => $empresa?->rif_fiscal ?: $empresa?->documento ?: '',
            'email' => $empresa?->correo_fiscal ?: $empresa?->email ?: 'soporte@inversionesdanger3000.com',
            'phone' => $phone,
            'whatsapp_digits' => $digits,
            'address' => $sucursal?->direccion ?: $empresa?->direccion_fiscal ?: $empresa?->direccion ?: 'Venezuela',
            'website' => rtrim((string) (config('app.url') ?: 'https://inversionesdanger3000.com'), '/'),
        ];
    }
}
