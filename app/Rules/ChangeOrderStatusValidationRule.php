<?php

namespace App\Rules;

use App\Enums\ChangeableStatusEnum;
use App\Enums\ChangeOrderStatusAccessRoleEnum;
use App\Enums\OrderStatusEnum;
use App\Repository\OrderRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final class ChangeOrderStatusValidationRule implements ValidationRule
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
        $orderRepository = app(OrderRepositoryInterface::class);

        $order = $orderRepository->find($value);
        $user = auth()->user();

        if (! $this->isValidStatusChange($order, $user)) {
            $fail("The order number $value status cannot be changed!");
        }
    }

    /**
     * Determine if the status change is valid.
     */
    private function isValidStatusChange($order, $user): bool
    {
        return $order &&
            $this->status !== $order->status &&
            $user->hasRole($this->getAllowedRoles()) &&
            in_array($order->status, $this->getChangeableStatuses()) &&
            $this->status !== OrderStatusEnum::CONFIRMED->value &&
            $order->status !== OrderStatusEnum::CANCELED->value &&
            ! ($order->status > OrderStatusEnum::CONFIRMED->value && $this->status === OrderStatusEnum::CANCELED->value);
    }

    /**
     * Get roles that can change the order status.
     */
    private function getAllowedRoles(): array
    {
        return array_map(fn ($enum) => $enum->label(), ChangeOrderStatusAccessRoleEnum::cases());
    }

    /**
     * Get statuses that are changeable.
     */
    private function getChangeableStatuses(): array
    {
        return array_map(fn ($enum) => $enum->value, ChangeableStatusEnum::cases());
    }
}
