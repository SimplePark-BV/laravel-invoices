<?php

namespace Tests\Unit\Models;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SimpleParkBv\Invoices\Exceptions\ExpectedTotalMismatchException;
use SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException;
use SimpleParkBv\Invoices\Models\PaymentReceipt;
use SimpleParkBv\Invoices\Models\PaymentReceiptLine;
use Tests\TestCase;
use Tests\Traits\CreatesTestPaymentReceipts;

final class PaymentReceiptTest extends TestCase
{
    use CreatesTestPaymentReceipts;

    #[Test]
    public function a_new_receipt_has_the_defaults_from_the_config(): void
    {
        // act
        $receipt = PaymentReceipt::make();

        // assert
        $this->assertSame('nl', $receipt->getLanguage());
        $this->assertSame('d-m-Y H:i', $receipt->getDateTimeFormat());
        $this->assertSame('invoices::payment-receipt.index', $receipt->getTemplate());
        $this->assertSame('Test Seller B.V.', $receipt->getSeller()->getName());
        $this->assertTrue($receipt->getLines()->isEmpty());
    }

    #[Test]
    public function make_and_fluent_setters_build_the_same_receipt(): void
    {
        // act
        $fromArray = PaymentReceipt::make([
            'buyer' => ['name' => 'Jan'],
            'date' => '2026-12-14',
            'paid_at' => '2026-12-13 14:30',
            'amount' => 10.29,
            'paid_with' => 'iDEAL',
            'reference' => 'Balance top-up #1',
            'document_id' => 'PR-1',
            'user_id' => 'U-1',
            'details' => ['Project' => 'Jumbo'],
            'title' => 'Proof of payment',
            'note' => 'Thanks',
            'lines' => [['label' => 'Balance', 'amount' => 10], ['label' => 'Fee', 'description' => 'On your invoice', 'amount' => 0.29]],
        ]);

        $fluent = PaymentReceipt::make()
            ->buyer(['name' => 'Jan'])
            ->date('2026-12-14')
            ->paidAt('2026-12-13 14:30')
            ->amount(10.29)
            ->paidWith('iDEAL')
            ->reference('Balance top-up #1')
            ->documentId('PR-1')
            ->userId('U-1')
            ->addDetail('Project', 'Jumbo')
            ->title('Proof of payment')
            ->note('Thanks')
            ->addLine(PaymentReceiptLine::make()->label('Balance')->amount(10))
            ->addLine(PaymentReceiptLine::make()->label('Fee')->description('On your invoice')->amount(0.29));

        // assert
        $this->assertEquals($fluent, $fromArray);
    }

    #[Test]
    public function make_rejects_unknown_keys(): void
    {
        // assert
        $this->expectException(InvalidPaymentReceiptException::class);
        $this->expectExceptionMessage("Unknown key 'method' for PaymentReceipt");

        // act
        PaymentReceipt::make(['method' => 'iDEAL']);
    }

    #[Test]
    public function lines_accept_objects_and_arrays(): void
    {
        // act
        $receipt = PaymentReceipt::make()->lines([$this->createPaymentReceiptLine(), ['label' => 'Balance', 'amount' => 10]]);

        // assert
        $this->assertSame(['Top-up fee', 'Balance'], $receipt->getLines()->map->getLabel()->all());
    }

    #[Test]
    public function the_title_falls_back_to_the_translation_in_the_document_language(): void
    {
        // act & assert
        $this->assertSame('Betaalbewijs', PaymentReceipt::make()->getTitle());
        $this->assertSame('Payment receipt', PaymentReceipt::make()->language('en')->getTitle());
        $this->assertSame('Proof of payment', PaymentReceipt::make()->title('Proof of payment')->getTitle());
        $this->assertSame('Betaalbewijs', PaymentReceipt::make()->title('  ')->getTitle());
    }

    #[Test]
    public function the_total_is_the_amount_paid_without_tax(): void
    {
        // arrange
        $receipt = $this->createFullPaymentReceipt();

        // act
        $totals = $receipt->getTotals();

        // assert
        $this->assertSame(1029, $totals->getTotalCents());
        $this->assertSame(10.29, $receipt->getTotal());
        $this->assertSame([], $totals->getTaxGroups());
        $this->assertSame(0.0, $receipt->getTaxAmount());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('filenames')]
    public function the_filename_uses_the_document_id_or_else_the_moment_of_the_payment(array $data, string $expected): void
    {
        // act & assert
        $this->assertSame($expected, $this->createPaymentReceipt($data)->getFilename());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function filenames(): array
    {
        return [
            'document id' => [['document_id' => 'PR-123'], 'betaalbewijs-PR-123.pdf'],
            'moment of the payment' => [['paid_at' => '2026-12-13 14:30:15'], 'betaalbewijs-2026-12-13-14-30-15.pdf'],
            'in the display timezone' => [['paid_at' => CarbonImmutable::parse('2026-12-13 13:30', 'UTC')], 'betaalbewijs-2026-12-13-14-30-00.pdf'],
            'english' => [['language' => 'en', 'document_id' => 'PR-123'], 'payment-receipt-PR-123.pdf'],
            'unsafe characters' => [['document_id' => 'PR/1'], 'betaalbewijs-PR-1.pdf'],
        ];
    }

    #[Test]
    public function the_moment_of_the_payment_is_shown_in_the_display_timezone(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['paid_at' => '2026-07-01T08:00:00Z']);

        // act & assert
        $this->assertSame('01-07-2026 10:00', $receipt->getFormattedPaidAt());
        $this->assertSame('10:00', $receipt->dateTimeFormat('H:i')->getFormattedPaidAt());
    }

