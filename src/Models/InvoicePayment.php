<?php

declare(strict_types=1);

namespace SimpleParkBv\Invoices\Models;

use SimpleParkBv\Invoices\Exceptions\InvalidInvoiceException;
use SimpleParkBv\Invoices\Models\Traits\CanFillFromArray;
use SimpleParkBv\Invoices\Support\Money;
use SimpleParkBv\Invoices\Support\Text;

/**
 * What was paid of an invoice already, such as an amount settled from a prepaid balance. Shown below the total, which
 * it takes off the amount still due, see {@see \SimpleParkBv\Invoices\Models\Invoice::getAmountDueCents()}.
 *
 * The amount has the sign of the invoice: positive on an invoice, negative on a credit invoice.
 */
final class InvoicePayment
{
    use CanFillFromArray;

    private ?string $label = null;

    private ?int $amountCents = null;

    /**
     * Set the label, e.g. "Settled from your balance".
     *
     * @return $this
     */
    public function label(?string $label): static
    {
        $this->label = Text::clean($label);

        return $this;
    }

    /**
     * Set the amount paid, with at most 2 decimals.
     *
     * @return $this
     *
     * @throws \SimpleParkBv\Invoices\Exceptions\InvalidInvoiceException when the amount is not a number with at most 2 decimals
     */
    public function amount(float|int|string|null $amount): static
    {
        $this->amountCents = Money::toCents($amount, 'amount', InvalidInvoiceException::class);

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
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
     * Validate the payment.
     *
     * @param  int|null  $index  the position of the payment on the invoice, used in the message
     *
     * @throws \SimpleParkBv\Invoices\Exceptions\InvalidInvoiceException
     */
    public function validate(?int $index = null): void
    {
        $prefix = $index === null ? 'Payment' : "Payment at index {$index}";

        if ($this->label === null) {
            throw new InvalidInvoiceException("{$prefix} must have a label");
        }

        if ($this->amountCents === null) {
            throw new InvalidInvoiceException("{$prefix} must have an amount");
        }
    }

    /**
     * Convert the payment to an array that make() accepts.
     *
     * @return array{label: string|null, amount: float|null}
     */
    public function toArray(): array
    {
        return [
            'label' => $this->label,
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
            'amount' => 'amount',
        ];
    }

    /**
     * @return class-string<\SimpleParkBv\Invoices\Exceptions\InvalidDocumentException>
     */
    protected static function invalidDataException(): string
    {
        return InvalidInvoiceException::class;
    }
}
