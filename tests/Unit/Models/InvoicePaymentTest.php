<?php

namespace Tests\Unit\Models;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SimpleParkBv\Invoices\Exceptions\InvalidInvoiceException;
use SimpleParkBv\Invoices\Models\InvoicePayment;
use Tests\TestCase;

final class InvoicePaymentTest extends TestCase
{
    #[Test]
    public function make_fills_the_payment_from_an_array(): void
    {
        // act
        $payment = InvoicePayment::make(['label' => ' Settled from your balance ', 'amount' => '24.24']);

        // assert
        $this->assertSame('Settled from your balance', $payment->getLabel());
        $this->assertSame(24.24, $payment->getAmount());
        $this->assertSame(2424, $payment->getAmountCents());
    }

    #[Test]
    public function make_rejects_unknown_keys(): void
    {
        // assert
        $this->expectException(InvalidInvoiceException::class);
        $this->expectExceptionMessage("Unknown key 'method' for InvoicePayment");

        // act
        InvoicePayment::make(['label' => 'Balance', 'amount' => 1, 'method' => 'wallet']);
    }

    #[Test]
    public function make_rejects_an_amount_with_more_than_two_decimals(): void
    {
        // assert
        $this->expectException(InvalidInvoiceException::class);

        // act
        InvoicePayment::make(['label' => 'Balance', 'amount' => 1.005]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('invalidPayments')]
    public function validate_rejects_invalid_payments(array $data, string $message): void
    {
        // arrange
        $payment = InvoicePayment::make($data);

        // assert
        $this->expectException(InvalidInvoiceException::class);
        $this->expectExceptionMessage($message);

        // act
        $payment->validate(1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayments(): array
    {
        return [
            'no label' => [['amount' => 1], 'Payment at index 1 must have a label'],
            'blank label' => [['label' => '  ', 'amount' => 1], 'Payment at index 1 must have a label'],
            'no amount' => [['label' => 'Balance'], 'Payment at index 1 must have an amount'],
        ];
    }
}
