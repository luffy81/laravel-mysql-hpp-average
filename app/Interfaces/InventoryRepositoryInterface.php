<?php
namespace App\Interfaces;
use App\Models\InventoryTransaction;

interface InventoryRepositoryInterface
{
    public function getAllTransactions();
    public function getTransactionById(int $id);
    public function deleteTransaction(int $id);
    public function createTransaction(array $data);
    public function updateTransaction(int $id, array $data);
    public function getPreviousTransaction(\DateTime $date, int $excludeId = null);
//    public function getSubsequentTransactions(\DateTime $date, int $excludeId = null);
    public function getSubsequentTransactions(InventoryTransaction $startPoint);
    public function updateMultiple(array $transactions);
}
