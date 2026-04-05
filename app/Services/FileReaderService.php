<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use ZipArchive;

final class FileReaderService
{
    public function readJsonFromZip(string $zipFilePath): JsonResponse
    {
        $jsonFileName = 'tree.json';

        $zip = new ZipArchive;

        if ($zip->open($zipFilePath) === TRUE) {
            if (($index = $zip->locateName($jsonFileName)) !== false) {

                $jsonContent = $zip->getFromIndex($index);

                $zip->close();

                $data = json_decode($jsonContent, true);

                return response()->json($data);
            } else {
                $zip->close();

                return response()->json(['error' => 'JSON File dont exist in archive'], 404);
            }
        } else {
            return response()->json(['error' => 'Cant open zip archive'], 500);
        }
    }
}
