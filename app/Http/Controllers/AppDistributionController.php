<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Sucursal;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppDistributionController extends Controller
{
    public function downloadPage(): View
    {
        $meta = $this->buildAppMetadata();
        $landingUrl = route('app.download.page');

        return view('app.download', [
            'meta' => $meta,
            'company' => $this->companyInfo(),
            'landingUrl' => $landingUrl,
            'qrSvg' => $this->generateQrSvg($landingUrl, 240),
        ]);
    }

    public function downloadApk(): BinaryFileResponse|RedirectResponse
    {
        $externalUrl = trim((string) config('mobile_app.external_download_url', ''));
        if ($externalUrl !== '') {
            return redirect()->away($externalUrl);
        }

        $path = $this->resolveApkPath();
        if (!is_file($path) || !is_readable($path)) {
            abort(404, 'El paquete APK aún no está disponible para descarga.');
        }

        $version = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) config('mobile_app.latest_version', '1.0.0')) ?: '1.0.0';
        $downloadName = "credimoto-clientes-v{$version}.apk";

        return response()->download($path, $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function qrSvg(): Response
    {
        $svg = $this->generateQrSvg(route('app.download.page'), 600);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="credimoto-app-qr.svg"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function apiVersion(Request $request): JsonResponse
    {
        $meta = $this->buildAppMetadata();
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
     * @return array<string, mixed>
     */
    private function buildAppMetadata(): array
    {
        $externalUrl = trim((string) config('mobile_app.external_download_url', ''));
        $path = $this->resolveApkPath();
        $localExists = is_file($path) && is_readable($path);

        $sizeBytes = $localExists ? (filesize($path) ?: null) : null;
        $sizeLabel = $sizeBytes !== null ? number_format($sizeBytes / (1024 * 1024), 1) . ' MB' : null;
        $updatedAt = $localExists
            ? Carbon::createFromTimestamp((int) filemtime($path))->toIso8601String()
            : null;
        $updatedLabel = $localExists
            ? Carbon::createFromTimestamp((int) filemtime($path))->format('d/m/Y')
            : null;
        $sha256 = $localExists ? (hash_file('sha256', $path) ?: null) : null;

        $apkAvailable = $externalUrl !== '' || $localExists;
        $downloadUrl = $externalUrl !== ''
            ? $externalUrl
            : ($localExists ? route('app.download.apk') : null);

        return [
            'name' => (string) config('mobile_app.name', 'CrediMoto Clientes'),
            'package' => (string) config('mobile_app.package', 'com.credimoto.clientes'),
            'latest_version' => (string) config('mobile_app.latest_version', '1.0.0'),
            'latest_version_code' => (int) config('mobile_app.latest_version_code', 1),
            'min_supported_version_code' => (int) config('mobile_app.min_supported_version_code', 1),
            'release_notes' => (string) config('mobile_app.release_notes', ''),
            'apk_available' => $apkAvailable,
            'is_external' => $externalUrl !== '',
            'apk_size_bytes' => $sizeBytes,
            'apk_size_label' => $sizeLabel,
            'updated_at' => $updatedAt,
            'updated_label' => $updatedLabel,
            'sha256' => $sha256,
            'sha256_short' => $sha256 ? strtoupper(substr($sha256, 0, 12)) . '…' : null,
            'download_url' => $downloadUrl,
        ];
    }

    private function resolveApkPath(): string
    {
        $directory = rtrim((string) config('mobile_app.apk_directory', public_path('downloads')), "\\/");
        $filename = ltrim((string) config('mobile_app.apk_filename', 'credimoto-clientes.apk'), "\\/");

        return $directory . DIRECTORY_SEPARATOR . $filename;
    }

    private function generateQrSvg(string $url, int $size = 240): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($url);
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
