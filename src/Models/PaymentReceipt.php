<?php

declare(strict_types=1);

namespace SimpleParkBv\Invoices\Models;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;
use SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException;
use SimpleParkBv\Invoices\Support\Dates;
use SimpleParkBv\Invoices\Support\Money;
use SimpleParkBv\Invoices\Support\Settings;
use SimpleParkBv\Invoices\Support\Text;

/**
 * A payment receipt: proof that the buyer paid an amount, such as a prepayment onto a balance. It is no invoice, so it
 * has no invoice number and shows no tax: what the payment pays for is invoiced elsewhere.
 *
 * The total is the amount paid. Lines break it down, such as what went onto a balance and a fee, and must add up to it.
 */
final class PaymentReceipt extends Document
{
    private ?CarbonImmutable $paidAt = null;

    private ?int $amountCents = null;

    private ?string $paidWith = null;

    private ?string $reference = null;

    /**
     * @var list<\SimpleParkBv\Invoices\Models\PaymentReceiptLine>
     */
    private array $lines = [];

    private ?string $documentId = null;

    private ?string $userId = null;

    /**
     * @var array<string, string>
     */
    private array $details = [];

    private ?string $title = null;

    private ?string $note = null;

    private string $dateTimeFormat;

    /**
     * @throws \SimpleParkBv\Invoices\Exceptions\UnsupportedLanguageException when the default language has no translations
     */
    public function __construct()
    {
        parent::__construct();

        $this->dateTimeFormat = Settings::string('invoices.datetime_format', 'd-m-Y H:i');
    }

    /**
     * Set the moment the payment was made. Strings without a timezone are read in the invoices.timezone config, or else
     * in the app timezone.
     *
     * @return $this
     *
     * @throws \SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException when the string is not a valid date
     */
    public function paidAt(DateTimeInterface|string|null $paidAt): static
    {
        $this->paidAt = Dates::parse($paidAt, 'paid at', InvalidPaymentReceiptException::class);

        return $this;
    }

    /**
     * Set the amount paid, with at most 2 decimals. It is the total of the receipt.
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

    /**
     * Set how the buyer paid, shown as given, e.g. "iDEAL" or "Credit card".
     *
     * @return $this
     */
    public function paidWith(?string $paidWith): static
    {
        $this->paidWith = Text::clean($paidWith);

        return $this;
    }

    /**
     * Set the reference of the payment, such as its description on the buyer's bank statement.
     *
     * @return $this
     */
    public function reference(?string $reference): static
    {
        $this->reference = Text::clean($reference);

        return $this;
    }

    /**
     * Set the lines, replacing the current ones.
     *
     * @param  iterable<\SimpleParkBv\Invoices\Models\PaymentReceiptLine|array<string, mixed>>  $lines
     * @return $this
     */
    public function lines(iterable $lines): static
    {
        // convert every line before replacing, so an invalid line leaves the current ones as they are
        $converted = [];

        foreach ($lines as $line) {
            $converted[] = self::toLine($line);
        }

        $this->lines = $converted;

        return $this;
    }

    /**
     * Add a line, from a PaymentReceiptLine or an array of line fields.
     *
     * @param  \SimpleParkBv\Invoices\Models\PaymentReceiptLine|array<string, mixed>  $line
     * @return $this
     */
    public function addLine(PaymentReceiptLine|array $line): static
    {
        $this->lines[] = self::toLine($line);

        return $this;
    }

    /**
     * @return \Illuminate\Support\Collection<int, \SimpleParkBv\Invoices\Models\PaymentReceiptLine>
     */
    public function getLines(): Collection
    {
        return collect($this->lines);
    }

    /**
     * Set the id of the receipt, shown on it and used in the file name.
     *
     * @return $this
     */
    public function documentId(?string $documentId): static
    {
        $this->documentId = Text::clean($documentId);

        return $this;
    }

    /**
     * Set the id of the user the receipt is for.
     *
     * @return $this
     */
    public function userId(?string $userId): static
    {
        $this->userId = Text::clean($userId);

        return $this;
    }

    /**
     * Set the details shown next to the payment and the ids, as label => value, replacing the current ones. A detail
     * without a value is left out.
     *
     * @param  iterable<string, string|null>  $details
     * @return $this
     */
    public function details(iterable $details): static
    {
        $this->details = [];

        foreach ($details as $label => $value) {
            // a label such as "2026" comes out of an array as an int
            $this->addDetail((string) $label, $value);
        }

        return $this;
    }

