<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\UserQualification;
use App\Repository\UserQualificationRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class UserQualificationRepository extends BaseRepository implements UserQualificationRepositoryInterface
{
    public function __construct(
        UserQualification $model
    ) {
        parent::__construct($model);
    }

    public function updatePos(string $oldPosSubstring, ?string $newPosSubstring = '.'): void
    {
        $this->model
            ->where('pos', 'LIKE', '%'.$oldPosSubstring.'%')
            ->update([
                'pos' => DB::raw("REPLACE(pos, '$oldPosSubstring', '$newPosSubstring')"),
            ]);
    }

    public function updatePosForUpdateMentor(string $oldPosSubstring, string $newPosSubstring): void
    {
        // Find all users whose pos contains the old parent's pos substring
        $this->model
            ->where('pos', 'LIKE', $oldPosSubstring.'%') // Users whose pos starts with the old parent's pos
            ->update([
                'pos' => DB::raw("REPLACE(pos, '$oldPosSubstring', '$newPosSubstring')"), // Perform replacement
            ]);
    }

    public function updateParentPosIfNecessary(string $newParentPos, int $parentId): void
    {
        // Check the parent's pos to ensure it's not duplicated
        $parentPos = $this->model->where('id', $parentId)->value('pos');

        // If the parent's pos is incorrect, update it
        if ($parentPos !== $newParentPos) {
            $this->model
                ->where('id', $parentId)
                ->update([
                    'pos' => $newParentPos,
                ]);
        }
    }

    public function getUserPos(int $userId): string
    {
        return $this->model->where('user_id', $userId)->first()->pos;
    }

    public function getLongestLevel(): object
    {
        return $this->model->selectRaw('LENGTH(pos) - LENGTH(REPLACE(pos, ".", "")) + 1 AS level')
            ->orderByDesc('level')
            ->first();
    }

    public function updatePosAfterRemoved(string $pos, int $userId): void
    {
        $this->model->where('pos', 'LIKE', $pos . '.%')->update([
            'pos' => DB::raw(sprintf(
                "concat('%s', '.', user_id)",
                rtrim($pos, '.' . $userId)
            ))
        ]);
    }
}
