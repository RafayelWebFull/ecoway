<?php

namespace App\Repository\Eloquent;

use App\Models\Wallet;
use App\Repository\WalletRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class WalletRepository extends BaseRepository implements WalletRepositoryInterface
{
    public function __construct(
        Wallet $model
    ) {
        parent::__construct($model);
    }

    public function generatePinCode(): int
    {
        $pinCode = mt_rand(100000, 999999);
        if ($this->isPinCodeExists($pinCode)) {
            return $this->generatePinCode();
        }

        return $pinCode;
    }

    private function isPinCodeExists(int $pinCode): bool
    {
        return $this->model->where('pin_code', $pinCode)->exists();
    }

    public function getWalletsWithUser(): Collection
    {
        return $this->model->with(['user.qualification'])->get();
    }
}
