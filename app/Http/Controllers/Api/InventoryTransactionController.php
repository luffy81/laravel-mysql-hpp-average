<?php

// app/Http/Controllers/Api/InventoryTransactionController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInventoryTransactionRequest;
use App\Http\Requests\UpdateInventoryTransactionRequest;
use App\Interfaces\InventoryRepositoryInterface;
use App\Interfaces\InventoryServiceInterface;
use Illuminate\Http\JsonResponse;

class InventoryTransactionController extends Controller
{
    protected $inventoryService;
    protected $inventoryRepository;

    public function __construct(InventoryServiceInterface $inventoryService, InventoryRepositoryInterface $inventoryRepository)
    {
        $this->inventoryService = $inventoryService;
        $this->inventoryRepository = $inventoryRepository;
    }

    public function index(): JsonResponse
    {
        return response()->json($this->inventoryRepository->getAllTransactions());
    }

    public function store(StoreInventoryTransactionRequest $request): JsonResponse
    {
        try {
            $transaction = $this->inventoryService->addTransaction($request->validated());
            return response()->json($transaction, 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->inventoryRepository->getTransactionById($id));
    }

    public function update(UpdateInventoryTransactionRequest $request, string $id): JsonResponse
    {
        try {
            $transaction = $this->inventoryService->updateTransaction($id, $request->validated());
            return response()->json($transaction);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            $this->inventoryService->removeTransaction($id);
            return response()->json(null, 204);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
