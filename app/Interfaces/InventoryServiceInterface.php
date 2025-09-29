<?php
namespace App\Interfaces;

interface InventoryServiceInterface
{
    public function addTransaction(array $data);
    public function updateTransaction(int $id, array $data);
    public function removeTransaction(int $id);
}
