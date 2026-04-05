<?php

namespace App\Repository;


interface FileRepositoryInterface extends BaseRepositoryInterface
{

    public function uploadFile(string $file, object $fileableModel, string $tableName, ?string $folder = null): void;

    public function updateFile(object $requestFile, object $fileableModel, ?string $folder = null);
}
