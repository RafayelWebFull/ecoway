<?php

namespace App\Services;

use App\Models\File;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BaseService extends MediaService
{
    public function uploadFile(
        UploadedFile $file,
        string $tableName,
        object $model,
        string $fileRelation,
        ?int $priorityStatus = null
    ): object|bool {
        try {
            $media = $this->uploadMedia($file, $tableName);

            $newFile = new File();
            $newFile->name = "/storage/$tableName/".$media['name'];
            $newFile->priority_status = $priorityStatus;

            return $model->$fileRelation()->save($newFile);
        } catch (Exception $e) {

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }

    }

    public function updateFile(
        object $model,
        UploadedFile $file,
        string $tableName,
        string $oldFile,
        string $fileRelation = 'file',
        ?int $fileId = null,
    ): bool|array {
        try {
            $media = $this->uploadMedia($file, $tableName, $oldFile);
            $model->$fileRelation()
                ->when($fileId, function ($query) use ($fileId) {
                    $query->where('id', $fileId);
                })->update(['name' => "/storage/$tableName/".$media['name']]);

            return $media;
        } catch (Exception $e) {

            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function getPath(string $fileName, string $disk = '', string $assetsPath = 'storage/'): string
    {
        if (filter_var($fileName, FILTER_VALIDATE_URL) !== false) {
            return $fileName;
        }

        $disk = $disk ?: config('filesystems.default');

        return $disk && Storage::disk($disk)->exists($fileName) ? Storage::disk($disk)->url($fileName) : asset($assetsPath.$fileName);
    }

    public function copyFile($sourcePath, $folder): string
    {
        $sourcePath = ltrim($sourcePath, '/storage');
        $filename = basename($sourcePath);
        $destinationPath = $folder.'/'.$filename;
        $this->copyMedia($sourcePath, $destinationPath);

        return basename($destinationPath);
    }
}
