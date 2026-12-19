{{-- payment receipt header with the logo --}}
@if($logo !== null)
    <div class="payment-receipt__header">
        @include('invoices::partials.logo')
    </div>
@endif