    /**
     * Add a detail shown next to the payment and the ids. A detail without a value is left out, and one with the label
     * of an earlier detail replaces it.
     *
     * @return $this
     */
    public function addDetail(string $label, ?string $value): static
    {
        $label = Text::clean($label);
        $value = Text::clean($value);

        if ($label !== null && $value !== null) {
            $this->details[$label] = $value;
        }

        return $this;
    }

    /**
     * Set the title, instead of the one from the translations.
     *
     * @return $this
     */
    public function title(?string $title): static
    {
        $this->title = Text::clean($title);

        return $this;
    }

    /**
     * Set a note, shown below the amount. Line breaks are kept.
     *
     * @return $this
     */
    public function note(?string $note): static
    {
        $this->note = Text::clean($note);

        return $this;
    }

    /**
     * Set the format the moment of the payment is shown in, a PHP date format such as "d-m-Y H:i".
     *
     * @return $this
     */
    public function dateTimeFormat(string $dateTimeFormat): static
    {
        $this->dateTimeFormat = $dateTimeFormat;

        return $this;
    }

    public function getPaidAt(): ?CarbonImmutable
    {
        return $this->paidAt;
    }

    /**
     * Get the moment of the payment as shown on the receipt, or null when it has none.
     */
    public function getFormattedPaidAt(): ?string
    {
        return $this->paidAt === null ? null : $this->getFormatter()->date($this->paidAt, $this->dateTimeFormat);
    }

    public function getAmount(): ?float
    {
        return $this->amountCents === null ? null : Money::toFloat($this->amountCents);
    }

    public function getAmountCents(): ?int
    {
        return $this->amountCents;
    }

