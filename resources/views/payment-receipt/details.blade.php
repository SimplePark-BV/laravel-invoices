{{-- the payment, the ids and the details, three to a row; the moment of the payment is always there --}}
@php
    $fields = [[__('invoices::payment-receipt.paid_at'), $paymentReceipt->getFormattedPaidAt()]];

    foreach ([
        'paid_with' => $paymentReceipt->getPaidWith(),
        'reference' => $paymentReceipt->getReference(),
        'document_id' => $paymentReceipt->getDocumentId(),
        'user_id' => $paymentReceipt->getUserId(),
    ] as $key => $value) {
        if ($value !== null) {
            $fields[] = [__('invoices::payment-receipt.'.$key), $value];
        }
    }

    foreach ($paymentReceipt->getDetails() as $label => $value) {
        $fields[] = [$label, $value];
    }
@endphp

<table class="payment-receipt__details">
    @foreach(array_chunk($fields, 3) as $row)
        <tr @class(['payment-receipt__details-row--next' => ! $loop->first])>
            @foreach($row as [$label, $value])
                <td class="payment-receipt__detail-column document__text">
                    <div class="payment-receipt__detail-label">{{ $label }}</div>
                    <div class="payment-receipt__detail-value">{{ $value }}</div>
                </td>
            @endforeach
            {{-- pad to three columns, so the columns line up with the footer --}}
            @for($column = count($row); $column < 3; $column++)
                <td class="payment-receipt__detail-column"></td>
            @endfor
        </tr>
    @endforeach
</table>
