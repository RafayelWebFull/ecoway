<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\GetExportedFileRequestFormatterInterface;

interface ExportedFileRepositoryInterface extends BaseRepositoryInterface
{

    public function getExportedFiles(int $userId, GetExportedFileRequestFormatterInterface $formattedFilters): object;
}
