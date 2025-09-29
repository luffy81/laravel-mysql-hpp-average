<?php
namespace App\Enums;

enum TransactionType: string
{
    case PEMBELIAN = 'Pembelian';
    case PENJUALAN = 'Penjualan';
}
