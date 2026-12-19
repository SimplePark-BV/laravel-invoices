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
                <tr>
                    <td class="payment-receipt__lines-cell document__text">
                        <span class="payment-receipt__lines-label">{{ $line->getLabel() }}</span>
                        @if($line->getDescription() !== null)
                            <br><span class="payment-receipt__lines-description">{!! nl2br(e($line->getDescription())) !!}</span>
                        @endif
                    </td>
                    <td class="payment-receipt__lines-cell payment-receipt__lines-cell--right document__amount">{{ $format->money($line->getAmountCents() ?? 0) }}</td>
                </tr>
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
