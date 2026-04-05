<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\SocialMedia;
use App\Repository\SocialMediaRepositoryInterface;

final class SocialMediaRepository extends BaseRepository implements SocialMediaRepositoryInterface
{
    public function __construct(
        SocialMedia $model
    ) {
        parent::__construct($model);
    }

}
