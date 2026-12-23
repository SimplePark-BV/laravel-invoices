{{-- what the payment was for, when the receipt has lines, then the amount paid; no tax, a payment receipt is no invoice --}}
@if($paymentReceipt->getLines()->isNotEmpty())
    <table class="payment-receipt__lines">
        <thead>
            <tr>
                <th class="payment-receipt__lines-header">{{ __('invoices::payment-receipt.table.description') }}</th>
                <th class="payment-receipt__lines-header payment-receipt__lines-header--right">{{ __('invoices::payment-receipt.table.amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($paymentReceipt->getLines() as $line)
                <tr @class(['payment-receipt__lines-row--described' => $line->getDescription() !== null])>
                    <td class="payment-receipt__lines-cell document__text">
                        <span class="payment-receipt__lines-label">{{ $line->getLabel() }}</span>
                    </td>
                    <td class="payment-receipt__lines-cell payment-receipt__lines-cell--right document__amount">{{ $format->money($line->getAmountCents() ?? 0) }}</td>
                </tr>
                {{-- a table row per row of the description, because dompdf cannot split a table row over two pages --}}
                @if($line->getDescription() !== null)
                    @foreach(preg_split('/\r\n|\r|\n/', $line->getDescription()) as $row)
                        <tr>
                            <td class="payment-receipt__lines-cell payment-receipt__lines-cell--description document__text">
                                <span class="payment-receipt__lines-description">{{ trim($row) === '' ? "\u{00A0}" : $row }}</span>
                            </td>
                            <td></td>
                        </tr>
                    @endforeach
                @endif
            @endforeach
        </tbody>
    </table>
@endif

<table class="payment-receipt__totals">
    <tr>
        <td class="payment-receipt__totals-label">{{ __('invoices::payment-receipt.total') }}</td>
        <td class="payment-receipt__totals-value document__amount">{{ $format->money($totals->getTotalCents()) }}</td>
    </tr>
</table>
