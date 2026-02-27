<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Payment;

class Loan extends Model
{
	use HasFactory;

	protected $fillable = [
		'client_id',
		'contract_number',
		'loan_number',
		'principal_amount',
		'interest_rate',
		'num_installments',
		'installment_type',
		'disbursement_date',
		'first_payment_due_on',
		'weekly_payment',
		'total_penalty',
		'total',
		'grand_total',
		'balance_amount',
		'status',
		'notes',
	];

	protected $casts = [
		'principal_amount' => 'decimal:2',
		'interest_rate' => 'decimal:2',
		'weekly_payment' => 'decimal:2',
		'total_penalty' => 'decimal:2',
		'total' => 'decimal:2',
		'grand_total' => 'decimal:2',
		'balance_amount' => 'decimal:2',
		'disbursement_date' => 'date',
		'first_payment_due_on' => 'date',
	];

	public function client()
	{
		return $this->belongsTo(Client::class);
	}

	public function payments()
	{
		return $this->hasMany(Payment::class);
	}
}
