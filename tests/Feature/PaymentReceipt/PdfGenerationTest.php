<?php

namespace Tests\Feature\PaymentReceipt;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use SimpleParkBv\Invoices\Exceptions\RenderException;
use Tests\TestCase;
use Tests\Traits\CreatesTestPaymentReceipts;

final class PdfGenerationTest extends TestCase
{
    use CreatesTestPaymentReceipts;

    #[Test]
    public function the_html_shows_every_section_of_a_receipt(): void
    {
        // arrange
        $receipt = $this->createFullPaymentReceipt();

        // act
        $html = $receipt->toHtml();

        // assert: header, title and date
        $this->assertStringContainsString('<img class="document__logo" src="data:image/png;base64,', $html);
        $this->assertStringContainsString('Betaalbewijs', $html);
        $this->assertStringContainsString('14-12-2026', $html);

        // assert: buyer, the payment and the ids
        $this->assertStringContainsString('Keizersgracht 123<br>1015 CJ Amsterdam', $html);
        $this->assertStringContainsString('<div class="payment-receipt__detail-label">Betaald op</div>', $html);
        $this->assertStringContainsString('<div class="payment-receipt__detail-value">13-12-2026 14:30</div>', $html);
        $this->assertStringContainsString('<div class="payment-receipt__detail-value">iDEAL</div>', $html);
        $this->assertStringContainsString('<div class="payment-receipt__detail-label">Kenmerk</div>', $html);
        $this->assertStringContainsString('Balance top-up #2026.0042', $html);
        $this->assertStringContainsString('PR-2026-000042', $html);
        $this->assertStringContainsString('USR-000042', $html);
        $this->assertStringContainsString('P-1042 Renovatie Zuidas', $html);

        // assert: the lines with their description, and the amount paid
        $this->assertStringContainsString('<span class="payment-receipt__lines-label">Top-up fee</span>', $html);
        $this->assertStringContainsString('On your invoice for December 2026', $html);
        $this->assertStringContainsString("€\u{00A0}10,00", $html);
        $this->assertStringContainsString("€\u{00A0}0,29", $html);
        $this->assertStringContainsString("€\u{00A0}10,29", $html);

        // assert: note with its line break, and the footer
        $this->assertStringContainsString('Thank you for your payment.<br />', $html);
        $this->assertStringContainsString('LET OP! Dit is geen factuur', $html);
        $this->assertStringContainsString('KvK-nummer', $html);
        $this->assertStringContainsString('www.seller.test', $html);

        // assert: every translation was found
        $this->assertStringNotContainsString('invoices::', $html);
    }

    #[Test]
    public function the_receipt_shows_no_tax(): void
    {
        // arrange
        $dutch = $this->createFullPaymentReceipt();
        $english = $this->createFullPaymentReceipt(['language' => 'en']);

        // act
        $dutchHtml = $dutch->toHtml();
        $englishHtml = $english->toHtml();

        // assert
        $this->assertStringNotContainsString('% btw', $dutchHtml);
        $this->assertStringNotContainsString('% VAT', $englishHtml);
    }

    #[Test]
    #[DataProvider('languages')]
    public function every_language_renders_without_missing_translations(string $language, string $title, string $amount): void
    {
        // arrange
        $receipt = $this->createFullPaymentReceipt(['language' => $language]);

        // act
        $html = $receipt->toHtml();

        // assert
        $this->assertStringContainsString($title, $html);
        $this->assertStringContainsString($amount, $html);
        $this->assertStringNotContainsString('invoices::', $html);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function languages(): array
    {
        return [
            'dutch' => ['nl', 'Betaalbewijs', "€\u{00A0}10,29"],
            'english' => ['en', 'Payment receipt', "€\u{00A0}10.29"],
        ];
    }

    #[Test]
    public function caller_data_is_escaped(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt([
            'title' => '<script>alert(1)</script>',
            'reference' => '<b>Top-up</b>',
            'note' => '<img src="file:///etc/passwd">',
            'lines' => [['label' => '<b>Fee</b>', 'description' => '<i>invoiced</i>', 'amount' => 10.29]],
        ]);

        // act
        $html = $receipt->toHtml();

        // assert
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src="file:', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('<i>', $html);
    }

    #[Test]
    #[RequiresPhpExtension('gd')]
    public function to_pdf_renders_a_pdf(): void
    {
        // act
        $pdf = $this->createFullPaymentReceipt()->toPdf();

        // assert
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    #[Test]
    #[RequiresPhpExtension('gd')]
    public function download_and_stream_use_the_document_id_as_filename(): void
    {
        // arrange
        $receipt = $this->createFullPaymentReceipt();

        // act
        $download = $receipt->download();
        $stream = $receipt->stream();

        // assert
        $this->assertSame('attachment; filename=betaalbewijs-PR-2026-000042.pdf', $download->headers->get('Content-Disposition'));
        $this->assertSame('inline; filename=betaalbewijs-PR-2026-000042.pdf', $stream->headers->get('Content-Disposition'));
    }

    #[Test]
    public function a_render_failure_throws_a_render_exception_for_the_receipt(): void
    {
        // arrange
        $receipt = $this->createFullPaymentReceipt(['template' => 'invoices::missing']);

        // assert
        $this->expectException(RenderException::class);
        $this->expectExceptionMessage('Failed to render payment receipt PR-2026-000042');

        // act
        $receipt->toPdf();
    }
}
