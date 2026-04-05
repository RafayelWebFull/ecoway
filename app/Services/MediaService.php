<?php

namespace App\Services;

use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    public function uploadMedia(UploadedFile $file, string $folder, string $oldFile = null, string $disk = 'public'): array|bool
    {
        try {
            $fileName = time().Str::random(5).'.'.$file->getClientOriginalExtension();

            //Upload File
            $src = $file->storeAs($folder, $fileName, $disk);

            if ($oldFile) {
                $this->deleteMedia($oldFile);
            }

            return [
                'src' => $src,
                'name' => $fileName,
                'mime' => $file->getClientOriginalExtension(),
                'size' => $file->getSize(),
            ];

        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }

    }

    public function deleteMedia(string $oldFile, string $disk = 'public'): void
    {
        Storage::disk($disk)->delete(ltrim($oldFile, '/storage'));
    }

    public function copyMedia(string $sourcePath, string $destinationPath, string $disk = 'public'): void
    {
        Storage::disk($disk)->copy($sourcePath, $destinationPath);
    }

}