    public function getPaidWith(): ?string
    {
        return $this->paidWith;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function getDocumentId(): ?string
    {
        return $this->documentId;
    }

    public function getUserId(): ?string
    {
        return $this->userId;
    }

    /**
     * @return array<string, string>
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    /**
     * Get the title set with title(), or else the title from the translations, in the document language.
     */
    public function getTitle(): string
    {
        return $this->title ?? $this->translate('payment-receipt.title');
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getDateTimeFormat(): string
    {
        return $this->dateTimeFormat;
    }

    /**
     * Get the default file name, e.g. "betaalbewijs-PR-123.pdf", or with the moment of the payment when it has no
     * document id.
     */
    public function getFilename(): string
    {
        $suffix = $this->documentId
            ?? ($this->paidAt ?? $this->date)?->setTimezone(Dates::displayTimezone())->format('Y-m-d-H-i-s');

        $base = $this->translate('payment-receipt.filename');

        return Text::filename($suffix === null ? "{$base}.pdf" : "{$base}-{$suffix}.pdf");
    }

    public function describe(): string
    {
        return 'payment receipt'.($this->documentId === null ? '' : " {$this->documentId}");
    }

    public function getViewVariableName(): string
    {
        return 'paymentReceipt';
    }

    /**
     * @return list<string>
     */
    public function getStylesheets(): array
    {
        return ['document.css', 'payment-receipt.css'];
    }

    /**
     * Get the height the footer needs on top of the room payment-receipt.css gives it, in pixels. It is an estimate:
     * dompdf cannot give the footer the height of its content.
     *
     * @internal
     */
    public function getExtraFooterHeight(): int
    {
        $seller = $this->seller;

        // per column, the rows of each text below a label
        $columns = [
            [array_sum(array_map(self::footerRows(...), [
                $seller->getName(),
                $seller->getAddress(),
                trim($seller->getPostalCode().' '.$seller->getCity()),
                $this->getFormatter()->country($seller->getCountry()),
            ]))],
            array_map(self::footerRows(...), [$seller->getRegistrationNumber(), $seller->getTaxId()]),
            array_map(self::footerRows(...), [$seller->getWebsite(), $seller->getEmail(), $seller->getPhone()]),
        ];

        // a row is 24 pixels high, and a label is a row with 16 pixels of margins
        $heights = array_map(
            static fn (array $texts): int => array_sum(array_map(
                static fn (int $rows): int => $rows === 0 ? 0 : 24 * ($rows + 1) + 16,
                $texts,
            )),
            $columns,
        );

        // the stylesheet has room for a label with four rows, and the maximum keeps room for the content on every page
        return min(300, max(0, max($heights) - (24 * 5 + 16)));
    }

    /**
     * Convert the receipt to an array that make() accepts. Dates are written to the second, so fractions of a second are
     * dropped.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->documentToArray(),
            'paid_at' => $this->paidAt?->toIso8601String(),
            'amount' => $this->getAmount(),
            'paid_with' => $this->paidWith,
            'reference' => $this->reference,
            'lines' => array_map(static fn (PaymentReceiptLine $line): array => $line->toArray(), $this->lines),
            'document_id' => $this->documentId,
            'user_id' => $this->userId,
            'details' => $this->details,
            'title' => $this->title,
            'note' => $this->note,
            'date_time_format' => $this->dateTimeFormat,
        ];
    }

    /**
     * The total is the amount paid, without tax: what the payment pays for is invoiced elsewhere.
     */
    protected function calculateTotals(): Totals
    {
        return new Totals($this->amountCents ?? 0, []);
    }

    protected function defaultTemplate(): string
    {
        return 'invoices::payment-receipt.index';
    }

    protected function requiredTranslation(): string
    {
        return 'invoices::payment-receipt.title';
    }

    /**
     * @throws \SimpleParkBv\Invoices\Exceptions\InvalidPaymentReceiptException
     */
    protected function validateDocument(): void
    {
        // the buyer name is optional on a receipt, it is not a payment request
        if ($this->buyer === null) {
            throw new InvalidPaymentReceiptException('A payment receipt must have a buyer');
        }

        if ($this->seller->getName() === null) {
            throw new InvalidPaymentReceiptException('The seller must have a name, set it in the invoices.seller.name config');
        }

        if ($this->paidAt === null) {
            throw new InvalidPaymentReceiptException('A payment receipt must say when the payment was made');
        }

        if ($this->amountCents === null) {
            throw new InvalidPaymentReceiptException('A payment receipt must have an amount');
        }

        if ($this->amountCents <= 0) {
            throw new InvalidPaymentReceiptException('The amount of a payment receipt must be above zero, '.self::euros($this->amountCents).' given');
        }

        if ($this->lines === []) {
            return;
        }

        $linesCents = 0;

        foreach ($this->lines as $index => $line) {
            $line->validate($index);
            $linesCents += $line->getAmountCents() ?? 0;
        }

        if ($linesCents !== $this->amountCents) {
            throw new InvalidPaymentReceiptException(sprintf(
                'The lines of %s add up to %s, but the amount is %s',
                $this->describe(),
                self::euros($linesCents),
                self::euros($this->amountCents),
            ));
        }
    }

    /**
     * @return array<string, string>
     */
    protected static function fillable(): array
    {
        return [
            ...parent::fillable(),
            'paid_at' => 'paidAt',
            'amount' => 'amount',
            'paid_with' => 'paidWith',
            'reference' => 'reference',
            'lines' => 'lines',
            'document_id' => 'documentId',
            'user_id' => 'userId',
            'details' => 'details',
            'title' => 'title',
            'note' => 'note',
            'date_time_format' => 'dateTimeFormat',
            // the name of the config key, invoices.datetime_format
            'datetime_format' => 'dateTimeFormat',
        ];
    }

    /**
     * @return class-string<\SimpleParkBv\Invoices\Exceptions\InvalidDocumentException>
     */
    protected static function invalidDataException(): string
    {
        return InvalidPaymentReceiptException::class;
    }

    /**
     * @param  \SimpleParkBv\Invoices\Models\PaymentReceiptLine|array<string, mixed>  $line
     */
    private static function toLine(PaymentReceiptLine|array $line): PaymentReceiptLine
    {
        return is_array($line) ? PaymentReceiptLine::make($line) : $line;
    }

    /**
     * The number of rows a text takes in a column of the footer. A column fits about 30 characters; counting on 26, and
     * capitals one and a half times, leaves some room for wide characters.
     */
    private static function footerRows(?string $text): int
    {
        $text ??= '';

        return (int) ceil((mb_strlen($text) + preg_match_all('/\p{Lu}/u', $text) / 2) / 26);
    }

    private static function euros(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
