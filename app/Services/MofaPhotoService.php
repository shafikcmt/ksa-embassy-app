<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores the candidate photo for a MOFA Application: validates it is a real
 * image, centre-crops to the passport-photo ratio (4:5), resizes and saves a
 * JPEG on the PRIVATE disk (never web-accessible; served by an agency-checked route).
 */
class MofaPhotoService
{
    public const WIDTH = 300;
    public const HEIGHT = 375;
    public const MAX_BYTES = 6 * 1024 * 1024;

    /** @param UploadedFile|string $source an uploaded file, or a base64 data-URL / raw base64 string */
    public function store(int $agencyId, UploadedFile|string $source, ?string $replacePath = null): ?string
    {
        $bytes = $source instanceof UploadedFile ? @file_get_contents($source->getRealPath()) : $this->decode($source);
        if ($bytes === false || $bytes === null || $bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }

        $jpeg = $this->normalise($bytes);
        if ($jpeg === null) {
            return null;
        }

        $path = 'mofa-applications/'.$agencyId.'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        if ($replacePath) {
            $this->delete($replacePath, $agencyId);
        }

        return $path;
    }

    public function delete(?string $path, int $agencyId): void
    {
        // Only ever delete inside this agency's own folder.
        if ($path && str_starts_with($path, 'mofa-applications/'.$agencyId.'/')) {
            Storage::disk('local')->delete($path);
        }
    }

    public function bytes(?string $path, int $agencyId): ?string
    {
        if (! $path || ! str_starts_with($path, 'mofa-applications/'.$agencyId.'/') || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return Storage::disk('local')->get($path);
    }

    /** data:image/...;base64 URI (for mPDF / inline preview) or null. */
    public function dataUri(?string $path, int $agencyId): ?string
    {
        $bytes = $this->bytes($path, $agencyId);

        return $bytes ? 'data:image/jpeg;base64,'.base64_encode($bytes) : null;
    }

    private function decode(string $data): ?string
    {
        if (str_starts_with($data, 'data:')) {
            $pos = strpos($data, ',');
            $data = $pos === false ? '' : substr($data, $pos + 1);
        }
        $raw = base64_decode($data, true);

        return $raw === false ? null : $raw;
    }

    private function normalise(string $bytes): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        // Only real raster images; width/height sanity stops decompression bombs.
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 40_000_000) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $targetRatio = self::WIDTH / self::HEIGHT;
        if ($w / $h > $targetRatio) {            // too wide → crop sides
            $cw = (int) round($h * $targetRatio); $ch = $h; $cx = (int) (($w - $cw) / 2); $cy = 0;
        } else {                                  // too tall → crop bottom-biased (keep the face)
            $cw = $w; $ch = (int) round($w / $targetRatio); $cx = 0; $cy = (int) max(0, min(($h - $ch) * 0.25, $h - $ch));
        }

        $dst = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, $cx, $cy, self::WIDTH, self::HEIGHT, $cw, $ch);

        ob_start();
        imagejpeg($dst, null, 88);
        $out = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $out ?: null;
    }
}
