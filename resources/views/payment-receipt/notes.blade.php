{{-- the note, only shown when the receipt has one; line breaks are kept --}}
@if($paymentReceipt->getNote() !== null)
    <div class="payment-receipt__notes">
        <div class="payment-receipt__notes-label">{{ __('invoices::payment-receipt.note') }}</div>
        <div class="payment-receipt__notes-text document__text">{!! nl2br(e($paymentReceipt->getNote())) !!}</div>
    </div>
@endif
