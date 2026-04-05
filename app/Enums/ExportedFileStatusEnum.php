<?php

namespace App\Enums;

enum ExportedFileStatusEnum: int
{
    case RUNNING = 0;

    case COMPLETED = 1;

    case FAILED = 2;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public function getLabel(self $value): string
    {
        return match ($value) {
            ExportedFileStatusEnum::RUNNING => 'Running',
            ExportedFileStatusEnum::COMPLETED => 'Completed',
            ExportedFileStatusEnum::FAILED => 'Failed',
        };
    }
}
