<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Interfaces\InventoryRepositoryInterface;
use App\Interfaces\InventoryServiceInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use App\Models\InventoryTransaction; // Pastikan model di-import

class InventoryService implements InventoryServiceInterface
{
    /**
     * @var InventoryRepositoryInterface
     */
    protected $inventoryRepository;

    /**
     * InventoryService constructor.
     *
     * @param InventoryRepositoryInterface $inventoryRepository
     */
    public function __construct(InventoryRepositoryInterface $inventoryRepository)
    {
        $this->inventoryRepository = $inventoryRepository;
    }

    /**
     * Menambahkan transaksi baru dan memicu kalkulasi ulang.
     *
     * @param array $data
     * @return InventoryTransaction
     */
    public function addTransaction(array $data): InventoryTransaction
    {
        // Menggunakan DB Transaction untuk memastikan semua proses berhasil atau dibatalkan (rollback).
        return DB::transaction(function () use ($data) {
            $transactionDate = new \DateTime($data['date']);

            // 1. Cari transaksi terakhir SEBELUM tanggal data baru.
            $previousTransaction = $this->inventoryRepository->getPreviousTransaction($transactionDate);

            // 2. Hitung nilai untuk transaksi saat ini berdasarkan data sebelumnya.
            $currentTransactionValues = $this->calculateTransactionValues($data, $previousTransaction);

            // 3. Buat record baru di database.
            $newTransaction = $this->inventoryRepository->createTransaction($currentTransactionValues);

            // 4. Hitung ulang semua transaksi SETELAH record baru ini.
            $this->recalculateSubsequentTransactions($newTransaction);

            return $newTransaction;
        });
    }

    /**
     * Memperbarui transaksi yang ada dan memicu kalkulasi ulang.
     *
     * @param int $id
     * @param array $data
     * @return InventoryTransaction
     */
    public function updateTransaction(int $id, array $data): InventoryTransaction
    {
        return DB::transaction(function () use ($id, $data) {
            $transactionDate = new \DateTime($data['date']);

            // 1. Cari transaksi terakhir SEBELUM tanggal data yang diupdate (kecualikan data itu sendiri).
            $previousTransaction = $this->inventoryRepository->getPreviousTransaction($transactionDate, $id);

            // 2. Hitung ulang nilai untuk data yang sedang diupdate.
            $updatedDataValues = $this->calculateTransactionValues($data, $previousTransaction);

            // 3. Update record di database.
            $this->inventoryRepository->updateTransaction($id, $updatedDataValues);
            $updatedTransaction = $this->inventoryRepository->getTransactionById($id);

            // 4. Hitung ulang semua transaksi SETELAH record yang diupdate ini.
            $this->recalculateSubsequentTransactions($updatedTransaction);

            return $updatedTransaction;
        });
    }

    /**
     * Menghapus transaksi dan memicu kalkulasi ulang.
     *
     * @param int $id
     * @return void
     */
    public function removeTransaction(int $id): void
    {
        DB::transaction(function () use ($id) {
            $transactionToRemove = $this->inventoryRepository->getTransactionById($id);
            $transactionDate = $transactionToRemove->transaction_date;

            // 1. Hapus record dari database.
            $this->inventoryRepository->deleteTransaction($id);

            // 2. Cari transaksi terakhir SEBELUM tanggal data yang dihapus.
            $previousTransaction = $this->inventoryRepository->getPreviousTransaction($transactionDate);

            // 3. Hitung ulang semua transaksi SETELAH record yang dihapus, dimulai dari data sebelumnya.
            $this->recalculateSubsequentTransactions($previousTransaction);
        });
    }

