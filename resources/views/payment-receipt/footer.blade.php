{{-- payment receipt footer with the disclaimer and the seller details, at the bottom of every page --}}
@php($seller = $paymentReceipt->getSeller())

{{-- more room than payment-receipt.css has for the footer; both values grow by the same height, so the footer stays at the
     same height above the page edge --}}
@if($paymentReceipt->getExtraFooterHeight() > 0)
    <style>
        @@page { margin-bottom: {{ 235 + $paymentReceipt->getExtraFooterHeight() }}px; }
        .payment-receipt__footer { bottom: -{{ 190 + $paymentReceipt->getExtraFooterHeight() }}px; }
    </style>
@endif

<div class="payment-receipt__footer">
    <div class="payment-receipt__footer-disclaimer">{{ __('invoices::payment-receipt.footer.disclaimer') }}</div>
    <table class="payment-receipt__footer-info">
        <tr>
            <td class="payment-receipt__footer-column document__text">
                <div class="payment-receipt__footer-label">{{ __('invoices::payment-receipt.footer.address') }}</div>
                <div class="payment-receipt__footer-value">
                    {{ $seller->getName() }}
                    @if($seller->hasAddress())
                        <br>@include('invoices::partials.address', ['party' => $seller])
                    @endif
                </div>
            </td>
            <td class="payment-receipt__footer-column document__text">
                @if($seller->getRegistrationNumber() !== null)
                    <div class="payment-receipt__footer-label">{{ __('invoices::payment-receipt.footer.registration_number') }}</div>
                    <div class="payment-receipt__footer-value">{{ $seller->getRegistrationNumber() }}</div>
                @endif
                @if($seller->getTaxId() !== null)
                    <div class="payment-receipt__footer-label">{{ __('invoices::payment-receipt.footer.tax_id') }}</div>
                    <div class="payment-receipt__footer-value">{{ $seller->getTaxId() }}</div>
                @endif
            </td>
            <td class="payment-receipt__footer-column document__text">
                @if($seller->getWebsite() !== null)
                    <div class="payment-receipt__footer-label">{{ __('invoices::payment-receipt.footer.website') }}</div>
                    <div class="payment-receipt__footer-value">{{ $seller->getWebsite() }}</div>
                @endif
                @if($seller->getEmail() !== null)
                    <div class="payment-receipt__footer-label">{{ __('invoices::payment-receipt.footer.email') }}</div>
                    <div class="payment-receipt__footer-value">{{ $seller->getEmail() }}</div>
                @endif
                @if($seller->getPhone() !== null)
                    <div class="payment-receipt__footer-label">{{ __('invoices::payment-receipt.footer.phone') }}</div>
                    <div class="payment-receipt__footer-value">{{ $seller->getPhone() }}</div>
                @endif
            </td>
        </tr>
    </table>
</div>
