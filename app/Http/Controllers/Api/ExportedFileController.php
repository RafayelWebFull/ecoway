<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\GetExportedFileRequest;
use App\Http\Resources\User\ExportedFileResource;
use App\Services\ExportedFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ExportedFileController extends Controller
{
    public function __construct(
        private readonly ExportedFileService $exportedFileService,
    ) {}

    public function index(GetExportedFileRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $files = $this->exportedFileService->getExportedFiles($request->validated());

        if ($files) {
            return ExportedFileResource::collection($files);
        }

        return $this->response400();
    }

    public function destroy(int $exportedFileId): JsonResponse
    {
        $destroyStatus = $this->exportedFileService->destroy($exportedFileId);

        if ($destroyStatus) {
            return $this->response200();
        }

        return $this->response400();
    }
}
