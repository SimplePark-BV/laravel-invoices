@extends('invoices::layout')

@section('body-class', 'payment-receipt')

@section('content')
    {{-- the footer comes first, so dompdf repeats it at the bottom of every page --}}
    @include('invoices::payment-receipt.footer')

    @include('invoices::payment-receipt.header')

    @include('invoices::payment-receipt.title')

    @include('invoices::partials.buyer')

    @include('invoices::payment-receipt.details')

    @include('invoices::payment-receipt.lines')

    @include('invoices::payment-receipt.notes')
@endsection
