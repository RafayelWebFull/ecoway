<?php

namespace App\Rules;

use App\Enums\ChangeableStatusEnum;
use App\Enums\ChangeOrderStatusAccessRoleEnum;
use App\Enums\OrderStatusEnum;
use App\Repository\Eloquent\CombinedOrderRepository;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class ChangeCombineOrderValidationRule implements ValidationRule
{
    protected int $status;

    public function __construct(int $status)
    {
        $this->status = $status;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $combineOrderRepository = app(CombinedOrderRepository::class);
        $combineOrder = $combineOrderRepository->find($value);

        $user = auth()->user();
        if (
            ! $combineOrder ||
            $this->status === $combineOrder->status ||
            ! $user->hasRole(array_map(fn ($enum) => $enum->label(), ChangeOrderStatusAccessRoleEnum::cases())) ||
            ! in_array($combineOrder->status, array_map(fn ($enum) => $enum->value, ChangeableStatusEnum::cases())) ||
            $this->status === OrderStatusEnum::CONFIRMED->value
        ) {
            //TODO it will be translatable
            $fail("The combine order number $value status cannot be changed to "
                .OrderStatusEnum::from($this->status)->label().'!');
        }
    }
}
