<?php

namespace App\Repository\Eloquent;

use App\Models\UserShippingAddress;
use App\Repository\UserShippingAddressRepositoryInterface;

final class UserShippingAddressRepository extends BaseRepository implements UserShippingAddressRepositoryInterface
{
    public function __construct(
        UserShippingAddress $model
    ) {
        parent::__construct($model);
    }
}
