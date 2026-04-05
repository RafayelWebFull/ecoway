<?php

namespace App\Repository;

interface UserQualificationRepositoryInterface extends BaseRepositoryInterface
{
    public function updatePos(string $oldPosSubstring, ?string $newPosSubstring = ''): void;

    public function getUserPos(int $userId): string;

    public function getLongestLevel(): object;

    public function updatePosForUpdateMentor(string $oldPosSubstring, string $newPosSubstring): void;

    public function updateParentPosIfNecessary(string $newParentPos, int $parentId): void;

    public function updatePosAfterRemoved(string $pos, int $userId): void;
}
