<?php

namespace App\Services;

use App\Enums\PromotionOwnerTypeEnum;
use App\Enums\PromotionTriggerTypeEnum;
use App\Enums\PromotionTypeEnum;
use App\Enums\RoleEnum;
use App\Formatters\Interfaces\PromotionFilterRequestFormatterInterface;
use App\Models\Promotion;
use App\Repository\CartRepositoryInterface;
use App\Repository\Eloquent\LanguageRepository;
use App\Repository\Eloquent\PromotionTranslationRepository;
use App\Repository\FileRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\PromotionBranchRepositoryInterface;
use App\Repository\PromotionCountryRegionRepositoryInterface;
use App\Repository\PromotionProductRepositoryInterface;
use App\Repository\PromotionRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


final class PromotionService extends BaseService
{

    public function __construct(
        protected PromotionRepositoryInterface              $repo,
        protected PromotionFilterRequestFormatterInterface  $promotionRequestFormatter,
        protected PromotionProductRepositoryInterface       $promotionProductRepo,
        protected ProductColorRepositoryInterface           $productColorRepo,
        protected PromotionBranchRepositoryInterface        $branchRepo,
        protected PromotionCountryRegionRepositoryInterface $promotionCountryRegionRepo,
        protected UserRepositoryInterface                   $userRepo,
        protected LanguageRepository                        $languageRepository,
        protected FileRepositoryInterface                   $fileRepository,
        protected PromotionTranslationRepository            $promotionTranslationRepository,
        protected CartRepositoryInterface                   $cartRepository,
    ){}

