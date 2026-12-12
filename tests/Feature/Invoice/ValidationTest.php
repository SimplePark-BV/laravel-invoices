<?php

namespace Tests\Feature\Invoice;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SimpleParkBv\Invoices\Exceptions\ExpectedTotalMismatchException;
use SimpleParkBv\Invoices\Exceptions\InvalidInvoiceException;
use SimpleParkBv\Invoices\Exceptions\InvoicesException;
use SimpleParkBv\Invoices\Models\Invoice;
use Tests\TestCase;
use Tests\Traits\CreatesTestInvoices;

final class ValidationTest extends TestCase
{
    use CreatesTestInvoices;

    #[Test]
    #[DataProvider('outputs')]
    public function every_output_validates_the_invoice_first(string $output): void
    {
        // arrange
        $invoice = Invoice::make(['items' => [['title' => 'Parking', 'unit_price' => 10]]]);

        // assert
        $this->expectException(InvalidInvoiceException::class);
        $this->expectExceptionMessage('An invoice must have a buyer');

        // act
        $invoice->{$output}();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function outputs(): array
    {
        return [
            'html' => ['toHtml'],
            'pdf' => ['toPdf'],
            'download' => ['download'],
            'stream' => ['stream'],
        ];
    }

    #[Test]
    #[DataProvider('outputs')]
    public function every_output_checks_the_expected_total(string $output): void
    {
        // arrange
        $invoice = $this->createInvoice(['expected_total' => 10.01]);

        // assert
        $this->expectException(ExpectedTotalMismatchException::class);

        // act
        $invoice->{$output}();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('invalidPayments')]
    public function payments_are_validated(array $data, string $message): void
    {
        // arrange
        $invoice = $this->createInvoice($data);

        // assert
        $this->expectException(InvalidInvoiceException::class);
        $this->expectExceptionMessage($message);

        // act
        $invoice->validate();
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayments(): array
    {
        return [
            'a payment without a label' => [['payments' => [['amount' => 1]]], 'Payment at index 0 must have a label'],
            'more than the total' => [['payments' => [['label' => 'Balance', 'amount' => 6], ['label' => 'Voucher', 'amount' => 4.01]]], "The payments of an invoice add up to €\u{00A0}10,01, more than its total of €\u{00A0}10,00"],
            'more than the total of a credit invoice' => [['items' => [['title' => 'Refund', 'unit_price' => -10]], 'payments' => [['label' => 'Balance', 'amount' => -10.01]]], "The payments of an invoice add up to €\u{00A0}-10,01, more than its total of €\u{00A0}-10,00"],
            'another sign than the total' => [['payments' => [['label' => 'Balance', 'amount' => -1]]], "Payment at index 0 of €\u{00A0}-1,00 does not have the sign of the total of €\u{00A0}10,00"],
            'a payment on a credit invoice of the other sign' => [['items' => [['title' => 'Refund', 'unit_price' => -10]], 'payments' => [['label' => 'Balance', 'amount' => 1]]], "Payment at index 0 of €\u{00A0}1,00 does not have the sign of the total of €\u{00A0}-10,00"],
            'mixed signs within the total' => [['payments' => [['label' => 'Balance', 'amount' => 15], ['label' => 'Refund', 'amount' => -6]]], "Payment at index 1 of €\u{00A0}-6,00 does not have the sign of the total of €\u{00A0}10,00"],
            'mixed signs within the total of a credit invoice' => [['items' => [['title' => 'Refund', 'unit_price' => -10]], 'payments' => [['label' => 'Balance', 'amount' => -15], ['label' => 'Fee', 'amount' => 6]]], "Payment at index 1 of €\u{00A0}6,00 does not have the sign of the total of €\u{00A0}-10,00"],
            'a payment on an invoice without a total' => [['items' => [['title' => 'Free', 'unit_price' => 0]], 'payments' => [['label' => 'Balance', 'amount' => 5], ['label' => 'Refund', 'amount' => -5]]], "Payment at index 0 of €\u{00A0}5,00 does not have the sign of the total of €\u{00A0}0,00"],
        ];
    }

    #[Test]
    public function payments_that_cover_the_total_are_valid(): void
    {
        // arrange
        $invoice = $this->createInvoice(['payments' => [['label' => 'Balance', 'amount' => 6], ['label' => 'Voucher', 'amount' => 4]]]);

        // act
        $invoice->validate();

        // assert
        $this->assertSame(0, $invoice->getAmountDueCents());
    }

    #[Test]
    public function changes_after_an_output_are_validated(): void
    {
        // arrange
        $invoice = $this->createInvoice();
        $invoice->toPdf();

        // act
        $invoice->addItem(['unit_price' => 5]);

        // assert
        $this->expectException(InvalidInvoiceException::class);
        $this->expectExceptionMessage('Item at index 1 must have a title');

        $invoice->toPdf();
    }

    #[Test]
    public function every_package_exception_can_be_caught_at_once(): void
    {
        // arrange
        $invoice = Invoice::make();

        // act
        try {
            $invoice->toPdf();
            $this->fail('The invalid invoice was rendered');
        } catch (InvoicesException $e) {
            // assert
            $this->assertInstanceOf(\LogicException::class, $e);
        }
    }
}
