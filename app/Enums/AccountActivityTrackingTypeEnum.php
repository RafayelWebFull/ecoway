<?php

namespace App\Enums;

enum AccountActivityTrackingTypeEnum: int
{
    case PERSONAL_INFORMATION_VERIFICATION = 0;

    case PRIORITY_PARTNER_VERIFICATION = 1;

    case PERSONAL_INFORMATION_VERIFICATION_APPROVED = 2;

    case PERSONAL_INFORMATION_VERIFICATION_DECLINED = 3;

    case PRIORITY_PARTNER_VERIFICATION_APPROVED = 4;

    case PRIORITY_PARTNER_VERIFICATION_DECLINED = 5;

    case PERSONAL_DATA_CHANGES = 6;

    case REGISTERED_PARTNER = 7;

    case WALLET_TRANSFER = 8;

    case PAYMENT_FOR_ORDER = 9;

    case PAYMENT_FOR_SHIPPING = 10;

    case CANCELED_ORDER = 11;

    case CHANGED_ORDER_STATUS = 12;

    case UPDATED_ORDER = 13;

    case COMBINED_ORDER = 14;

    case UPDATED_COMBINED_ORDER = 15;

    case REGISTERED_PARTNER_BY_ROLE = 16;

    case REGISTERED_ROLE = 17;

    case CHARACTERISTIC_COMMENT = 18;

    case REMOVED_PRIORITY_PARTNER = 19;

    case BLOCKED_PARTNER = 20;

    case DELETED_PARTNER = 21;

    case DELETED_ROLE = 22;

    case APPROVED_PARTNER_PERSONAL_INFORMATION = 23;

    case DECLINED_PARTNER_PERSONAL_INFORMATION = 24;

    case APPROVED_PARTNER_PRIORITY_INFORMATION = 25;

    case DECLINED_PARTNER_PRIORITY_INFORMATION = 26;

    case SENT_NOTIFICATION = 27;

    case GROUP_WITHDRAWAL = 28;

    case GROUP_TRANSFER = 29;

    case ENTERED_COUNTRY = 30;

    case DELETED_COUNTRY = 32;

    case PAYED_FOR_DELIVERY = 33;

    case ADD_MORE_INFORMATION_FOR_ORDER = 34;

    case CHANGE_COMBINED_ORDER_STATUS = 35;

    case REMOVE_ORDER_FORM_COMBINED_ORDER = 36;

    case CHANGE_PRODUCT_AVAILABILITY_STATUS = 37;

    case CHANGE_PRODUCT_SPECIAL_STATUS = 38;

    case CHANGE_PRODUCT_STORE_STOCK_AVAILABILITY = 39;

    case CHANGE_PRODUCT_GFT_AVAILABILITY = 40;

    case UPDATE_PRODUCT = 41;

    case ARCHIVE_PRODUCT = 42;

    case CREATE_PRODUCT = 43;

    case ADD_COLOR_TO_PRODUCT = 44;

    case CREATE_BRAND = 45;

    case UPDATE_BRAND = 46;

    case DELETE_BRAND = 47;

    case UPDATE_BRAND_STATUS = 48;

    case SAVE_NEW_BANNER = 49;

    case DELETED_BANNER = 50;

    case CREATE_CATEGORY = 51;

    case UPDATE_CATEGORY = 52;

    case DELETE_CATEGORY = 53;

    case UPDATE_CATEGORY_STATUS = 54;

    case OPEN_STORE = 55;

    case CLOSE_STORE = 56;

    case OPEN_STORE_FOR = 57;

    case CLOSE_STORE_FOR = 58;

    case ADD_DELIVERY_REGION = 59;

    case CHANGE_DELIVERY_STATUS = 60;

    case CHANGE_DELIVERY_DETAILS = 61;

    case DELETE_DELIVERY_REGION = 62;

    case RESTORE_ARCHIVE_PRODUCT = 63;

    case UPDATE_PRODUCT_COUNT_IN_ORDER = 64;

    case DELETE_PRODUCT_FROM_ORDER = 65;

    case BLOCK_PARTNER_PRIORITY_STATUS = 66;

    case UNBLOCK_PARTNER_PRIORITY_STATUS = 67;

    case UPDATE_USER_DATA = 68;

    case UPDATE_ORDER_ADDRESS = 69;

    case BLOCK_USER_WALLET = 70;

    case UNBLOCK_USER_WALLET = 71;

