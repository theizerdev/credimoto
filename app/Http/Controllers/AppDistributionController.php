<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Sucursal;
use App\Services\MobileAppDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppDistributionController extends Controller
{
    public function __construct(
        private readonly MobileAppDistributionService $distributionService
    ) {}

    public function downloadPage(): View
    {
        $meta = $this->distributionService->buildAppMetadata();
        $landingUrl = route('app.download.page');

        return view('app.download', [
            'meta' => $meta,
            'company' => $this->companyInfo(),
            'landingUrl' => $landingUrl,
            'qrSvg' => $this->distributionService->generateQrSvg($landingUrl, 240),
        ]);
    }

    public function downloadApk(): BinaryFileResponse|RedirectResponse
    {
        $meta = $this->distributionService->buildAppMetadata();
        $externalUrl = trim((string) ($meta['external_download_url'] ?? ''));
        if ($externalUrl !== '') {
            return redirect()->away($externalUrl);
        }

        $path = $this->distributionService->resolveApkPath();
        if (!is_file($path) || !is_readable($path)) {
            abort(404, 'El paquete APK aún no está disponible para descarga.');
        }

        $version = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($meta['latest_version'] ?? '1.0.0')) ?: '1.0.0';
        $downloadName = "credimoto-clientes-v{$version}.apk";

        return response()->download($path, $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function qrSvg(): Response
    {
        $svg = $this->distributionService->generateQrSvg(route('app.download.page'), 600);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="credimoto-app-qr.svg"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function apiVersion(Request $request): JsonResponse
    {
        $meta = $this->distributionService->buildAppMetadata();
        $platform = strtolower(trim((string) $request->query('platform', 'android')));
        $currentCode = (int) $request->query('current_version_code', 0);

        $latestCode = $meta['latest_version_code'];
        $minCode = $meta['min_supported_version_code'];
        $apkAvailable = $meta['apk_available'];

        $hasUpdate = $apkAvailable && $currentCode > 0 && $latestCode > $currentCode;
        $forceUpdate = $apkAvailable && $currentCode > 0 && $currentCode < $minCode;

        return response()->json([
            'data' => [
                'platform' => $platform !== '' ? $platform : 'android',
                'latest_version' => $meta['latest_version'],
                'latest_version_code' => $latestCode,
                'min_supported_version_code' => $minCode,
                'has_update' => $hasUpdate,
                'force_update' => $forceUpdate,
                'apk_available' => $apkAvailable,
                'apk_size_bytes' => $meta['apk_size_bytes'],
                'apk_size_label' => $meta['apk_size_label'],
                'release_notes' => $meta['release_notes'],
                'download_url' => $meta['download_url'],
                'landing_url' => route('app.download.page'),
                'updated_at' => $meta['updated_at'],
            ],
        ]);
    }

    /**
     * @return array{company_name: string, rif: string, email: string, phone: string, whatsapp_digits: string, address: string}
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
            'company_name' => $empresa?->razon_social ?: 'Inversiones Danger 3000 C.A.',
            'rif' => $empresa?->rif_fiscal ?: $empresa?->documento ?: '',
            'email' => $empresa?->correo_fiscal ?: $empresa?->email ?: 'soporte@inversionesdanger3000.com',
            'phone' => $phone,
            'whatsapp_digits' => $digits,
            'address' => $sucursal?->direccion ?: $empresa?->direccion_fiscal ?: $empresa?->direccion ?: 'Venezuela',
        ];
    }
}
