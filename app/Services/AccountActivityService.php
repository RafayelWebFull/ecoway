<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\NewNotificationTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\RoleEnum;
use App\Enums\UserCommentCharacteristicEnum;
use App\Enums\WalletTypeEnum;
use App\Formatters\Interfaces\GetActivityRequestFormatterInterface;
use App\Models\User;
use App\Repository\AccountActivityRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\Log;

final readonly class AccountActivityService
{
    public function __construct(
        private AccountActivityRepositoryInterface $accountActivityRepository,
        private UserRepositoryInterface $userRepository,
        private GetActivityRequestFormatterInterface $getActivityRequestFormatter,
    ) {}

    private function getAuthenticatedUser(): object
    {
        return auth()->user() ?? User::query()->firstWhere('ssid', config('transactionInfo.user_ssid'));
    }

    private function createPersonalizedText(int $type, object $partner, array $placeholders = []): string
    {
        $text = AccountActivityTrackingTypeEnum::from($type)->label();
        $placeholders = array_merge(['{userName}' => $partner->name], $placeholders);

        return str_replace(array_keys($placeholders), array_values($placeholders), $text);
    }

    private function createAccountActivity(int $type, string $text, ?int $carrierId = null): void
    {
        $user = $this->getAuthenticatedUser();
        $this->accountActivityRepository->create([
            'user_id' => $user->id,
            'carrier_id' => $carrierId === $user->id ? null : $carrierId,
            'type' => $type,
            'text' => $text,
        ]);
    }

    public function createBasicAccountActivity(int $type, object $partner): void
    {
        $personalizedText = $this->createPersonalizedText($type, $partner);
        $this->createAccountActivity($type, $personalizedText, $partner->id);
    }

    public function createPersonalDataChangesAccountActivity(int $type, object $partner, array $changedFields): void
    {
        foreach ($changedFields as $value) {
            $placeholders = ['{oldData}' => $value['old'], '{newData}' => $value['new']];
            $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
            $this->createAccountActivity($type, $personalizedText, $partner->id);
        }
    }

    public function createRegisterAccountActivities(int $type, object $partner): void
    {
        $mentor = $this->userRepository->firstWhere(['ssid' => $partner->parent_ssid]);

        $placeholders = [
            '{partnerId}' => $partner->ssid,
            '{partnerName}' => $partner->name,
            '{mentorId}' => $mentor->ssid ?? 'N/A',
            '{mentorName}' => $mentor->name ?? 'N/A',
            '{role}' => RoleEnum::from($partner->role_id)->label(),
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->accountActivityRepository->create([
            'user_id' => auth()->id() ?? $partner->id,
            'carrier_id' => $partner->id,
            'type' => $type,
            'text' => $personalizedText,
        ]);
    }

    public function createWalletTransactionAccountActivities(
        int $type,
        object $sender,
        object $receiver,
        int $currencyType,
        float $amount,
        string $description,
    ): void {
        $placeholders = [
            '{senderId}' => $sender->ssid,
            '{senderName}' => $sender->name,
            '{receiverId}' => $receiver->ssid,
            '{receiverName}' => $receiver->name,
            '{currency}' => WalletTypeEnum::from($currencyType)->label(),
            '{amount}' => $amount,
            '{description}' => $description,
        ];
        $personalizedText = $this->createPersonalizedText($type, $sender, $placeholders);
        $this->createAccountActivity($type, $personalizedText, $receiver->id);
    }

    public function createOrderAccountActivity(
        int $type,
        int $orderId,
        int $currencyType,
        float $amount,
    ): void {
        $partner = auth()->user();
        $placeholders = [
            '{orderNumber}' => $orderId,
            '{currency}' => WalletTypeEnum::from($currencyType)->label(),
            '{amount}' => $amount,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createChangeOrderStatusActivity(
        int $type,
        int $orderId,
        int $userId,
        int $newStatus,
        int $oldStatus
    ): void {
        $partner = auth()->user();
        $placeholders = [
            '{orderNumber}' => $orderId,
            '{oldStatus}' => OrderStatusEnum::from($oldStatus)->label(),
            '{newStatus}' => OrderStatusEnum::from($newStatus)->label(),
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText, $userId);
    }

    public function createUpdateOrderActivity(int $type, int $orderId, ?int $userId = null): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{orderNumber}' => $orderId,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText, $userId);
    }

    public function createCombinedOrderActivity(int $type, int $orderId, $combinedOrderId): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{orderNumber}' => $orderId,
            '{combinedOrderNumber}' => $combinedOrderId,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createUserCommentActivity(object $user, object $comment): void
    {
        $type = AccountActivityTrackingTypeEnum::CHARACTERISTIC_COMMENT->value;
        $partner = auth()->user();
        $placeholders = [
            '{type}' => UserCommentCharacteristicEnum::from($comment->characteristic)->label(),
            '{comment}' => $comment->comment,
            '{partnerId}' => $user->ssid,
            '{partnerName}' => $user->name,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createNotificationActivity(object $sender, string $message, array $notificationTypes): void
    {
        $type = AccountActivityTrackingTypeEnum::SENT_NOTIFICATION->value;
        foreach ($notificationTypes as $notificationType) {
            $placeholders = [
                '{to}' => NewNotificationTypeEnum::from($notificationType)->label(),
                '{message}' => $message,
            ];
            $personalizedText = $this->createPersonalizedText($type, $sender, $placeholders);

            $this->accountActivityRepository->create([
                'user_id' => $sender->id,
                'type' => $type,
                'text' => $personalizedText,
            ]);
        }
    }

    public function createGroupTransferActivity(int $type, float $amount, float $totalAmount, string $currency, string $description): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{currency}' => $currency,
            '{amount}' => $amount,
            '{totalAmount}' => $totalAmount,
            '{description}' => $description,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createCountryActivity(int $type, object $localCountry): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{name}' => $localCountry->name,
            '{currency}' => $localCountry->currency_code,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createBasicOrderActivity(int $type, int $orderNumber): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{orderNumber}' => $orderNumber,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createChangeProductStatusActivity(int $type, object $product, bool $status): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{productName}' => $product->translations->first()->name,
            '{productCode}' => $product->code,
            '{from}' => ! $status,
            '{to}' => $status,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createUpdateProductActivity(int $type, object $product): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{productName}' => $product->translations->first()->name,
            '{productCode}' => $product->code,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createUpdateProductColorActivation(int $type, object $productColor): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{productColorName}' => $productColor->translations->first()->color_name,
            '{productColorCode}' => $productColor->code,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createAddColorToProductActivity(object $product, object $productColor): void
    {
        $type = AccountActivityTrackingTypeEnum::ADD_COLOR_TO_PRODUCT->value;
        $partner = auth()->user();
        $placeholders = [
            '{productName}' => $product->translations->first()->name,
            '{productCode}' => $product->code,
            '{productColorName}' => $productColor->translations->first()->color_name,
            '{productColorCode}' => $productColor->code,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createBrandActivity(int $type, object $brand): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{brandName}' => $brand->translations->first()->name,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createBannerActivity(int $type): void
    {
        $partner = auth()->user();
        $personalizedText = $this->createPersonalizedText($type, $partner);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createProductCategoryActivity(int $type, object $productCategory): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{categoryName}' => $productCategory->translations->first()->name,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createStoreSettingsActivity(int $type): void
    {
        $partner = auth()->user();
        $personalizedText = $this->createPersonalizedText($type, $partner);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createStoreSettingsOpenForActivity(int $type, object $user): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{userName}' => $user->name,
            '{userId}' => $user->ssid,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createDeliveryRegionActivity(int $type, mixed $shippingPrice): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{regionName}' => $shippingPrice->localRegion->name,
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createChangeUserDataAccountActivities(int $type, object $carrier, array $changes): void
    {
        $changeLogs = [];

        foreach ($changes as $field => $change) {
            // Skip "updated_at" field (we don't need to log it)
            if ($field === 'updated_at') {
                continue;
            }

            // Handle nested settings changes separately
            if (str_starts_with($field, 'settings')) {
                $field = str_replace('settings.', '', $field); // Remove "settings." prefix
            }

            // Convert values for better readability
            $oldValue = $this->formatValue($change['old']);
            $newValue = $this->formatValue($change['new']);

            // Log only meaningful differences
            if ($oldValue !== $newValue) {
                if ($field === 'is_blocked') {
                    if ($newValue === '1') {
                        $changeLogs[] = 'User has been blocked.';
                    } elseif ($newValue === '0') {
                        $changeLogs[] = 'User has been unblocked.';
                    }
                } else {
                    $changeLogs[] = ucfirst(str_replace('_', ' ', $field))." changed from '{$oldValue}' to '{$newValue}'";
                }
            }
        }

        // Combine logs into a readable sentence
        $changeDetails = implode('. ', $changeLogs);

        // Ensure the log does not include empty changes
        if (empty($changeDetails)) {
            return;
        }

        $placeholders = [
            '{userName}' => $carrier->name,
            '{userId}' => $carrier->ssid,
            '{changes}' => $changeDetails,
        ];

        $personalizedText = $this->createPersonalizedText($type, $carrier, $placeholders);
        $this->createAccountActivity($type, $personalizedText, $carrier->id);
    }

    /**
     * Format values for logging.
     * Converts arrays to JSON and handles null values properly.
     */
    private function formatValue(mixed $value): string
    {
        if (is_null($value)) {
            return 'N/A'; // Instead of an empty string or null, display "N/A"
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        return (string) $value;
    }

    public function createBlockUserWalletActivity(object $wallet, int $type): void
    {
        $modifierId = auth()->user();

        $placeholders = [
            '{partnerId}' => $wallet->user->ssid,
            '{partnerName}' => $wallet->user->name,
            '{walletType}' => WalletTypeEnum::from($wallet->type)->label(),
        ];

        $personalizedText = $this->createPersonalizedText($type, $modifierId, $placeholders);

        $this->createAccountActivity($type, $personalizedText, $wallet->user->id);
    }

    public function createUpdateRegionInOrderAccountActivity(
        int $type,
        int $orderNumber,
        string $newRegionName,
        string $oldRegionName,
        float $newShippingAmount,
        float $oldShippingAmount
    ): void {
        $modifierId = auth()->user();

        $placeholders = [
            '{orderNumber}' => $orderNumber,
            '{newRegion}' => $newRegionName,
            '{oldRegion}' => $oldRegionName,
            '{newShippingAmount}' => $newShippingAmount,
            '{oldShippingAmount}' => $oldShippingAmount,
        ];

        $personalizedText = $this->createPersonalizedText($type, $modifierId, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createPayForDeliveryOrderActivity(int $type, int $orderNumber, ?int $combinedOrderId = null): void
    {
        $partner = auth()->user();
        $placeholders = [
            '{orderNumber}' => $orderNumber,
            '{combinedOrderNumber}' => $combinedOrderId ?: 'NONE',
        ];
        $personalizedText = $this->createPersonalizedText($type, $partner, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createAddProductInOrderAccountActivity(
        int $type,
        int $orderNumber,
        string $productColorCode,
        int $quantity,
    ): void {
        $modifierId = auth()->user();

        $placeholders = [
            '{orderNumber}' => $orderNumber,
            '{productColorCode}' => $productColorCode,
            '{quantity}' => $quantity,
        ];

        $personalizedText = $this->createPersonalizedText($type, $modifierId, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createAddDescriptionInOrderActivity(
        int $type,
        int $orderNumber,
        string $description,
    ): void {
        $modifierId = auth()->user();

        $placeholders = [
            '{orderNumber}' => $orderNumber,
            '{description}' => $description,
        ];

        $personalizedText = $this->createPersonalizedText($type, $modifierId, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function createUpdateOrderAddressOrderActivity(
        int $type,
        int $orderNumber,
        string $address,
    ): void {
        $modifierId = auth()->user();

        $placeholders = [
            '{orderNumber}' => $orderNumber,
            '{address}' => $address,
        ];

        $personalizedText = $this->createPersonalizedText($type, $modifierId, $placeholders);
        $this->createAccountActivity($type, $personalizedText);
    }

    public function getActivities(array $filters): object|false
    {
        try {
            $authUser = auth()->user();

            return $this->getActivitiesFor($authUser, $filters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function getActivitiesForAdmin(array $filters): object
    {
        $formatedFilters = ($this->getActivityRequestFormatter)($filters);

        return $this->accountActivityRepository->getActivities($formatedFilters);
    }

    private function getActivitiesForBranch(array $filters): object
    {
        $formatedFilters = ($this->getActivityRequestFormatter)($filters);
        $formatedFilters->userId = auth()->id();

        return $this->accountActivityRepository->getActivities($formatedFilters);
    }

    private function getActivitiesForWarehouseManager(array $filters): object
    {
        $formatedFilters = ($this->getActivityRequestFormatter)($filters);

        $roles = array_map(fn (RoleEnum $role) => $role->value, RoleEnum::cases());
        $roles = array_filter($roles, fn ($role) => $role !== RoleEnum::SUPER_ADMIN->value);

        $roleIds = array_values($roles);

        return $this->accountActivityRepository->getActivities($formatedFilters, $roleIds);
    }

    public function createActivityForUpdateOrderProduct(
        int $orderId,
        int $userId,
        string $productCode,
        int $type,
        ?int $quantity = null,
        ?int $oldQuantity = null,
    ): void {
        $modifierId = auth()->user();

        $placeholders = [
            '{orderNumber}' => $orderId,
            '{userId}' => $userId,
            '{newQuantity}' => $quantity,
            '{oldQuantity}' => $oldQuantity,
            '{productCode}' => $productCode,
        ];

        $personalizedText = $this->createPersonalizedText($type, $modifierId, $placeholders);
        $this->createAccountActivity($type, $personalizedText, $userId);
    }

    public function createActivityForBlockPriorityStatus(int $type, object $user): void
    {
        $modifierId = auth()->user();

        $placeholders = [
            '{partnerId}' => $user->ssid,
            '{partnerName}' => $user->name,
        ];

        $personalizedText = $this->createPersonalizedText($type, $modifierId, $placeholders);

        $this->createAccountActivity($type, $personalizedText, $user->id);
    }

    private function getActivitiesFor($authUser, array $filters): object
    {
        return match (true) {
            $this->hasAnyRole($authUser, [
                RoleEnum::SUPPORT_DELIVERY_ACCOUNT,
                RoleEnum::BRANCH_ACCOUNT,
            ]) => $this->getActivitiesForBranch($filters),

            $this->hasAnyRole($authUser, [
                RoleEnum::WAREHOUSE_MANAGER,
                RoleEnum::SUPPORT_MANAGER_ACCOUNT,
            ]) => $this->getActivitiesForWarehouseManager($filters),

            default => $this->getActivitiesForAdmin($filters),
        };
    }

    private function hasAnyRole($user, array $roles): bool
    {
        return collect($roles)->contains(fn ($role) => $user->hasRole($role->label()));
    }
}