    case UPDATE_ORDER_REGION = 72;

    case CONFIRMED_ORDER = 73;

    case PAYED_FOR_COMBINED_DELIVERY = 74;

    case PAYED_FOR_DELIVERY_FOR_SINGLE = 75;

    case ADD_PRODUCT_IN_ORDER = 76;

    public function label(): string
    {
        return self::getLabel($this);
    }

    public static function getLabel(self $value): string
    {
        return match ($value) {
            AccountActivityTrackingTypeEnum::PERSONAL_INFORMATION_VERIFICATION => 'Personal information verification: Data: {userName} has been sent for verification.',
            AccountActivityTrackingTypeEnum::PRIORITY_PARTNER_VERIFICATION => 'Priority partner verification: Data: {userName} has been sent for verification.',
            AccountActivityTrackingTypeEnum::PERSONAL_INFORMATION_VERIFICATION_APPROVED => 'Personal information verification: Data: {userName} has been successfully approved.',
            AccountActivityTrackingTypeEnum::PERSONAL_INFORMATION_VERIFICATION_DECLINED => 'Personal information verification: Data: {userName} has been declined.',
            AccountActivityTrackingTypeEnum::PRIORITY_PARTNER_VERIFICATION_APPROVED => 'Priority partner verification: Data: {userName} has successfully approved.',
            AccountActivityTrackingTypeEnum::PRIORITY_PARTNER_VERIFICATION_DECLINED => 'Priority partner verification: Data: {userName} has been declined.',
            AccountActivityTrackingTypeEnum::PERSONAL_DATA_CHANGES => 'Personal data changes: Data: {userName} has successfully approved. Personal data: {oldData} changed to {newData}.',
            AccountActivityTrackingTypeEnum::REGISTERED_PARTNER => 'New partner registration: Registered partner ID: {partnerId} | Name: {partnerName}. Mentor: ID: {mentorId} | Name: {mentorName}.',
            AccountActivityTrackingTypeEnum::WALLET_TRANSFER => 'Wallet Transaction: Sender ID: {senderId} | Sender Name: {senderName}. Receiver ID: {receiverId} | Receiver Name: {receiverName}. Currency: {currency}. Amount: {amount}. Description: {description}.',
            AccountActivityTrackingTypeEnum::PAYMENT_FOR_ORDER => 'The amount of {amount} {currency} was deducted from your wallet for order #{orderNumber}.',
            AccountActivityTrackingTypeEnum::PAYMENT_FOR_SHIPPING => 'The amount of {amount} {currency} was deducted from your wallet for shipping on order #{orderNumber}.',
            AccountActivityTrackingTypeEnum::CANCELED_ORDER => 'The order #{orderNumber} was cancelled.',
            AccountActivityTrackingTypeEnum::CHANGED_ORDER_STATUS => 'The order’s #{orderNumber} status changed from {oldStatus} to {newStatus}.',
            AccountActivityTrackingTypeEnum::UPDATED_ORDER => 'The order’s #{orderNumber} information changed.',
            AccountActivityTrackingTypeEnum::COMBINED_ORDER => 'The order #{orderNumber} combined in #{combinedOrderNumber} combine order.',
            AccountActivityTrackingTypeEnum::UPDATED_COMBINED_ORDER => 'The combined order #{orderNumber} information changed.',
            AccountActivityTrackingTypeEnum::REGISTERED_PARTNER_BY_ROLE => 'Registered partner: ID: {partnerId} | Name: {partnerName} via Register PRO.',
            AccountActivityTrackingTypeEnum::REGISTERED_ROLE => 'Registered role: {role} | ID: {partnerId} | Name: {partnerName} via Register Role.',
            AccountActivityTrackingTypeEnum::CHARACTERISTIC_COMMENT => 'Created {type} characteristic comment: {comment}. To ID: {partnerId} | Name: {partnerName}.',
            AccountActivityTrackingTypeEnum::REMOVED_PRIORITY_PARTNER => 'Removed priority partner of partner ID: {partnerId} | Name: {partnerName}.',
            AccountActivityTrackingTypeEnum::BLOCKED_PARTNER => 'Blocked partner ID: {partnerId} | Name: {partnerName}.',
            AccountActivityTrackingTypeEnum::DELETED_PARTNER => 'Deleted partner ID: {partnerId} | Name: {partnerName}.',
            AccountActivityTrackingTypeEnum::DELETED_ROLE => 'Deleted Role ID: {partnerId} | Name: {partnerName}.',
            AccountActivityTrackingTypeEnum::APPROVED_PARTNER_PERSONAL_INFORMATION => 'Partner Personal information: ID: {partnerId} | Name: {partnerName} has been successfully approved.',
            AccountActivityTrackingTypeEnum::DECLINED_PARTNER_PERSONAL_INFORMATION => 'Partner Personal information: ID: {partnerId} | Name: {partnerName} has been declined.',
            AccountActivityTrackingTypeEnum::APPROVED_PARTNER_PRIORITY_INFORMATION => 'Partner Priority information: ID: {partnerId} | Name: {partnerName} has been successfully approved.',
            AccountActivityTrackingTypeEnum::DECLINED_PARTNER_PRIORITY_INFORMATION => 'Partner Priority information: ID: {partnerId} | Name: {partnerName} has been declined.',
            AccountActivityTrackingTypeEnum::SENT_NOTIFICATION => 'Sent notification: {message}  To: {to}',
            AccountActivityTrackingTypeEnum::GROUP_WITHDRAWAL => 'Completed a Group Withdrawal. Details: Wallet Currency: {currency} | Amount: {amount} | Total Amount: {totalAmount} | Description: {description}.',
            AccountActivityTrackingTypeEnum::GROUP_TRANSFER => 'Completed a Group Transfer. Details: Wallet Currency: {currency} | Amount: {amount} | Total Amount: {totalAmount} | Description: {description}.',
            AccountActivityTrackingTypeEnum::ENTERED_COUNTRY => 'Entered a country. Country: {name} | Currency: {currency}.',
            AccountActivityTrackingTypeEnum::DELETED_COUNTRY => 'Deleted a country: Country: {name}.',
            AccountActivityTrackingTypeEnum::PAYED_FOR_DELIVERY => 'Order #{orderNumber} delivery was paid by website. Combined Order: #{combinedOrderNumber}.',
            AccountActivityTrackingTypeEnum::PAYED_FOR_DELIVERY_FOR_SINGLE => 'Order #{orderNumber} delivery was paid by website.',
            AccountActivityTrackingTypeEnum::ADD_MORE_INFORMATION_FOR_ORDER => 'Add "{description}" more information for order. Order: #{orderNumber}.',
            AccountActivityTrackingTypeEnum::CHANGE_COMBINED_ORDER_STATUS => 'Change combined order status. Combined Order: #{combinedOrderNumber}.',
            AccountActivityTrackingTypeEnum::REMOVE_ORDER_FORM_COMBINED_ORDER => 'Remove #{orderNumber} from #{combinedOrderNumber} combined order.',
            AccountActivityTrackingTypeEnum::CHANGE_PRODUCT_AVAILABILITY_STATUS => 'Changed availability status from {from} to {to}. Product Name: {productName} | Product Code: {productCode}.',
            AccountActivityTrackingTypeEnum::CHANGE_PRODUCT_SPECIAL_STATUS => 'Changed special status from {from} to {to}. Product Name: {productName} | Product Code: {productCode}.',
            AccountActivityTrackingTypeEnum::CHANGE_PRODUCT_STORE_STOCK_AVAILABILITY => 'Changed store stock availability from {from} to {to}. Product Name: {productName} | Product Code: {productCode}.',
            AccountActivityTrackingTypeEnum::CHANGE_PRODUCT_GFT_AVAILABILITY => 'Changed GFT availability from {from} to {to}. Product Name: {productName} | Product Code: {productCode}.',
            AccountActivityTrackingTypeEnum::UPDATE_PRODUCT => 'Made changed on product: Product Name: {productName} | Product Code: {productCode}.',
            AccountActivityTrackingTypeEnum::ARCHIVE_PRODUCT => 'Archived product: Product Name: {productColorName} | Product Code: {productColorName}.',
            AccountActivityTrackingTypeEnum::CREATE_PRODUCT => 'Created product: Product Name: {productName} | Product Code: {productCode}.',
            AccountActivityTrackingTypeEnum::ADD_COLOR_TO_PRODUCT => 'Added color to product: Product Name: {productName} | Product Code: {productCode} | Color Name: {productColorName} | Color Code: {productColorCode}.',
            AccountActivityTrackingTypeEnum::CREATE_BRAND => 'Created a Brand {brandName}.',
            AccountActivityTrackingTypeEnum::UPDATE_BRAND => 'Changed Brand {brandName} details.',
            AccountActivityTrackingTypeEnum::DELETE_BRAND => 'Deleted Brand {brandName}.',
            AccountActivityTrackingTypeEnum::UPDATE_BRAND_STATUS => 'Changed Brand {brandName} showing on store form Off to On',
            AccountActivityTrackingTypeEnum::SAVE_NEW_BANNER => 'Saved new banner',
            AccountActivityTrackingTypeEnum::DELETED_BANNER => 'Deleted banner',
            AccountActivityTrackingTypeEnum::CREATE_CATEGORY => 'Created a Category {categoryName}.',
            AccountActivityTrackingTypeEnum::UPDATE_CATEGORY => 'Changed Category {categoryName} details.',
            AccountActivityTrackingTypeEnum::DELETE_CATEGORY => 'Deleted Category {categoryName}.',
            AccountActivityTrackingTypeEnum::UPDATE_CATEGORY_STATUS => 'Changed Category  {categoryName} showing on store form Off to On',
            AccountActivityTrackingTypeEnum::OPEN_STORE => 'Opened the store',
            AccountActivityTrackingTypeEnum::CLOSE_STORE => 'Closed the store',
            AccountActivityTrackingTypeEnum::OPEN_STORE_FOR => 'Opened the store for: ID: {userId} | Name: {userName}',
            AccountActivityTrackingTypeEnum::CLOSE_STORE_FOR => 'Closed the store for: ID: {userId} | Name: {userName}',
            AccountActivityTrackingTypeEnum::ADD_DELIVERY_REGION => 'Added delivery region {regionName}.',
            AccountActivityTrackingTypeEnum::CHANGE_DELIVERY_STATUS => 'Changed Delivery status of {regionName} from Off to On.',
            AccountActivityTrackingTypeEnum::CHANGE_DELIVERY_DETAILS => 'Changed Delivery details of {regionName}.',
            AccountActivityTrackingTypeEnum::DELETE_DELIVERY_REGION => 'Deleted region {regionName}.',
            AccountActivityTrackingTypeEnum::RESTORE_ARCHIVE_PRODUCT => 'Restored archived product : Product Name: {productColorName} | Product Code: {productColorCode}.',
            AccountActivityTrackingTypeEnum::UPDATE_PRODUCT_COUNT_IN_ORDER => 'Order: #{orderNumber}: Product {productCode} quantity updated from {oldQuantity} to {newQuantity}',
            AccountActivityTrackingTypeEnum::DELETE_PRODUCT_FROM_ORDER => 'Product {productCode} was deleted from order #{orderNumber}',
            AccountActivityTrackingTypeEnum::BLOCK_PARTNER_PRIORITY_STATUS => 'Blocked partner priority status. Partner ID: {partnerId} | Name: {partnerName}.',
            AccountActivityTrackingTypeEnum::UNBLOCK_PARTNER_PRIORITY_STATUS => 'Unblocked partner priority status. Partner ID: {partnerId} | Name: {partnerName}.',
            AccountActivityTrackingTypeEnum::UPDATE_USER_DATA => 'Updated ID: {userId} | Name: {userName} data : {changes}',
            AccountActivityTrackingTypeEnum::UPDATE_ORDER_ADDRESS => 'The order’s #{orderNumber} address changed to "{address}".',
            AccountActivityTrackingTypeEnum::BLOCK_USER_WALLET => 'Blocked user {walletType} wallet. User ID: {partnerId} | Name: {partnerName}',
            AccountActivityTrackingTypeEnum::UNBLOCK_USER_WALLET => 'Unblocked user {walletType} wallet. User ID: {partnerId} | Name: {partnerName}',
            AccountActivityTrackingTypeEnum::UPDATE_ORDER_REGION => 'Order: #{orderNumber} region from {oldRegion} to {newRegion}. Shipping amount changed from {oldShippingAmount} to {newShippingAmount}.',
            AccountActivityTrackingTypeEnum::CONFIRMED_ORDER => 'Confirmed order #{orderNumber}.',
            AccountActivityTrackingTypeEnum::PAYED_FOR_COMBINED_DELIVERY => 'Payed for Combined Order delivery. Combined Order: #{orderNumber}.',
            AccountActivityTrackingTypeEnum::ADD_PRODUCT_IN_ORDER => 'Order #{orderNumber} – New item added: SKU {productColorCode}, Quantity: {quantity}.',
        };
    }
}
