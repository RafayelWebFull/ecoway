<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Invoice\ActivateInvoiceTypeStatusRequest;
use App\Http\Requests\Admin\Invoice\GetGroupInvoiceRequest;
use App\Http\Requests\Admin\Invoice\GetSingleInvoiceRequest;
use App\Http\Resources\Admin\Invoice\ActiveInvoiceTypeResource;
use App\Http\Resources\Admin\Invoice\GroupInvoiceResource;
use App\Http\Resources\Admin\Invoice\SingleInvoiceResource;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;

final class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
    ) {}

    public function getSingleInvoice(GetSingleInvoiceRequest $request): SingleInvoiceResource|JsonResponse
    {
        $invoice = $this->invoiceService->getSingleInvoice($request->validated());

        if ($invoice) {
            return SingleInvoiceResource::make($invoice);
        }

        return $this->response400();
    }

    public function getGroupInvoice(GetGroupInvoiceRequest $request): GroupInvoiceResource|JsonResponse
    {
        $groupInvoice = $this->invoiceService->getGroupInvoice($request->validated());

        if ($groupInvoice) {
            return GroupInvoiceResource::make($groupInvoice);
        }

        return $this->response400();
    }

    public function getActiveInvoice(): JsonResponse|ActiveInvoiceTypeResource|array
    {
        $activeInvoiceType = $this->invoiceService->getActiveInvoiceType();

        if ($activeInvoiceType === []) {
            return [];
        }

        if ($activeInvoiceType) {
            return ActiveInvoiceTypeResource::make($activeInvoiceType);
        }

        return $this->response400();
    }

    public function activateInvoiceTypeStatus(ActivateInvoiceTypeStatusRequest $request): JsonResponse
    {
        $groupInvoice = $this->invoiceService->activateInvoiceTypeStatus($request->validated());

        if ($groupInvoice) {
            return $this->response200();
        }

        return $this->response400();
    }
}
