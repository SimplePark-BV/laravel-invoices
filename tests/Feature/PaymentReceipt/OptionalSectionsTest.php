<?php

namespace Tests\Feature\PaymentReceipt;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SimpleParkBv\Invoices\Exceptions\ExpectedTotalMismatchException;
use SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException;
use SimpleParkBv\Invoices\Models\PaymentReceipt;
use Tests\TestCase;
use Tests\Traits\CreatesTestPaymentReceipts;

final class OptionalSectionsTest extends TestCase
{
    use CreatesTestPaymentReceipts;

    #[Test]
    public function a_minimal_receipt_leaves_out_every_optional_section(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['buyer' => ['email' => 'anonymous@example.test']]);

        // act
        $html = $receipt->toHtml();

        // assert: only the moment of the payment, and the amount paid
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('class="payment-receipt__date-cell"', $html);
        $this->assertStringNotContainsString('class="document__buyer-name', $html);
        $this->assertSame(1, substr_count($html, 'class="payment-receipt__detail-label"'));
        $this->assertStringNotContainsString('class="payment-receipt__lines"', $html);
        $this->assertStringNotContainsString('class="payment-receipt__notes"', $html);
        $this->assertStringContainsString('Betaald op', $html);
        $this->assertStringContainsString("€\u{00A0}10,29", $html);
        $this->assertStringContainsString('anonymous@example.test', $html);
    }

    #[Test]
    public function only_the_payment_fields_that_are_set_are_shown(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['paid_with' => 'iDEAL']);

        // act
        $html = $receipt->toHtml();

        // assert
        $this->assertStringContainsString('Betaald met', $html);
        $this->assertStringNotContainsString('Kenmerk', $html);
        $this->assertStringNotContainsString('Document-ID', $html);
    }

    #[Test]
    public function a_fourth_field_starts_a_new_row(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['paid_with' => 'iDEAL', 'reference' => 'Top-up #1', 'document_id' => 'PR-1']);

        // act
        $html = $receipt->toHtml();

        // assert
        $this->assertSame(1, substr_count($html, 'class="payment-receipt__details-row--next"'));
    }

    #[Test]
    public function a_line_without_a_description_shows_only_its_label(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['lines' => [['label' => 'Balance', 'amount' => 10.29]]]);

        // act
        $html = $receipt->toHtml();

        // assert
        $this->assertStringContainsString('<span class="payment-receipt__lines-label">Balance</span>', $html);
        $this->assertStringNotContainsString('class="payment-receipt__lines-description"', $html);
    }

    #[Test]
    #[DataProvider('outputs')]
    public function every_output_validates_the_receipt_first(string $output): void
    {
        // arrange
        $receipt = PaymentReceipt::make(['buyer' => ['name' => 'Jan'], 'amount' => 10.29]);

        // assert
        $this->expectException(InvalidPaymentReceiptException::class);
        $this->expectExceptionMessage('A payment receipt must say when the payment was made');

        // act
        $receipt->{$output}();
    }

    #[Test]
    #[DataProvider('outputs')]
    public function every_output_checks_the_expected_total(string $output): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['expected_total' => 10.28]);

        // assert
        $this->expectException(ExpectedTotalMismatchException::class);

        // act
        $receipt->{$output}();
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
}
