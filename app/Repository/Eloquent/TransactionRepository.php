<?php

namespace App\Repository\Eloquent;

use App\Enums\OrderPaymentForType;
use App\Enums\TransactionActionEnum;
use App\Enums\TransactionReasonEnum;
use App\Formatters\Interfaces\FinanceOperationRequestFormatterInterface;
use App\Formatters\Interfaces\GetListOfBonusesRequestFormatterInterface;
use App\Formatters\Interfaces\GetTransactionRequestFormatterInterface;
use App\Models\Transaction;
use App\Repository\TransactionRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class TransactionRepository extends BaseRepository implements TransactionRepositoryInterface
{
    public function __construct(
        Transaction $model
    ) {
        parent::__construct($model);
    }

    public function getTransactionsForPartner(int $userId, GetTransactionRequestFormatterInterface $filters)
    {
        $query = $this->model->with(['userIdFrom', 'userIdTo'])->newQuery();

        $query->where(function ($query) use ($userId) {
            $query->where('user_id_to', $userId)->orWhere('user_id_from', $userId);
        });

        $senderSsidOrName = $filters->getSenderSsidOrName();
        $receiverSsidOrName = $filters->getReceiverSsidOrName();
        $amountFrom = $filters->getAmountFrom();
        $amountTo = $filters->getAmountTo();
        $walletType = $filters->getWalletType();
        $currencyType = $filters->getCurrencyType();
        $reason = $filters->getReason();
        $action = $filters->getAction();
        $startDate = $filters->getStartDate();
        $endDate = $filters->getEndDate();
        $perPage = $filters->getPerPage();

        if ($senderSsidOrName !== null) {
            $query->whereHas('userIdFrom', function ($query) use ($senderSsidOrName) {
                $query->where('ssid', 'like', '%'.$senderSsidOrName.'%')
                    ->orWhere('name', 'like', '%'.$senderSsidOrName.'%');
            });
        }

        if ($receiverSsidOrName !== null) {
            $query->whereHas('userIdTo', function ($query) use ($receiverSsidOrName) {
                $query->where('ssid', 'like', '%'.$receiverSsidOrName.'%')
                    ->orWhere('name', 'like', '%'.$receiverSsidOrName.'%');
            });
        }

        if ($reason !== null) {
            if ($reason === TransactionReasonEnum::TRANSFER->value) {
                $query->whereNull('order_id');
            }

            if ($reason === TransactionReasonEnum::ORDER->value) {
                $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value);
            }

            if ($reason === TransactionReasonEnum::SHIPPING->value) {
                $query->where('order_payment_for_type', OrderPaymentForType::SHIPPING->value);
            }

            if ($reason === TransactionReasonEnum::BONUS->value) {
                $query->whereNull('order_id')->whereNotNull('bonus_type');
            }
        }

        if ($action !== null) {
            if ($action === TransactionActionEnum::DEPOSIT->value) {
                $query->where('user_id_to', $userId);
            }

            if ($action === TransactionActionEnum::WITHDRAWAL->value) {
                $query->where('user_id_from', $userId);
            }
        }

        if ($currencyType !== null) {
            $query->where('currency_type', $currencyType);
        }

        if ($walletType !== null) {
            $query->where('wallet_type', $walletType);
        }

        if ($startDate !== null) {
            $query->where('created_at', '>=', $startDate);
        }

        if ($endDate !== null) {
            $query->where('created_at', '<=', $endDate);
        }

        if ($amountFrom !== null) {
            $query->where('amount', '>=', $amountFrom);
        }

        if ($amountTo !== null) {
            $query->where('amount', '<=', $amountTo);
        }

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getTransactionsForAdmin(
        FinanceOperationRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator {
        $query = $this->transactionsQuery($formatedFilters);
        $perPage = $formatedFilters->getPerPage();

       return $query->paginate($perPage);
    }

    public function getWalletTransactionsForAdmin(
        int $userId,
        GetTransactionRequestFormatterInterface $formatedFilters
    ): LengthAwarePaginator {
        $query = $this->model->newQuery()
            ->where(function ($query) use ($userId) {
                $query->where('user_id_from', $userId)
                    ->orWhere('user_id_to', $userId);
            })
            ->with(['userIdFrom', 'userIdTo']);
        $senderSsidOrName = $formatedFilters->getSenderSsidOrName();
        $receiverSsidOrName = $formatedFilters->getReceiverSsidOrName();
        $amountFrom = $formatedFilters->getAmountFrom();
        $amountTo = $formatedFilters->getAmountTo();
        $currencyType = $formatedFilters->getCurrencyType();
        $walletType = $formatedFilters->getWalletType();
        $reason = $formatedFilters->getReason();
        $action = $formatedFilters->getAction();
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();
        $perPage = $formatedFilters->getPerPage();

        $query->when($walletType !== null, function ($query) use ($walletType) {
            $query->where('wallet_type', $walletType);
        })
            ->when($senderSsidOrName !== null, function ($query) use ($senderSsidOrName) {
                $query->whereHas('userIdFrom', function ($query) use ($senderSsidOrName) {
                    $query->where('ssid', 'like', '%'.$senderSsidOrName.'%')
                        ->orWhere('name', 'like', '%'.$senderSsidOrName.'%');
                });
            })
            ->when($receiverSsidOrName !== null, function ($query) use ($receiverSsidOrName) {
                $query->whereHas('userIdTo', function ($query) use ($receiverSsidOrName) {
                    $query->where('ssid', 'like', '%'.$receiverSsidOrName.'%')
                        ->orWhere('name', 'like', '%'.$receiverSsidOrName.'%');
                });
            })
            ->when($reason !== null, function ($query) use ($reason) {
                if ($reason === TransactionReasonEnum::TRANSFER->value) {
                    $query->whereNull('order_id')->whereNull('bonus_type');
                }

                if ($reason === TransactionReasonEnum::ORDER->value) {
                    $query->where('order_payment_for_type', OrderPaymentForType::ORDER->value);
                }

                if ($reason === TransactionReasonEnum::SHIPPING->value) {
                    $query->where('order_payment_for_type', OrderPaymentForType::SHIPPING->value);
                }

                if ($reason === TransactionReasonEnum::BONUS->value) {
                    $query->whereNull('order_id')->whereNotNull('bonus_type');
                }
            })
            ->when($action !== null, function ($query) use ($action, $userId) {
                if ($action === TransactionActionEnum::DEPOSIT->value) {
                    $query->where('user_id_to', $userId);
                }

                if ($action === TransactionActionEnum::WITHDRAWAL->value) {
                    $query->where('user_id_from', $userId);
                }
            })
            ->when($startDate !== null, function ($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate);
            })
            ->when($endDate !== null, function ($query) use ($endDate) {
                $query->where('created_at', '<=', $endDate);
            })
            ->when($amountFrom !== null, function ($query) use ($amountFrom) {
                $query->where('amount', '>=', $amountFrom);
            })
            ->when($amountTo !== null, function ($query) use ($amountTo) {
                $query->where('amount', '<=', $amountTo);
            })
            ->when($currencyType !== null, function ($query) use ($currencyType) {
                $query->where('currency_type', $currencyType);
            });

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getWalletTransactionReceiverSum(int $walletId)
    {
        return $this->model->where('wallet_id_to', $walletId)->sum('amount');
    }

    public function getWalletTransactionSentSum(int $walletId)
    {
        return $this->model->where('wallet_id_from', $walletId)->sum('amount');
    }

    public function getPeriodSentBonusesByWallet(int $periodId, int $walletType): float
    {
        return $this->model
            ->whereNotNull('bonus_type')
            ->where('wallet_type', $walletType)
            ->where('period_id', $periodId)
            ->sum('amount');
    }

    public function getBonusesByPeriod(int $userId, int $periodId, int $bonusType): float
    {
        return $this->model
            ->where('user_id_to', $userId)
            ->where('period_id', $periodId)
            ->where('bonus_type', $bonusType)
            ->sum('amount');
    }

    public function getListOfBonuses(
        GetListOfBonusesRequestFormatterInterface $formatedFilters,
        int $periodId,
        int $userId,
    ): LengthAwarePaginator {
        $perPage = $formatedFilters->getPerPage();

        return $this->model->newQuery()
            ->whereNotNull('bonus_type')
            ->where('user_id_to', $userId)
            ->where('period_id', $periodId)
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getListOfBonusesForExport(int $periodId, int $userId): object
    {
        return $this->model->newQuery()
            ->whereNotNull('bonus_type')
            ->where('user_id_to', $userId)
            ->where('period_id', $periodId)
            ->get();
    }

    public function getTotalOrderAmountByDate(array $data, int $type): float
    {
        $startDate = $data['start_date'] ?? null;
        $endDate = $data['end_date'] ?? null;
        $query = $this->model
            ->where('currency_type', $type)
            ->whereNotNull('order_id')
            ->newQuery();

        $query->when($startDate !== null, function ($query) use ($startDate) {
            $query->where('created_at', '>=', $startDate);
        })
            ->when($endDate !== null, function ($query) use ($endDate) {
                $query->where('created_at', '<=', $endDate);
            });

        return $query->sum('amount');
    }

    public function getTransactionsForExport(FinanceOperationRequestFormatterInterface $formatedFilters): object
    {
            $query = $this->transactionsQuery($formatedFilters);
            return $query->get();
    }

    private function transactionsQuery(FinanceOperationRequestFormatterInterface $formatedFilters) {
        $query = $this->model->with([
            'userIdFrom',
            'userIdTo',
            'walletIdFrom',
            'walletIdTo',
        ])->newQuery();

        $operationNumber = $formatedFilters->getOperationNumber();
        $senderNameOrSsid = $formatedFilters->getSenderNameOrSsid();
        $receiverNameOrSsid = $formatedFilters->getReceiverNameOrSsid();
        $description = $formatedFilters->getDescription();
        $amountFrom = $formatedFilters->getAmountFrom();
        $amountTo = $formatedFilters->getAmountTo();
        $currencyId = $formatedFilters->getCurrencyType();
        $startDate = $formatedFilters->getStartDate();
        $endDate = $formatedFilters->getEndDate();

        if ($operationNumber !== null) {
            $query->where('id', 'like', '%'.$operationNumber.'%');
        }

        if ($senderNameOrSsid !== null) {
            $query->whereHas('userIdFrom', function ($query) use ($senderNameOrSsid) {
                $query->where('ssid', 'like', '%'.$senderNameOrSsid.'%')
                    ->orWhere('name', 'like', '%'.$senderNameOrSsid.'%');
            });
        }

        if ($currencyId !== null) {
            $query->where('currency_type', $currencyId);
        }

        if ($receiverNameOrSsid !== null) {
            $query->whereHas('userIdTo', function ($query) use ($receiverNameOrSsid) {
                $query->where('ssid', 'like', '%'.$receiverNameOrSsid.'%')
                    ->orWhere('name', 'like', '%'.$receiverNameOrSsid.'%');
            });
        }

        if ($description !== null) {
            $query->where('description', 'like', '%'.$description.'%');
        }

        if ($amountFrom !== null) {
            $query->where('amount', '>=', $amountFrom);
        }

        if ($amountTo !== null) {
            $query->where('amount', '<=', $amountTo);
        }

        if ($startDate !== null) {
            $query->where('created_at', '>=', $startDate);
        }

        if ($endDate !== null) {
            $query->where('created_at', '<=', $endDate);
        }

        return $query->orderByDesc('created_at');
    }
}
