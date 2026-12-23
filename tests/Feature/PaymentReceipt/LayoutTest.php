<?php

namespace Tests\Feature\PaymentReceipt;

use Barryvdh\DomPDF\PDF;
use Dompdf\Canvas;
use Dompdf\Frame;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SimpleParkBv\Invoices\Models\PaymentReceipt;
use Tests\TestCase;
use Tests\Traits\CreatesTestPaymentReceipts;

/**
 * Checks where dompdf puts the parts of a payment receipt on the pages.
 *
 * @phpstan-type Box array{page: int, left: float, top: float, right: float, bottom: float}
 */
final class LayoutTest extends TestCase
{
    use CreatesTestPaymentReceipts;

    /**
     * @param  array<string, string>  $seller
     */
    #[Test]
    #[DataProvider('sellers')]
    public function the_footer_stays_below_the_content(array $seller): void
    {
        // arrange: content that fills more than one page
        $note = implode("\n", array_map(static fn (int $row): string => "Row {$row}", range(1, 60)));
        $receipt = $this->createPaymentReceipt(['seller' => $seller, 'note' => $note]);

        // act
        $boxes = $this->render($receipt, ['payment-receipt__notes-text', 'payment-receipt__footer']);

        // assert
        $notes = $boxes['payment-receipt__notes-text'];
        $footers = array_column($boxes['payment-receipt__footer'], null, 'page');
        $this->assertGreaterThan(1, count($notes));

        foreach ($notes as $box) {
            $this->assertArrayHasKey($box['page'], $footers);
            $this->assertLessThanOrEqual($footers[$box['page']]['top'], $box['bottom'], "The footer covers the note on page {$box['page']}");
        }
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function sellers(): array
    {
        $seller = [
            'name' => 'Test Seller B.V.',
            'address' => 'Teststraat 1',
            'postal_code' => '1234 AB',
            'city' => 'Teststad',
            'country' => 'Nederland',
            'email' => 'info@seller.test',
            'website' => 'www.seller.test',
            'registration_number' => '12345678',
            'tax_id' => 'NL123456789B01',
        ];

        return [
            'website and email' => [$seller],
            'website, email and phone' => [[...$seller, 'phone' => '+31 20 123 45 67']],
            'long name and address' => [[
                ...$seller,
                'name' => 'Stichting Beheer Derdengelden Test Seller Parkeerbeheer Nederland',
                'address' => 'Burgemeester van der Voort van Zijplaan 1234 bis',
            ]],
            'long website' => [[...$seller, 'website' => 'www.a-seller-with-quite-a-long-name.test/customer-service']],
        ];
    }

    #[Test]
    public function a_receipt_with_every_section_fits_on_one_page(): void
    {
        // act
        $boxes = $this->render($this->createFullPaymentReceipt(['logo' => null]), ['payment-receipt__footer']);

        // assert
        $this->assertCount(1, $boxes['payment-receipt__footer']);
    }

    #[Test]
    public function long_words_in_the_title_and_the_footer_stay_on_the_page(): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt([
            'date' => '2026-12-14',
            'title' => str_repeat('abcdefghij', 15),
            'seller' => ['name' => 'Test Seller B.V.', 'website' => 'www.'.str_repeat('abcdefghij', 6).'.test'],
        ]);

        // act
        $boxes = $this->render($receipt, ['payment-receipt__title', 'payment-receipt__date-cell', 'payment-receipt__footer-value']);

        // assert
        foreach ($boxes as $class => $classBoxes) {
            $this->assertNotEmpty($classBoxes);

            foreach ($classBoxes as $box) {
                // the page is 595 points wide, with a margin of 45 pixels
                $this->assertLessThanOrEqual(595.28 - 45 * 0.75 + 0.1, $box['right'], "{$class} runs into the page margin");
            }
        }
    }

    #[Test]
    #[DataProvider('detailCounts')]
    public function the_header_of_the_lines_is_on_the_page_of_the_first_line(int $details): void
    {
        // arrange: the details push the lines towards the end of the page, and the label is higher than a row of details,
        // so with one of the counts the header still fits on the page and the first line does not
        $receipt = $this->createFullPaymentReceipt([
            'logo' => null,
            'lines' => [['label' => trim(str_repeat('Balance ', 80)), 'amount' => 10.29]],
            'details' => array_combine(
                array_map(static fn (int $detail): string => "Detail {$detail}", range(1, $details)),
                array_fill(0, $details, 'value'),
            ),
        ]);

        // act
        $boxes = $this->render($receipt, ['payment-receipt__lines-header', 'payment-receipt__lines-label']);

        // assert
        $this->assertNotEmpty($boxes['payment-receipt__lines-label']);
        $this->assertSame(
            $boxes['payment-receipt__lines-label'][0]['page'],
            $boxes['payment-receipt__lines-header'][0]['page'] ?? null,
        );
    }

    /**
     * @return array<string, array{int}>
     */
    public static function detailCounts(): array
    {
        $counts = range(6, 24, 3);

        return array_combine(
            array_map(static fn (int $count): string => "{$count} details", $counts),
            array_map(static fn (int $count): array => [$count], $counts),
        );
    }

    #[Test]
    public function a_description_longer_than_a_page_continues_on_the_next_page(): void
    {
        // arrange
        $description = implode("\n", array_map(static fn (int $row): string => "Row {$row}", range(1, 80)));
        $receipt = $this->createPaymentReceipt(['lines' => [['label' => 'Balance', 'description' => $description, 'amount' => 10.29]]]);

        // act
        $boxes = $this->render($receipt, ['payment-receipt__lines-cell--description', 'payment-receipt__footer']);

        // assert: every row is shown, above the footer
        $footers = array_column($boxes['payment-receipt__footer'], null, 'page');
        $this->assertCount(80, $boxes['payment-receipt__lines-cell--description']);

        foreach ($boxes['payment-receipt__lines-cell--description'] as $box) {
            $this->assertArrayHasKey($box['page'], $footers);
            $this->assertLessThanOrEqual($footers[$box['page']]['top'], $box['bottom'], "The footer covers the description on page {$box['page']}");
        }
    }

    /**
     * Render a receipt, and get where the elements with the given classes are on the pages, in points.
     *
     * @param  list<string>  $classes
     * @return array<string, list<Box>>
     */
    private function render(PaymentReceipt $receipt, array $classes): array
    {
        $boxes = array_fill_keys($classes, []);

        $this->app?->extend('dompdf.wrapper', function (PDF $pdf) use (&$boxes): PDF {
            $pdf->getDomPDF()->setCallbacks([[
                'event' => 'begin_frame',
                'f' => function (Frame $frame, Canvas $canvas) use (&$boxes): void {
                    $node = $frame->get_node();

                    if (! $node instanceof \DOMElement) {
                        return;
                    }

                    foreach (array_intersect(explode(' ', $node->getAttribute('class')), array_keys($boxes)) as $class) {
                        [$left, $top, $width, $height] = $frame->get_border_box();

                        $boxes[$class][] = [
                            'page' => $canvas->get_page_number(),
                            'left' => $left,
                            'top' => $top,
                            'right' => $left + $width,
                            'bottom' => $top + $height,
                        ];
                    }
                },
            ]]);

            return $pdf;
        });

        $receipt->toPdf();

        return $boxes;
    }
}
