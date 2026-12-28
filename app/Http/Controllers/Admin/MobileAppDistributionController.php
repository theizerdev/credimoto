<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TemplateCustomization;
use App\Services\MobileAppDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class MobileAppDistributionController extends Controller
{
    public function __construct(
        private readonly MobileAppDistributionService $distributionService
    ) {}

    public function index(): View
    {
        $meta = $this->distributionService->buildAppMetadata();
        $landingUrl = route('app.download.page');
        $apiVersionUrl = url('/api/v1/cliente/app-version');
        $qrSvg = $this->distributionService->generateQrSvg($landingUrl, 220);

        $layoutComponent = 'layouts.admin';
        try {
            $settings = TemplateCustomization::getSettings();
            if (isset($settings->layout_type) && $settings->layout_type === 'horizontal') {
                $layoutComponent = 'layouts.horizontal';
            }
        } catch (Throwable) {
            $layoutComponent = 'layouts.admin';
        }

        return view('admin.mobile-app.index', [
            'layoutComponent' => $layoutComponent,
            'meta' => $meta,
            'landingUrl' => $landingUrl,
            'apiVersionUrl' => $apiVersionUrl,
            'qrSvg' => $qrSvg,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'latest_version' => ['required', 'string', 'max:32', 'regex:/^[0-9]+(\.[0-9]+){1,3}([A-Za-z0-9._-]*)$/'],
            'latest_version_code' => ['required', 'integer', 'min:1', 'max:999999'],
            'min_supported_version_code' => ['required', 'integer', 'min:1', 'lte:latest_version_code'],
            'release_notes' => ['nullable', 'string', 'max:2000'],
            'external_download_url' => ['nullable', 'url', 'max:500'],
        ], [
            'name.required' => 'El nombre visible de la app es obligatorio.',
            'latest_version.regex' => 'El formato de versión debe ser similar a 1.0.0 o 1.2.3.',
            'latest_version_code.min' => 'El código de versión debe ser al menos 1.',
            'min_supported_version_code.lte' => 'La versión mínima soportada no puede ser mayor que la última versión.',
            'external_download_url.url' => 'El enlace externo de descarga debe ser una URL válida (https://...).',
        ]);

        try {
            $this->distributionService->saveSettings($validated, $request->user());
        } catch (RuntimeException $e) {
            return redirect()
                ->route('admin.mobile-app.index')
                ->with('error', $e->getMessage())
                ->withInput();
        }

        return redirect()
            ->route('admin.mobile-app.index')
            ->with('success', 'Configuración de versión y distribución guardada correctamente.');
    }

    public function uploadChunk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[A-Za-z0-9\-]{16,64}$/'],
            'chunk_index' => ['required', 'integer', 'min:0', 'max:250'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:250'],
            'original_name' => ['required', 'string', 'max:255'],
            'chunk' => ['required', 'file', 'max:10240'],
        ], [
            'upload_id.regex' => 'Identificador de carga inválido.',
            'chunk.required' => 'No se recibió el fragmento del archivo.',
            'chunk.max' => 'Cada fragmento del archivo no puede superar 10 MB.',
        ]);

        $uploadId = $validated['upload_id'];
        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        $originalName = basename((string) $validated['original_name']);

        if ($chunkIndex >= $totalChunks) {
            return response()->json([
                'message' => 'El índice del fragmento excede el total declarado.',
            ], 422);
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension !== 'apk') {
            return response()->json([
                'message' => 'Solo se permiten archivos con extensión .apk.',
            ], 422);
        }

        $baseDir = $this->distributionService->resolveChunksBaseDir();
        if (!is_dir($baseDir) && !@mkdir($baseDir, 0755, true) && !is_dir($baseDir)) {
            return response()->json([
                'message' => 'No se pudo preparar el directorio temporal para recibir el APK.',
            ], 500);
        }

        if ($chunkIndex === 0) {
            $this->cleanupStaleUploadDirs($baseDir);
        }

        $uploadDir = $baseDir . DIRECTORY_SEPARATOR . $uploadId;
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return response()->json([
                'message' => 'No se pudo crear el directorio temporal de esta carga.',
            ], 500);
        }

        $chunkFile = $request->file('chunk');
        $partPath = $uploadDir . DIRECTORY_SEPARATOR . "part_{$chunkIndex}";
        $chunkFile->move($uploadDir, "part_{$chunkIndex}");

        if (!is_file($partPath)) {
            return response()->json([
                'message' => 'No se pudo guardar el fragmento recibido en el servidor.',
            ], 500);
        }

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'status' => 'chunk_received',
                'chunk_index' => $chunkIndex,
                'total_chunks' => $totalChunks,
            ]);
        }

        $assembledPath = $uploadDir . DIRECTORY_SEPARATOR . 'assembled.apk.tmp';

        try {
            $out = @fopen($assembledPath, 'wb');
            if ($out === false) {
                throw new RuntimeException('No se pudo crear el archivo temporal para ensamblar el APK.');
            }

            try {
                for ($i = 0; $i < $totalChunks; $i++) {
                    $segmentPath = $uploadDir . DIRECTORY_SEPARATOR . "part_{$i}";
                    if (!is_file($segmentPath)) {
                        throw new InvalidArgumentException("Falta el fragmento #{$i} de la carga. Intenta subir el APK nuevamente.");
                    }

                    $in = @fopen($segmentPath, 'rb');
                    if ($in === false) {
                        throw new RuntimeException("No se pudo leer el fragmento #{$i}.");
                    }

                    stream_copy_to_stream($in, $out);
                    fclose($in);
                }
            } finally {
                fclose($out);
            }

            $meta = $this->distributionService->installApkFromTempFile(
                $assembledPath,
                $originalName,
                $request->user()
            );

            return response()->json([
                'status' => 'completed',
                'message' => 'APK publicado correctamente en /app.',
                'meta' => $meta,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        } finally {
            $this->deleteDirectoryRecursively($uploadDir);
        }
    }

    public function deleteApk(Request $request): RedirectResponse
    {
        try {
            $deleted = $this->distributionService->deleteLocalApk($request->user());
        } catch (RuntimeException $e) {
            return redirect()
                ->route('admin.mobile-app.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.mobile-app.index')
            ->with(
                'success',
                $deleted
                    ? 'El archivo APK local fue eliminado del servidor.'
                    : 'No había un archivo APK local para eliminar; metadatos actualizados.'
            );
    }

    private function cleanupStaleUploadDirs(string $baseDir): void
    {
        $cutoff = time() - 7200; // 2 horas
        $entries = @scandir($baseDir);
        if (!is_array($entries)) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $fullPath = $baseDir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($fullPath) && @filemtime($fullPath) !== false && filemtime($fullPath) < $cutoff) {
                $this->deleteDirectoryRecursively($fullPath);
            }
        }
    }

    private function deleteDirectoryRecursively(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $entries = @scandir($dir);
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $fullPath = $dir . DIRECTORY_SEPARATOR . $entry;
                if (is_dir($fullPath)) {
                    $this->deleteDirectoryRecursively($fullPath);
                } else {
                    @unlink($fullPath);
                }
            }
        }

        @rmdir($dir);
    }
}