    #[Test]
    public function a_buyer_without_a_name_is_valid_on_a_receipt(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['buyer' => ['name' => null, 'email' => 'anonymous@example.test']]);

        // act
        $receipt->validate();

        // assert
        $this->assertNull($receipt->getBuyer()?->getName());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('invalidReceipts')]
    public function validate_rejects_invalid_receipts(array $data, string $message): void
    {
        // arrange
        $receipt = PaymentReceipt::make($data);

        // assert
        $this->expectException(InvalidPaymentReceiptException::class);
        $this->expectExceptionMessage($message);

        // act
        $receipt->validate();
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidReceipts(): array
    {
        $valid = ['buyer' => ['name' => 'Jan'], 'paid_at' => '2026-12-13 14:30', 'amount' => 10.29];

        return [
            'no buyer' => [[...$valid, 'buyer' => null], 'A payment receipt must have a buyer'],
            'seller without a name' => [[...$valid, 'seller' => ['email' => 'info@seller.test']], 'The seller must have a name'],
            'no moment of payment' => [[...$valid, 'paid_at' => null], 'A payment receipt must say when the payment was made'],
            'no amount' => [[...$valid, 'amount' => null], 'A payment receipt must have an amount'],
            'zero amount' => [[...$valid, 'amount' => 0], 'The amount of a payment receipt must be above zero, 0.00 given'],
            'negative amount' => [[...$valid, 'amount' => -10.29], 'The amount of a payment receipt must be above zero, -10.29 given'],
            'invalid line' => [[...$valid, 'lines' => [['amount' => 10.29]]], 'Line at index 0 must have a label'],
            'lines that do not add up' => [
                [...$valid, 'document_id' => 'PR-1', 'lines' => [['label' => 'Balance', 'amount' => 10], ['label' => 'Fee', 'amount' => 0.30]]],
                'The lines of payment receipt PR-1 add up to 10.30, but the amount is 10.29',
            ],
        ];
    }

    #[Test]
    public function lines_with_a_discount_may_add_up_to_the_amount(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['lines' => [
            ['label' => 'Balance', 'amount' => 10.29],
            ['label' => 'Fee', 'amount' => 0.29],
            ['label' => 'Fee waived', 'amount' => -0.29],
        ]]);

        // act
        $receipt->validate();

        // assert
        $this->assertSame(10.29, $receipt->getTotal());
    }

    #[Test]
    public function an_expected_total_is_checked_against_the_amount(): void
    {
        // arrange
        $receipt = $this->createFullPaymentReceipt(['expected_total' => 10.28]);

        // assert
        $this->expectException(ExpectedTotalMismatchException::class);
        $this->expectExceptionMessage('The total of payment receipt PR-2026-000042 is 10.29, but 10.28 was expected');

        // act
        $receipt->validate();
    }

    #[Test]
    public function a_detail_without_a_value_is_left_out(): void
    {
        // act
        $receipt = PaymentReceipt::make()
            ->addDetail('Project', '  ')
            ->addDetail('Cost center', null);

        // assert
        $this->assertSame([], $receipt->getDetails());
    }

    #[Test]
    public function details_replace_the_current_ones(): void
    {
        // arrange
        $receipt = PaymentReceipt::make()->addDetail('Project', 'Jumbo');

        // act
        $receipt->details(['Cost center' => 'KP-12']);

        // assert
        $this->assertSame(['Cost center' => 'KP-12'], $receipt->getDetails());
    }

    #[Test]
    public function to_array_returns_every_field(): void
    {
        // arrange
        $receipt = $this->createFullPaymentReceipt();

        // act
        $array = $receipt->toArray();

        // assert
        $this->assertSame('2026-12-13T14:30:00+01:00', $array['paid_at']);
        $this->assertSame(10.29, $array['amount']);
        $this->assertSame('iDEAL', $array['paid_with']);
        $this->assertSame('Balance top-up #2026.0042', $array['reference']);
        $this->assertSame('PR-2026-000042', $array['document_id']);
        $this->assertSame('USR-000042', $array['user_id']);
        $this->assertSame(['Project' => 'P-1042 Renovatie Zuidas'], $array['details']);
        $this->assertNull($array['title']);
        $this->assertSame("Thank you for your payment.\nSee you next time!", $array['note']);
        $this->assertSame('d-m-Y H:i', $array['date_time_format']);
        $this->assertSame(['label' => 'Top-up fee', 'description' => 'On your invoice for December 2026', 'amount' => 0.29], data_get($array, 'lines.1'));
    }

    #[Test]
    public function the_receipt_has_no_invoice_or_tax_methods(): void
    {
        // arrange
        $class = new \ReflectionClass(PaymentReceipt::class);

        // act & assert
        $this->assertFalse($class->hasMethod('serial'));
        $this->assertFalse($class->hasMethod('getDueDate'));
        $this->assertFalse($class->hasMethod('isIssued'));
        $this->assertFalse((new \ReflectionClass(PaymentReceiptLine::class))->hasMethod('taxPercentage'));
    }

    #[Test]
    public function the_date_time_format_can_be_changed(): void
    {
        // arrange
        Config::set('invoices.datetime_format', 'Y-m-d H:i');

        // act & assert
        $this->assertSame('Y-m-d H:i', PaymentReceipt::make()->getDateTimeFormat());
        $this->assertSame('H:i', PaymentReceipt::make()->dateTimeFormat('H:i')->getDateTimeFormat());
    }
}
