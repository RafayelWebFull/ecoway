<?php

namespace App\Formatters;

use App\Formatters\Interfaces\CartRequestFormatterInterface;

final class CartRequestFormatter implements CartRequestFormatterInterface
{
    protected ?int $productColorId;

    protected ?int $quantity;

    protected ?string $languageCode;

    protected ?array $productColorIds;
    protected ?int $setQuantity;

    protected ?int $promotionId;

    public function __invoke(array $request): self
    {
        $this->productColorId = isset($request['product_color_id']) ? (int) $request['product_color_id'] : null;
        $this->quantity = isset($request['quantity']) ? (int) $request['quantity'] : null;
        $this->languageCode = isset($request['language_code']) ? (string) $request['language_code'] : null;
        $this->productColorIds = isset($request['product_color_ids']) ? (array) $request['product_color_ids'] : null;
        $this->setQuantity = isset($request['set_quantity']) ? (int) $request['set_quantity'] : null;
        $this->promotionId = isset($request['promotion_id']) ? (int) $request['promotion_id'] : null;

        return $this;
    }

    public function getProductColorId(): ?int
    {
        return $this->productColorId;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function getLanguageCode(): ?string
    {
        return $this->languageCode;
    }

    public function getProductColorIds(): ?array
    {
        return $this->productColorIds;
    }

    public function getSetQuantity(): ?int
    {
        return $this->setQuantity;
    }

    public function getPromotionId(): ?int
    {
        return $this->promotionId;
    }
}