    public function getAll($filters)
    {
        try {
            $formattedFilters = ($this->promotionRequestFormatter)($filters);

            return $this->repo->filterPromotions($formattedFilters, $filters['language_code']);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function getPromotionById(int $promotionId)
    {
        try {
            $promotion = $this->repo->getPromotionWIthProductStock($promotionId);
            $this->addBranchScope($promotion);

            return $promotion;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function create(array $data)
    {

        try {
            return DB::transaction(function () use ($data) {
                $formattedFilters = ($this->promotionRequestFormatter)($data);

                $promotion = $this->createPromotion($data, $formattedFilters);

                $this->syncCountryRegions($formattedFilters->getGeoFilter(), $promotion);
                $this->syncBranches($promotion->id, $data['branch_restrictions']);
                $this->syncProducts($promotion->id, $data['products']);

                if ($data['type'] != PromotionTypeEnum::SKU_DISCOUNT->value) {
                    $type = PromotionTypeEnum::from((int)$data['type']);
                    $handlerMethod = $type->handler();
                    $this->$handlerMethod($promotion, $data);
                }
                return $this->repo->getPromotionByIdWithTranslation($promotion->id, $data['language_code']);
            });
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function update(int $id, array $data)
    {
        try {
            return DB::transaction(function () use ($id, $data) {
                $formattedFilters = ($this->promotionRequestFormatter)($data);
                $promotion = $this->updatePromotion($id, $data, $formattedFilters);
                $branchRestrictions = $formattedFilters->getBranchRestrictions();

                if (!empty($data['products'])) {
                    $this->syncProducts($promotion->id, $data['products']);
                }

                if ($formattedFilters->getGeoFilter()) {
                    $this->syncCountryRegions($formattedFilters->getGeoFilter(), $promotion);
                }

                //Branches
                if (!empty($branchRestrictions)) {
                    $this->syncBranches($promotion->id, $branchRestrictions);
                }

                //End of branches
                if ($promotion['type']->value != PromotionTypeEnum::SKU_DISCOUNT->value) {
                    $handlerMethod = $promotion['type']->handler();
                    $this->$handlerMethod($promotion, $data);
                }

                return $this->repo->getPromotionByIdWithTranslation($promotion->id, $data['language_code']);
            });
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function delete(int $id)
    {
        try {
            $this->cartRepository->deletePromotionUsedProduct($id);
            $this->promotionProductRepo->deletePromotionProducts($id);
            return $this->repo->delete($id);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function preview(array $cart): array
    {
        try {
            return [
                'cart' => $cart,
                'applied_promotions' => [],
            ];
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function apply(array $order): array
    {
        try {
            return [
                'order' => $order,
                'applied_promotions' => [],
            ];
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function getProductsForUpdateOrder(array $validatedData): object|false
    {
        try {
            $languageCode = $validatedData['language_code'];
            $productCodeOrName = $validatedData['product_code_or_name'];

            return $this->productColorRepo->searchProductsForPromotion(
                $productCodeOrName,
                $languageCode
            );
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    protected function syncProducts(int $promotionId, array $products)
    {
        $data = [];

        foreach ($products as $productColorId => $product) {
            $data[$productColorId] = [
                'discounted_price' => round($product['cu'], 2),
                'discounted_point' => round($product['pv'], 2),
                'discount_percent' => $product['discount'],
            ];
        }
        $this->repo->syncProducts($promotionId, $data);
    }

    protected function syncBranches(int $promotionID, array $branchRestrictions)
    {
        $branchScope = PromotionOwnerTypeEnum::SPECIFIC->value;

        if (empty($branchRestrictions)) return;

        foreach ($branchRestrictions as $branch) {
            if ((int)$branch == PromotionOwnerTypeEnum::ALL->value) {
                $branchScope = PromotionOwnerTypeEnum::ALL->value;

                $branchRestrictions = $this->userRepo->getRoleUsers(RoleEnum::BRANCH_ACCOUNT->label())->pluck('id')->toArray();

                break;
            } elseif ((int)$branch === PromotionOwnerTypeEnum::ONLINE_ONLY->value) {
                $branchScope = PromotionOwnerTypeEnum::ONLINE_ONLY->value;
                $branchRestrictions = array_values(array_filter($branchRestrictions, fn($x) => $x != PromotionOwnerTypeEnum::ONLINE_ONLY->value));
            }
        }
        $this->repo->syncBranches($promotionID, $branchRestrictions);

        $this->repo->updateById($promotionID, ['branch_scope' => $branchScope]);

    }

    public function syncCountryRegions(array $data, Promotion $promotion): void
    {
        $promotion->regionsForCountry()->sync($data);
    }

    public function addBranchScope(Promotion $promotion): void
    {
        if ($promotion->branch_scope == PromotionOwnerTypeEnum::ALL->value) {
            $extraBranches = collect([
                (object)['branch_id' => PromotionOwnerTypeEnum::ALL->value],
                (object)['branch_id' => PromotionOwnerTypeEnum::ONLINE_ONLY->value],
            ]);
            $promotion->setRelation('branches', $promotion->branches->concat($extraBranches));
        } else if ($promotion->branch_scope == PromotionOwnerTypeEnum::ONLINE_ONLY->value) {
            $promotion->branches->push((object)[
                'branch_id' => PromotionOwnerTypeEnum::ONLINE_ONLY->value
            ]);
        }
    }

    protected function handleGroupDiscount(Promotion $promotion, array $data)
    {
        $tableName = $promotion->getTable();
        $fileData = $data['banner'] ?? null;
        $fileId = $promotion->files?->id;
        if ($fileData) {
            if ($fileId) {
                $oldFile = $this->fileRepository->firstWhere(['id' => $fileId])->name;
                $this->deleteMedia($oldFile);
                $this->updateFile($promotion, $fileData, $tableName, $oldFile, 'files', $fileId);
            } else {
                $this->uploadFile($fileData, $tableName, $promotion, 'files');
            }
        }
        if (isset($data['description'])) {
            foreach ($data['description'] as $lang => $description) {
                $langId = $this->languageRepository->firstWhere(['locale' => $lang])->id;
                $this->promotionTranslationRepository->updateOrCreate(
                    [
                        'promotion_id' => $promotion->id,
                        'language_id' => $langId,
                    ],
                    [
                        'description' => $description,
                    ]
                );
            }
        }

    }

    public function createPromotion($data, $formatedData)
    {
        $personalPvTerms = $formatedData->getPersonalPvTerms();
        $accessToPromotion = $formatedData->getAccessList();
        if($personalPvTerms) {
            $data['period_id'] = $personalPvTerms['period'];
            $data['from_pv'] = $personalPvTerms['from_pv'];
            $data['to_pv'] = $personalPvTerms['to_pv'];
        }
        $data['trigger_type'] = PromotionTriggerTypeEnum::PRODUCT_IN_CART->value;
        $data['access_to_promotion'] = $accessToPromotion;

       return $this->repo->create($data);
    }

    public function updatePromotion($id, $data, $formatedData)
    {
        $personalPvTerms = $formatedData->getPersonalPvTerms();
        $accessToPromotion = $formatedData->getAccessList();

        if(!empty($personalPvTerms)) {
            $data['period_id'] = $personalPvTerms['period'];
            $data['from_pv'] = $personalPvTerms['from_pv'];
            $data['to_pv'] = $personalPvTerms['to_pv'];
        }
        if($accessToPromotion){
            $data['access_to_promotion'] = $accessToPromotion;
        }

       return $this->repo->getUpdatedPromotion($id, $data);
    }

    public function getPromotionWithProducts(string $languageCode)
    {
        $user = auth()->guard('api')->user();
        if($user) {
            $promotionsWithProducts = $this->repo->getPromotionWithProducts($user, $languageCode);
            $promotionsWithProducts->each(function ($promotion) use ($user) {
                $promotion->total_original_cu = $promotion->products
                    ->sum(fn($item) => $item->productColor->product->price_cu ?? 0);
                $promotion->total_original_pv = $promotion->products
                    ->sum(fn($item) => $item->productColor->product->point ?? 0);
                $promotion->total_discounted_pv = array_sum(array_column($promotion->products->toArray(), 'discounted_point'));
                $promotion->total_discounted_cu = array_sum(array_column($promotion->products->toArray(), 'discounted_price'));
            });
            return $promotionsWithProducts;
        }
        return ;

    }

}
