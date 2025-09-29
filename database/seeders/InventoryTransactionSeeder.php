<?php

namespace Database\Seeders;

use App\Interfaces\InventoryServiceInterface;
use Illuminate\Database\Seeder;

class InventoryTransactionSeeder extends Seeder
{
    protected $inventoryService;

    // Gunakan dependency injection
    public function __construct(InventoryServiceInterface $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Sample Data [cite: 25]
        $transactions = [
//            ['type' => 'Pembelian', 'date' => '2021-01-01', 'qty' => 40, 'price' => 100],
//            ['type' => 'Penjualan', 'date' => '2021-01-01', 'qty' => 20, 'price' => null],
//            ['type' => 'Penjualan', 'date' => '2021-01-02', 'qty' => 10, 'price' => null],
//            ['type' => 'Pembelian', 'date' => '2021-01-03', 'qty' => 20, 'price' => 120],
            [
                'type'  => 'Pembelian',
                'date'  => '2021-01-01',
                'qty'   => 40,
                'price' => 100
            ],
            [
                'type'  => 'Penjualan',
                'date'  => '2021-01-01',
                'qty'   => 20,
                'price' => null
            ],
            [
                'type'  => 'Pembelian',
                'date'  => '2021-01-03',
                'qty'   => 20,
                'price' => 120
            ],
            [
                'type'  => 'Penjualan',
                'date'  => '2021-01-04',
                'qty'   => 10,
                'price' => null
            ],
        ];

        foreach ($transactions as $tx) {
            $this->inventoryService->addTransaction($tx);
        }
    }
}
