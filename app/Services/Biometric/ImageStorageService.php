<?php

namespace App\Services\Biometric;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ImageStorageService
{
    public function storeCapture(string $payload, string $directory, string $basename): string
    {
        [$binary, $extension] = $this->decodeBase64Image($payload);

        $safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $basename) ?: 'capture';
        $filename = $safeBaseName.'_'.Str::lower(Str::uuid()->toString()).'.'.$extension;
        $path = trim($directory, '/').'/'.$filename;

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    /**
     * @return array{0:string,1:string}
     */
    private function decodeBase64Image(string $payload): array
    {
        $raw = trim($payload);
        if ($raw === '') {
            throw new InvalidArgumentException('Empty image payload.');
        }

        $extension = 'jpg';
        if (preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,/', $raw, $matches) === 1) {
            $extension = strtolower($matches[1]);
            if ($extension === 'jpeg') {
                $extension = 'jpg';
            }
            $raw = substr($raw, strpos($raw, ',') + 1);
        }

        $decoded = base64_decode(str_replace(' ', '+', $raw), true);
        if ($decoded === false) {
            throw new InvalidArgumentException('Invalid base64 image payload.');
        }

        return [$decoded, $extension];
    }
}

