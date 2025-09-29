<?php
// app/Repositories/InventoryRepository.php
namespace App\Repositories;

use App\Interfaces\InventoryRepositoryInterface;
use App\Models\InventoryTransaction;
use Illuminate\Support\Collection;

class InventoryRepository implements InventoryRepositoryInterface
{
    public function getAllTransactions()
    {
        return InventoryTransaction::orderBy('transaction_date')->orderBy('created_at')->get();
    }

    public function getTransactionById(int $id)
    {
        return InventoryTransaction::findOrFail($id);
    }

    public function deleteTransaction(int $id)
    {
        return InventoryTransaction::destroy($id);
    }

    public function createTransaction(array $data)
    {
        return InventoryTransaction::create($data);
    }

    public function updateTransaction(int $id, array $data)
    {
        $transaction = InventoryTransaction::findOrFail($id);
        $transaction->update($data);
        return $transaction;
    }

    public function getPreviousTransaction(\DateTime $date, int $excludeId = null)
    {
        return InventoryTransaction::where('transaction_date', '<=', $date->format('Y-m-d'))
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->first();
    }

//    public function getSubsequentTransactions(\DateTime $date, int $excludeId = null)
//    {
//        return InventoryTransaction::where('transaction_date', '>=', $date->format('Y-m-d'))
//            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
//            ->orderBy('transaction_date', 'asc')
//            ->orderBy('created_at', 'asc')
//            ->get();
//    }
    public function getSubsequentTransactions(InventoryTransaction $startPoint)
    {
        // Query ini akan mencari transaksi dengan:
        // 1. Tanggal yang lebih besar DARI tanggal startPoint.
        // ATAU
        // 2. Tanggal yang SAMA DENGAN startPoint, TAPI waktu pembuatannya (created_at) lebih baru.
        return InventoryTransaction::where(function ($query) use ($startPoint) {
            $query->where('transaction_date', '>', $startPoint->transaction_date)
                ->orWhere(function ($query) use ($startPoint) {
                    $query->where('transaction_date', '=', $startPoint->transaction_date)
                        ->where('created_at', '>', $startPoint->created_at);
                });
        })
            ->orderBy('transaction_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function updateMultiple(array $transactions)
    {
        foreach ($transactions as $tx) {
            InventoryTransaction::where('id', $tx['id'])->update($tx);
        }
    }
}
