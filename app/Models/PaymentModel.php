<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table            = 'payments';
    protected $primaryKey       = 'id';
    protected $allowedFields    = [
        'booking_id',
        'invoice_code',
        'period_month',
        'amount',
        'proof_image',
        'payment_date',
        'due_date',
        'paid_at',
        'status',
        'note',
        'created_at',
        'updated_at'
    ];
    protected $useTimestamps    = true;
}