    /**
     * Logika inti untuk menghitung semua nilai dalam satu baris transaksi.
     *
     * @param array $data Data input (type, qty, price, date)
     * @param InventoryTransaction|null $previousTransaction Objek transaksi sebelumnya
     * @return array
     */
    private function calculateTransactionValues(array $data, ?InventoryTransaction $previousTransaction): array
    {
        // Jika penjualan, kuantitas dibuat negatif.
        $qty = ($data['type'] === TransactionType::PENJUALAN->value) ? -abs($data['qty']) : abs($data['qty']);

        // Ambil saldo dari transaksi sebelumnya, atau 0 jika ini data pertama.
        $prevQtyBalance = $previousTransaction ? $previousTransaction->qty_balance : 0;
        $prevValueBalance = $previousTransaction ? $previousTransaction->value_balance : 0;
        $prevHpp = $previousTransaction ? $previousTransaction->hpp : 0;

        // Cost: Jika pembelian, ambil dari harga. Jika penjualan, ambil dari HPP sebelumnya.
        $cost = ($data['type'] === TransactionType::PEMBELIAN->value) ? $data['price'] : $prevHpp;
        $totalCost = $qty * $cost;

        // Hitung saldo baru.
        $qtyBalance = $prevQtyBalance + $qty;

        // Validasi: Stok tidak boleh minus.
        if ($qtyBalance < 0) {
            throw new InvalidArgumentException('Stock cannot be negative. Calculation aborted.');
        }

        $valueBalance = $prevValueBalance + $totalCost;

        // HPP: Hitung HPP baru, hindari pembagian dengan nol.
        $hpp = ($qtyBalance > 0) ? ($valueBalance / $qtyBalance) : 0;

        return [
            'description' => $data['type'],
            'transaction_date' => $data['date'],
            'qty' => $qty,
            'price' => $data['price'] ?? null,
            'cost' => $cost,
            'total_cost' => $totalCost,
            'qty_balance' => $qtyBalance,
            'value_balance' => $valueBalance,
            'hpp' => $hpp,
        ];
    }

    /**
     * Menghitung ulang semua transaksi setelah titik awal yang diberikan.
     *
     * @param InventoryTransaction|null $startPoint Transaksi terakhir yang valid sebagai titik awal.
     * @return void
     */
    private function recalculateSubsequentTransactions(?InventoryTransaction $startPoint): void
    {
        $previousTx = $startPoint;

        // Jika tidak ada titik awal (misal: semua data dihapus), hentikan proses.
        if (!$previousTx) {
            // Cek apakah masih ada data di tabel. Jika ya, hitung ulang dari awal.
            $firstTx = InventoryTransaction::orderBy('transaction_date')->orderBy('created_at')->first();
            if (!$firstTx) return; // Tidak ada data sama sekali.

            // Jika ada, kita perlu me-reset dan menghitung ulang dari awal.
            // Logika ini bisa disesuaikan, untuk sekarang kita akan mulai dari transaksi pertama.
            $recalculatedValues = $this->calculateTransactionValues($firstTx->toArray(), null);
            $this->inventoryRepository->updateTransaction($firstTx->id, $recalculatedValues);
            $previousTx = $this->inventoryRepository->getTransactionById($firstTx->id);
        }

        // $subsequentTransactions = $this->inventoryRepository->getSubsequentTransactions($previousTx->transaction_date, $previousTx->id);
        $subsequentTransactions = $this->inventoryRepository->getSubsequentTransactions($previousTx);

        // Loop melalui setiap transaksi setelahnya dan hitung ulang nilainya.
        foreach ($subsequentTransactions as $tx) {
            $txDataForCalc = [
                'type' => $tx->description->value,
                'qty' => $tx->getOriginal('qty'), // Ambil qty asli (bukan hasil cast)
                'price' => $tx->price,
                'date' => $tx->transaction_date->format('Y-m-d')
            ];

            // Hitung ulang nilai transaksi ini berdasarkan nilai baru dari transaksi sebelumnya ($previousTx).
            $recalculatedValues = $this->calculateTransactionValues($txDataForCalc, $previousTx);

            $this->inventoryRepository->updateTransaction($tx->id, $recalculatedValues);

            // Jadikan transaksi yang baru dihitung ini sebagai "data sebelumnya" untuk iterasi berikutnya.
            $previousTx = (object) array_merge(['id' => $tx->id, 'transaction_date' => $tx->transaction_date], $recalculatedValues);
        }
    }
}
