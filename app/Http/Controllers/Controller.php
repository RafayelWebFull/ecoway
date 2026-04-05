<?php

namespace App\Http\Controllers;

use App\Helpers\Helpers;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public function response400(): JsonResponse
    {
        // @TODO message will be translatable

        return Helpers::generateResponse('Server did not respond', ResponseAlias::HTTP_BAD_REQUEST);
    }

    public function response200(): JsonResponse
    {
        return Helpers::generateResponse('', ResponseAlias::HTTP_OK);
    }

    public function response409(): JsonResponse
    {
        return Helpers::generateResponse('', ResponseAlias::HTTP_CONFLICT);
    }
}
