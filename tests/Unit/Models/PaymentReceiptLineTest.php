<?php

namespace Tests\Unit\Models;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException;
use SimpleParkBv\Invoices\Models\PaymentReceiptLine;
use Tests\TestCase;
use Tests\Traits\CreatesTestPaymentReceipts;

final class PaymentReceiptLineTest extends TestCase
{
    use CreatesTestPaymentReceipts;

    #[Test]
    public function make_fills_the_line_from_an_array(): void
    {
        // act
        $line = $this->createPaymentReceiptLine(['label' => ' Top-up fee ', 'amount' => '-0.29']);

        // assert
        $this->assertSame('Top-up fee', $line->getLabel());
        $this->assertSame('On your invoice for December 2026', $line->getDescription());
        $this->assertSame(-0.29, $line->getAmount());
        $this->assertSame(-29, $line->getAmountCents());
    }

    /**
     * @param  list<string>  $rows
     */
    #[Test]
    #[DataProvider('descriptions')]
    public function get_description_rows_splits_the_description(?string $description, array $rows): void
    {
        // arrange
        $line = $this->createPaymentReceiptLine(['description' => $description]);

        // act & assert
        $this->assertSame($rows, $line->getDescriptionRows());
    }

    /**
     * @return array<string, array{string|null, list<string>}>
     */
    public static function descriptions(): array
    {
        $sentence = trim(str_repeat('één ', 124)).'!'; // 496 characters

        return [
            'no description' => [null, []],
            'one row' => ['On your invoice', ['On your invoice']],
            'line breaks' => ["First\r\nSecond\n\n Fourth", ['First', 'Second', '', 'Fourth']],
            'a paragraph of the maximum length' => ["{$sentence} één", ["{$sentence} één"]],
            'a paragraph above the maximum length' => ["{$sentence} drie vier", [$sentence, 'drie vier']],
            'a word above the maximum length' => ['Zie '.str_repeat('é', 550), ['Zie', str_repeat('é', 500), str_repeat('é', 50)]],
        ];
    }

    #[Test]
    public function make_rejects_unknown_keys(): void
    {
        // assert
        $this->expectException(InvalidPaymentReceiptException::class);
        $this->expectExceptionMessage("Unknown key 'tax_percentage' for PaymentReceiptLine");

        // act
        PaymentReceiptLine::make(['label' => 'Top-up fee', 'amount' => 0.29, 'tax_percentage' => 21]);
    }

    #[Test]
    public function make_rejects_an_amount_with_more_than_two_decimals(): void
    {
        // assert
        $this->expectException(InvalidPaymentReceiptException::class);

        // act
        PaymentReceiptLine::make(['label' => 'Top-up fee', 'amount' => 0.295]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('invalidLines')]
    public function validate_rejects_invalid_lines(array $data, string $message): void
    {
        // arrange
        $line = PaymentReceiptLine::make($data);

        // assert
        $this->expectException(InvalidPaymentReceiptException::class);
        $this->expectExceptionMessage($message);

        // act
        $line->validate(2);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidLines(): array
    {
        return [
            'no label' => [['amount' => 1], 'Line at index 2 must have a label'],
            'blank label' => [['label' => ' ', 'amount' => 1], 'Line at index 2 must have a label'],
            'no amount' => [['label' => 'Fee'], 'Line at index 2 must have an amount'],
        ];
    }

    #[Test]
    public function to_array_returns_the_fields(): void
    {
        // act & assert
        $this->assertSame(
            ['label' => 'Top-up fee', 'description' => 'On your invoice for December 2026', 'amount' => 0.29],
            $this->createPaymentReceiptLine()->toArray(),
        );
    }
}
