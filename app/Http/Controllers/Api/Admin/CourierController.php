<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Courier\CreateCourierRequest;
use App\Http\Requests\Admin\Courier\GetCourierRequest;
use App\Http\Requests\Admin\Courier\UpdateCourierRequest;
use App\Http\Resources\Admin\Courier\CourierResource;
use App\Services\CourierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CourierController extends Controller
{
    public function __construct(
        private readonly CourierService $courierService,
    ) {}

    public function store(CreateCourierRequest $request): CourierResource|JsonResponse
    {
        $courier = $this->courierService->store($request->validated());

        if ($courier) {
            return CourierResource::make($courier);
        }

        return $this->response400();
    }

    public function index(GetCourierRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $couriers = $this->courierService->index($request->validated());

        if ($couriers) {
            return CourierResource::collection($couriers);
        }

        return $this->response400();
    }

    public function show(int $courierId): CourierResource|JsonResponse
    {
        $courier = $this->courierService->getCourier($courierId);

        if ($courier) {
            return CourierResource::make($courier);
        }

        return $this->response400();
    }

    public function update(UpdateCourierRequest $request, int $courierId): CourierResource|JsonResponse
    {
        $courier = $this->courierService->update($request->validated(), $courierId);

        if ($courier) {
            return CourierResource::make($courier);
        }

        return $this->response400();
    }

    public function destroy(int $courierId): JsonResponse
    {
        $isDeleted = $this->courierService->destroy($courierId);

        if ($isDeleted) {
            return $this->response200();
        }

        return $this->response400();
    }
}
