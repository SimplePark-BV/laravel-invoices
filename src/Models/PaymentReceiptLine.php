<?php

declare(strict_types=1);

namespace SimpleParkBv\Invoices\Models;

use SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException;
use SimpleParkBv\Invoices\Models\Traits\CanFillFromArray;
use SimpleParkBv\Invoices\Support\Money;
use SimpleParkBv\Invoices\Support\Text;

/**
 * A line of a payment receipt: a part of what the payment was for, such as what went onto a balance and a fee.
 *
 * A payment receipt is no invoice, so a line has no tax. When a receipt has lines, they add up to its amount.
 */
final class PaymentReceiptLine
{
    use CanFillFromArray;

    /**
     * The most characters a row of the description has. A row moves to the next page as a whole, so this is well below
     * what fits on a page.
     */
    private const DESCRIPTION_ROW_LENGTH = 500;

    private ?string $label = null;

    private ?string $description = null;

    private ?int $amountCents = null;

    /**
     * Set the label.
     *
     * @return $this
     */
    public function label(?string $label): static
    {
        $this->label = Text::clean($label);

        return $this;
    }

    /**
     * Set a description, shown below the label, e.g. where a fee is invoiced. Line breaks are kept.
     *
     * @return $this
     */
    public function description(?string $description): static
    {
        $this->description = Text::clean($description);

        return $this;
    }

    /**
     * Set the amount, with at most 2 decimals.
     *
     * @return $this
     *
     * @throws \SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException when the amount is not a number with at most 2 decimals
     */
    public function amount(float|int|string|null $amount): static
    {
        $this->amountCents = Money::toCents($amount, 'amount', InvalidPaymentReceiptException::class);

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * Get the description in rows that each fit on a page: one per line break, with a very long paragraph split between
     * its words.
     *
     * @return list<string>
     */
    public function getDescriptionRows(): array
    {
        if ($this->description === null) {
            return [];
        }

        // as many whole words as fit, or a part of a word that is longer than a row
        $pattern = sprintf('/\S.{0,%d}(?<!\s)(?!\S)|\S{1,%d}/u', self::DESCRIPTION_ROW_LENGTH - 1, self::DESCRIPTION_ROW_LENGTH);
        $rows = [];

        foreach (preg_split('/\r\n|\r|\n/', $this->description) ?: [] as $paragraph) {
            $isLong = mb_strlen($paragraph) > self::DESCRIPTION_ROW_LENGTH;

            array_push($rows, ...($isLong && preg_match_all($pattern, $paragraph, $matches) > 0 ? $matches[0] : [trim($paragraph)]));
        }

        return $rows;
    }

    public function getAmount(): ?float
    {
        return $this->amountCents === null ? null : Money::toFloat($this->amountCents);
    }

    public function getAmountCents(): ?int
    {
        return $this->amountCents;
    }

    /**
     * Validate the line.
     *
     * @param  int|null  $index  the position of the line on the receipt, used in the message
     *
     * @throws \SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException
     */
    public function validate(?int $index = null): void
    {
        $prefix = $index === null ? 'Line' : "Line at index {$index}";

        if ($this->label === null) {
            throw new InvalidPaymentReceiptException("{$prefix} must have a label");
        }

        if ($this->amountCents === null) {
            throw new InvalidPaymentReceiptException("{$prefix} must have an amount");
        }
    }

    /**
     * Convert the line to an array that make() accepts.
     *
     * @return array{label: string|null, description: string|null, amount: float|null}
     */
    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'description' => $this->description,
            'amount' => $this->getAmount(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected static function fillable(): array
    {
        return [
            'label' => 'label',
            'description' => 'description',
            'amount' => 'amount',
        ];
    }

    /**
     * @return class-string<\SimpleParkBv\Invoices\Exceptions\InvalidDocumentException>
     */
    protected static function invalidDataException(): string
    {
        return InvalidPaymentReceiptException::class;
    }
}
