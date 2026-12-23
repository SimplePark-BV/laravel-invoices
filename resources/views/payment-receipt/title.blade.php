{{-- payment receipt title and date --}}
<table class="payment-receipt__title-section">
    <tr>
        <td class="payment-receipt__title-cell">
            <h1 class="payment-receipt__title document__text">{{ $paymentReceipt->getTitle() }}</h1>
        </td>
        @if($paymentReceipt->getDate() !== null)
            <td class="payment-receipt__date-cell">
                <div class="payment-receipt__date-label">{{ __('invoices::payment-receipt.date') }}</div>
                <div>{{ $paymentReceipt->getFormattedDate() }}</div>
            </td>
        @endif
    </tr>
</table>
