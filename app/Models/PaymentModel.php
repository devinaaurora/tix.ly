<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table          = 'payments';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = true;
    protected $dateFormat     = "datetime";
    protected $allowedFields  = ['booking_id', 'payment_reference', 'payment_method', 'payment_channel', 'va_number', 'amount', 'payment_status', 'proof_file', 'paid_at', 'expired_at'];

    public const METHODS = [
        "virtual_account" => "Virtual Account",
        "qris"            => "QRIS",
        "ewallet"         => "E-Wallet",
        "bank_transfer"   => "Transfer Bank",
        "manual"          => "Konfirmasi Manual",
    ];
}
