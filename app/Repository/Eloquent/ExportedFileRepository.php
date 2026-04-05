<?php

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\GetExportedFileRequestFormatterInterface;
use App\Models\ExportedFile;
use App\Repository\ExportedFileRepositoryInterface;

final class ExportedFileRepository extends BaseRepository implements ExportedFileRepositoryInterface
{
    public function __construct(
        ExportedFile $model
    ) {
        parent::__construct($model);
    }

    public function getExportedFiles(int $userId, GetExportedFileRequestFormatterInterface $formattedFilters): object
    {
        $type = $formattedFilters->getType();
        return $this->model
            ->where('user_id', $userId)
            ->where('type', $type)
            ->orderByDesc('created_at')
            ->paginate($formattedFilters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }
}
