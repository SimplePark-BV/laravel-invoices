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
            'website and email in capitals' => [[...$seller, 'website' => 'WWW.MAMMOET-WARMTEPOMPEN-AMSTERDAM.TEST', 'email' => 'INFO@MAMMOET-WARMTEPOMPEN-AMSTERDAM.TEST']],
            'phone with a long website and email' => [[
                ...$seller,
                'website' => 'www.a-seller-with-quite-a-long-name.test/customer-service',
                'email' => 'customer-service@a-seller-with-quite-a-long-name.test',
                'phone' => '+31 20 123 45 67',
            ]],
            'very long name and address' => [[
                ...$seller,
                'name' => trim(str_repeat('Stichting Beheer ', 12)),
                'address' => trim(str_repeat('Burgemeester Zijplaan ', 9)),
            ]],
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

    #[Test]
    #[DataProvider('detailCounts')]
    public function the_heading_of_the_note_is_on_the_page_of_the_note(int $details): void
    {
        // arrange: the details push the note towards the end of the page
        $receipt = $this->createFullPaymentReceipt([
            'logo' => null,
            'lines' => [],
            'note' => "First row\nSecond row\nThird row",
            'details' => array_combine(
                array_map(static fn (int $detail): string => "Detail {$detail}", range(1, $details)),
                array_fill(0, $details, 'value'),
            ),
        ]);

        // act
        $boxes = $this->render($receipt, ['payment-receipt__notes-label', 'payment-receipt__notes-text']);

        // assert
        $this->assertNotEmpty($boxes['payment-receipt__notes-text']);
        $this->assertSame(
            $boxes['payment-receipt__notes-text'][0]['page'],
            $boxes['payment-receipt__notes-label'][0]['page'] ?? null,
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
    #[DataProvider('longDescriptions')]
    public function a_description_longer_than_a_page_continues_on_the_next_page(string $description, int $rows): void
    {
        // arrange
        $receipt = $this->createPaymentReceipt(['lines' => [['label' => 'Balance', 'description' => $description, 'amount' => 10.29]]]);

        // act
        $boxes = $this->render($receipt, ['payment-receipt__lines-cell--description', 'payment-receipt__footer']);

        // assert: every row is shown, above the footer
        $footers = array_column($boxes['payment-receipt__footer'], null, 'page');
        $this->assertCount($rows, $boxes['payment-receipt__lines-cell--description']);
        $this->assertGreaterThan(1, count($footers));

        foreach ($boxes['payment-receipt__lines-cell--description'] as $box) {
            $this->assertArrayHasKey($box['page'], $footers);
            $this->assertLessThanOrEqual($footers[$box['page']]['top'], $box['bottom'], "The footer covers the description on page {$box['page']}");
        }
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function longDescriptions(): array
    {
        return [
            'many rows' => [implode("\n", array_map(static fn (int $row): string => "Row {$row}", range(1, 80))), 80],
            'one paragraph' => [trim(str_repeat('Balance ', 750)), 13],
            'one word' => [str_repeat('abcdefghij', 600), 12],
        ];
    }

    /**
     * Render a receipt, and get where the elements with the given classes are on the pages, in points. A box includes the
     * text that runs out of its element.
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
                    [$left, $top, $width, $height] = $frame->get_border_box();

                    // an element is drawn before its text, so the last box of a class around a text is the one it is in
                    if ($node instanceof \DOMText) {
                        for ($parent = $node->parentNode; $parent instanceof \DOMElement; $parent = $parent->parentNode) {
                            foreach (array_intersect(explode(' ', $parent->getAttribute('class')), array_keys($boxes)) as $class) {
                                $box = array_pop($boxes[$class]);

                                if ($box !== null) {
                                    $boxes[$class][] = [
                                        ...$box,
                                        'right' => max($box['right'], $left + $width),
                                        'bottom' => max($box['bottom'], $top + $height),
                                    ];
                                }
                            }
                        }
                    }

                    if (! $node instanceof \DOMElement) {
                        return;
                    }

                    foreach (array_intersect(explode(' ', $node->getAttribute('class')), array_keys($boxes)) as $class) {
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
