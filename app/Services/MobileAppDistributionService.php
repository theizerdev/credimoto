<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class MobileAppDistributionService
{
    public const MAX_APK_BYTES = 250 * 1024 * 1024; // 250 MB

    public function resolveApkPath(): string
    {
        $directory = rtrim((string) config('mobile_app.apk_directory', public_path('downloads')), "\\/");
        $filename = ltrim((string) config('mobile_app.apk_filename', 'credimoto-clientes.apk'), "\\/");

        return $directory . DIRECTORY_SEPARATOR . $filename;
    }

    public function resolveApkDirectory(): string
    {
        return rtrim((string) config('mobile_app.apk_directory', public_path('downloads')), "\\/");
    }

    public function resolveMetadataPath(): string
    {
        return (string) config('mobile_app.metadata_path', storage_path('app/mobile_app/release.json'));
    }

    public function resolveChunksBaseDir(): string
    {
        return dirname($this->resolveMetadataPath()) . DIRECTORY_SEPARATOR . 'chunks';
    }

    /**
     * @return array<string, mixed>
     */
    public function readStoredMetadata(): array
    {
        $path = $this->resolveMetadataPath();
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function writeStoredMetadata(array $data): void
    {
        $path = $this->resolveMetadataPath();
        $dir = dirname($path);

        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear el directorio para los metadatos de la app móvil.');
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('No se pudieron serializar los metadatos de la app móvil.');
        }

        $tmpPath = $path . '.tmp.' . uniqid('', true);
        if (file_put_contents($tmpPath, $json, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo escribir el archivo temporal de metadatos.');
        }

        if (!@rename($tmpPath, $path)) {
            // Fallback seguro para Windows si el destino ya existe
            if (is_file($path)) {
                @unlink($path);
            }
            if (!@rename($tmpPath, $path)) {
                if (!@copy($tmpPath, $path)) {
                    @unlink($tmpPath);
                    throw new RuntimeException('No se pudo actualizar el archivo de metadatos de la app móvil.');
                }
                @unlink($tmpPath);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAppMetadata(): array
    {
        $stored = $this->readStoredMetadata();

        $name = array_key_exists('name', $stored)
            ? (string) $stored['name']
            : (string) config('mobile_app.name', 'CrediMoto Clientes');

        $package = (string) config('mobile_app.package', 'com.credimoto.clientes');

        $latestVersion = array_key_exists('latest_version', $stored)
            ? (string) $stored['latest_version']
            : (string) config('mobile_app.latest_version', '1.0.0');

        $latestVersionCode = array_key_exists('latest_version_code', $stored)
            ? (int) $stored['latest_version_code']
            : (int) config('mobile_app.latest_version_code', 1);

        $minSupportedVersionCode = array_key_exists('min_supported_version_code', $stored)
            ? (int) $stored['min_supported_version_code']
            : (int) config('mobile_app.min_supported_version_code', 1);

        $releaseNotes = array_key_exists('release_notes', $stored)
            ? (string) $stored['release_notes']
            : (string) config('mobile_app.release_notes', '');

        $externalUrlRaw = array_key_exists('external_download_url', $stored)
            ? $stored['external_download_url']
            : config('mobile_app.external_download_url', '');
        $externalUrl = trim((string) ($externalUrlRaw ?? ''));

        $apkDir = $this->resolveApkDirectory();
        $path = $this->resolveApkPath();
        $localExists = is_file($path) && is_readable($path);
        $isDirectoryWritable = is_dir($apkDir) ? is_writable($apkDir) : is_writable(dirname($apkDir));

        $sizeBytes = $localExists ? (filesize($path) ?: null) : null;
        $sizeLabel = $sizeBytes !== null ? number_format($sizeBytes / (1024 * 1024), 1) . ' MB' : null;
        $mtime = $localExists ? (int) filemtime($path) : null;

        $updatedAt = $mtime !== null
            ? Carbon::createFromTimestamp($mtime)->toIso8601String()
            : ($stored['updated_at'] ?? null);
        $updatedLabel = $mtime !== null
            ? Carbon::createFromTimestamp($mtime)->format('d/m/Y H:i')
            : (!empty($stored['updated_at']) ? Carbon::parse($stored['updated_at'])->format('d/m/Y H:i') : null);

        $sha256 = null;
        if ($localExists) {
            if (
                isset($stored['apk_sha256'], $stored['apk_cached_mtime'], $stored['apk_cached_size'])
                && is_string($stored['apk_sha256'])
                && $stored['apk_sha256'] !== ''
                && (int) $stored['apk_cached_mtime'] === $mtime
                && (int) $stored['apk_cached_size'] === (int) $sizeBytes
            ) {
                $sha256 = $stored['apk_sha256'];
            } else {
                $sha256 = hash_file('sha256', $path) ?: null;
            }
        }

        $isExternal = $externalUrl !== '';
        $apkAvailable = $isExternal || $localExists;
        $downloadUrl = $isExternal
            ? $externalUrl
            : ($localExists ? route('app.download.apk') : null);

        return [
            'name' => $name,
            'package' => $package,
            'latest_version' => $latestVersion,
            'latest_version_code' => $latestVersionCode,
            'min_supported_version_code' => $minSupportedVersionCode,
            'release_notes' => $releaseNotes,
            'external_download_url' => $externalUrl,
            'local_exists' => $localExists,
            'apk_available' => $apkAvailable,
            'is_external' => $isExternal,
            'apk_size_bytes' => $sizeBytes,
            'apk_size_label' => $sizeLabel,
            'apk_original_name' => $localExists ? ($stored['apk_original_name'] ?? basename($path)) : null,
            'apk_filename' => basename($path),
            'updated_at' => $updatedAt,
            'updated_label' => $updatedLabel,
            'updated_by_name' => $stored['updated_by_name'] ?? null,
            'sha256' => $sha256,
            'sha256_short' => $sha256 ? strtoupper(substr($sha256, 0, 12)) . '…' : null,
            'download_url' => $downloadUrl,
            'is_directory_writable' => $isDirectoryWritable,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function saveSettings(array $validated, ?User $user = null): array
    {
        $stored = $this->readStoredMetadata();

        $stored['name'] = trim((string) $validated['name']);
        $stored['latest_version'] = trim((string) $validated['latest_version']);
        $stored['latest_version_code'] = (int) $validated['latest_version_code'];
        $stored['min_supported_version_code'] = (int) $validated['min_supported_version_code'];
        $stored['release_notes'] = trim((string) ($validated['release_notes'] ?? ''));
        $externalUrl = trim((string) ($validated['external_download_url'] ?? ''));
        $stored['external_download_url'] = $externalUrl !== '' ? $externalUrl : null;
        $stored['updated_by_id'] = $user?->id;
        $stored['updated_by_name'] = $user?->name;
        $stored['updated_at'] = now()->toIso8601String();

        $this->writeStoredMetadata($stored);

        return $this->buildAppMetadata();
    }

    public function validateApkFile(string $filePath, string $originalName): void
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension !== 'apk') {
            throw new InvalidArgumentException('El archivo debe tener extensión .apk.');
        }

        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new InvalidArgumentException('No se pudo leer el archivo APK cargado.');
        }

        $size = filesize($filePath);
        if ($size === false || $size <= 0) {
            throw new InvalidArgumentException('El archivo APK está vacío.');
        }

        if ($size > self::MAX_APK_BYTES) {
            throw new InvalidArgumentException('El archivo APK supera el tamaño máximo permitido (250 MB).');
        }

        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('No se pudo inspeccionar la cabecera del archivo APK.');
        }

        $magic = fread($handle, 4);
        fclose($handle);

        if ($magic !== "PK\x03\x04") {
            throw new InvalidArgumentException('El archivo no es un paquete APK válido (cabecera ZIP incorrecta).');
        }

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            $opened = $zip->open($filePath);
            if ($opened !== true) {
                throw new InvalidArgumentException('El archivo APK está dañado o no se puede abrir como archivo ZIP.');
            }

            $hasManifest = $zip->locateName('AndroidManifest.xml') !== false;
            $zip->close();

            if (!$hasManifest) {
                throw new InvalidArgumentException('El paquete no contiene AndroidManifest.xml. Verifica que sea un APK de Android válido.');
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function installApkFromTempFile(string $tempPath, string $originalName, ?User $user = null): array
    {
        $this->validateApkFile($tempPath, $originalName);

        $targetDir = $this->resolveApkDirectory();
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('No se pudo crear el directorio de descargas para el APK.');
        }

        if (!is_writable($targetDir)) {
            throw new RuntimeException('El directorio de descargas del APK no tiene permisos de escritura.');
        }

        $targetPath = $this->resolveApkPath();

        if (!@rename($tempPath, $targetPath)) {
            // En Windows rename() falla si el archivo destino ya existe
            if (is_file($targetPath)) {
                @unlink($targetPath);
            }
            if (!@rename($tempPath, $targetPath)) {
                if (!@copy($tempPath, $targetPath)) {
                    throw new RuntimeException('No se pudo mover el APK ensamblado al directorio público de descargas.');
                }
                @unlink($tempPath);
            }
        }

        @chmod($targetPath, 0644);
        clearstatcache(true, $targetPath);

        $stored = $this->readStoredMetadata();
        $stored['apk_original_name'] = basename($originalName);
        $stored['apk_sha256'] = hash_file('sha256', $targetPath) ?: null;
        $stored['apk_cached_mtime'] = filemtime($targetPath) ?: null;
        $stored['apk_cached_size'] = filesize($targetPath) ?: null;
        $stored['updated_by_id'] = $user?->id;
        $stored['updated_by_name'] = $user?->name;
        $stored['updated_at'] = now()->toIso8601String();

        $this->writeStoredMetadata($stored);

        return $this->buildAppMetadata();
    }

    public function deleteLocalApk(?User $user = null): bool
    {
        $path = $this->resolveApkPath();
        $deleted = false;

        if (is_file($path)) {
            $deleted = @unlink($path);
            clearstatcache(true, $path);
        }

        $stored = $this->readStoredMetadata();
        unset(
            $stored['apk_original_name'],
            $stored['apk_sha256'],
            $stored['apk_cached_mtime'],
            $stored['apk_cached_size']
        );
        $stored['updated_by_id'] = $user?->id;
        $stored['updated_by_name'] = $user?->name;
        $stored['updated_at'] = now()->toIso8601String();

        $this->writeStoredMetadata($stored);

        return $deleted;
    }

    public function generateQrSvg(string $url, int $size = 240): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($url);
    }
}
