<?php

namespace Tests\Traits;

use SimpleParkBv\Invoices\Models\PaymentReceipt;
use SimpleParkBv\Invoices\Models\PaymentReceiptLine;

trait CreatesTestPaymentReceipts
{
    /**
     * Create a valid payment receipt: a buyer, the moment of the payment and its amount.
     *
     * @param  array<string, mixed>  $data
     */
    protected function createPaymentReceipt(array $data = []): PaymentReceipt
    {
        return PaymentReceipt::make([
            'buyer' => ['name' => 'Test Buyer'],
            'paid_at' => '2026-12-13 14:30',
            'amount' => 10.29,
            ...$data,
        ]);
    }

    /**
     * Create a payment receipt with every optional section filled: logo, date, how it was paid, its reference, ids, a
     * detail, buyer details, lines with a description and a note.
     *
     * @param  array<string, mixed>  $data
     */
    protected function createFullPaymentReceipt(array $data = []): PaymentReceipt
    {
        return PaymentReceipt::make([
            'buyer' => [
                'name' => 'Jan de Vries',
                'address' => 'Keizersgracht 123',
                'postal_code' => '1015 CJ',
                'city' => 'Amsterdam',
                'email' => 'jan@example.test',
                'phone' => '+31 6 12345678',
            ],
            'date' => '2026-12-14',
            'paid_at' => '2026-12-13 14:30',
            'amount' => 10.29,
            'paid_with' => 'iDEAL',
            'reference' => 'Balance top-up #2026.0042',
            'document_id' => 'PR-2026-000042',
            'user_id' => 'USR-000042',
            'details' => ['Project' => 'P-1042 Renovatie Zuidas'],
            'logo' => __DIR__.'/../Fixtures/logo.png',
            'lines' => [
                ['label' => 'Balance', 'amount' => 10.00],
                ['label' => 'Top-up fee', 'description' => 'On your invoice for December 2026', 'amount' => 0.29],
            ],
            'note' => "Thank you for your payment.\nSee you next time!",
            ...$data,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function createPaymentReceiptLine(array $data = []): PaymentReceiptLine
    {
        return PaymentReceiptLine::make([
            'label' => 'Top-up fee',
            'description' => 'On your invoice for December 2026',
            'amount' => 0.29,
            ...$data,
        ]);
    }
}
