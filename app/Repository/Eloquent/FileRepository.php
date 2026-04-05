<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\File;
use App\Repository\FileRepositoryInterface;

final class FileRepository extends BaseRepository implements FileRepositoryInterface
{
    public function __construct(
        File $model
    ) {
        parent::__construct($model);
    }

    public function uploadFile(string $file, object $fileableModel, string $tableName, ?string $folder = null): void
    {
        $this->model->updateOrCreate(
            [
                'fileable_id' => $fileableModel->id,
                'folder' => $folder,
            ],
            [
                'fileable_id' => $fileableModel->id,
                'fileable_type' => $fileableModel::class,
                'folder' => $folder,
                'name' => '/storage/'.$tableName.'/'.$file,
            ]
        );
    }

    public function updateFile(object $requestFile, object $fileableModel, ?string $folder = null)
    {
        $requestFile->update([
            'fileable_id' => $fileableModel->id,
            'fileable_type' => $fileableModel::class,
            'folder' => $folder,
        ]);
    }
}
