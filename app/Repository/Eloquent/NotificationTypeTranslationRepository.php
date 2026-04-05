<?php

namespace App\Repository\Eloquent;

use App\Models\NotificationTypeTranslation;
use App\Repository\NotificationTypeTranslationRepositoryInterface;

final class NotificationTypeTranslationRepository extends BaseRepository implements NotificationTypeTranslationRepositoryInterface
{
    public function __construct(NotificationTypeTranslation $model)
    {
        parent::__construct($model);
    }
}
