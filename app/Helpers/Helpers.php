<?php

namespace App\Helpers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

final class Helpers
{
    public static function generateSlug(model $model, string $slugText, ?int $id = null): string
    {
        $slug = Str::slug($slugText);

        $query = $model::whereRaw("slug REGEXP '^{$slug}(-[0-9]*)?$'");

        if ($id) {
            $query->whereNot('id', $id);
        }

        $count = $query->withTrashed()->count() + 1;

        return ($count > 1) ? "{$slug}-{$count}" : $slug;
    }

    public static function generateResponse(string $message, $status): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}
