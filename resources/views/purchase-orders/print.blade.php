<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Purchase Order #{{ $purchaseOrder->po_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }

        .org-header {
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .org-header-content {
            width: 100%;
            border-collapse: collapse;
        }

        .org-logo {
            width: 100px;
            height: auto;
        }

        .org-details {
            padding-left: 15px;
            vertical-align: middle;
        }

        .org-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 2px;
            color: #333;
            text-transform: uppercase;
        }

        .org-address {
            font-size: 12px;
            margin-bottom: 0;
            line-height: 1.3;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h2 {
            margin: 0;
            padding: 10px;
            background-color: #f5f5f5;
            border: 1px solid #ddd;
            font-size: 20px;
        }

        .details {
            margin-bottom: 20px;
        }

        .details table {
            width: 100%;
        }

        .details td {
            padding: 5px;
        }

        .items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .items th,
        .items td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        .items th {
            background-color: #f5f5f5;
        }

        .total {
            text-align: right;
            margin-top: 20px;
        }

        .signatures {
            margin-top: 100px;
            width: 100%;
        }

        .signature-container {
            float: left;
            width: 45%;
            text-align: center;
        }

        .signature-container.right {
            float: right;
        }

        .signature-line {
            border-top: 1px solid #000;
            width: 200px;
            margin: 0 auto;
            margin-bottom: 5px;
        }

        .signature-title {
            font-weight: normal;
            margin: 0;
            font-size: 12px;
        }

        .signature-name {
            font-weight: bold;
            margin: 0;
            font-size: 14px;
        }
    </style>
</head>

<body>
<div class="org-header">
    <table class="org-header-content" cellpadding="0" cellspacing="0">
        <tr>
            <td width="110">
                @php
                    $logoPath = public_path('images/LSP-MPC.jpg');
                    $logoExists = file_exists($logoPath);
                @endphp

                @if($logoExists)
                    <img src="{{ $logoPath }}" alt="LOON SERVICE PROVIDERS MPC" class="org-logo">
                @else
                    <!-- Logo not found, display text instead -->
                    <div style="text-align: center; font-weight: bold; font-size: 12px;">
                        LOGO<br>NOT<br>AVAILABLE
                    </div>
                @endif
            </td>
            <td>
                <div class="org-details">
                    <div class="org-name"> {{ $details->company_name }} </div>
                    <div class="org-address">{{ $details->address }}</div>
                    <div class="org-address">Phone Number: {{ $details->phone_number }}</div>
                    <div class="org-address">E-mail: {{ $details->email }}</div>
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="header">
    @if ($purchaseOrder->status === 'returned')
        <h2>RETURNED PURCHASE ORDER</h2>
        <p><strong>Return No:</strong> {{ $purchaseOrder->po_number }}</p>
        <!-- <p><strong>Original PO No:</strong> {{ $purchaseOrder->returned_number }}</p> -->
    @else
        <h2>PURCHASE ORDER</h2>
    @endif
</div>

<div class="details">
    <table>
        <tr>
            <td><strong>PO Number:</strong></td>
            <td>
                @if ($purchaseOrder->status === 'returned')
                    {{ $purchaseOrder->returned_number }}
                @elseif ($purchaseOrder->status === 'completed')
                    {{ $purchaseOrder->po_number }}
                @elseif ($purchaseOrder->status === 'pending')
                    {{ $purchaseOrder->po_number }}
                @elseif ($purchaseOrder->status === 'draft')
                    {{ $purchaseOrder->po_number }}
                @elseif ($purchaseOrder->status === 'partially_received')
                    {{ $purchaseOrder->po_number }}
                @endif
            </td>

            <td><strong>Date:</strong></td>
            <td>{{ $purchaseOrder->date->format('M d, Y') }}</td>
        </tr>
        <tr>
            <td><strong>Supplier:</strong></td>
            <td>{{ $purchaseOrder->supplier->name }}</td>
            <td><strong>Status:</strong></td>
            <td>{{ ucfirst($purchaseOrder->status) }}</td>
        </tr>
    </table>
</div>

<table class="items">
    <thead>
    <tr>
        <th>Product</th>
        <th>Quantity</th>
        <th>Cost Price</th>
        <th>Subtotal</th>
    </tr>
    </thead>
    <tbody>
    @foreach($purchaseOrder->items as $item)
        <tr>
            <td>{{ $item->product->name }} ({{ $item->product?->productType?->name ?? '' }}, {{ $item->product->unit->unit_name }})</td>
            <td>{{ $item->quantity }}</td>
            <td>₱ {{ number_format($item->unit_price, 2, '.', ',') }}</td>
            <td>₱ {{ number_format($item->subtotal, 2, '.', ',') }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <td colspan="3" style="text-align: right;"><strong>Total Amount:</strong></td>
        <td><strong>₱ {{ number_format($purchaseOrder->total_amount, 2, '.', ',') }}</strong></td>
    </tr>
    </tfoot>
</table>

@if($purchaseOrder->notes)
    <div class="notes">
        <strong>Notes:</strong><br>
        {{ $purchaseOrder->notes }}
    </div>
@endif

<div class="signatures">
    <div class="signature-container">
        @if ($purchaseOrder->prepared_by_signature)
            <img src="{{ $purchaseOrder->prepared_by_signature }}" alt="Prepared Signature" style="height: 100px;">
        @endif
        <div class="signature-line"></div>
        <div class="signature-name">{{ $purchaseOrder->prepared_by_name }}</div>
        <p class="signature-title">Prepared by</p>
    </div>

    <div class="signature-container right">
        @if ($purchaseOrder->approved_by_signature)
            <img src="{{ $purchaseOrder->approved_by_signature }}" alt="Approved Signature" style="height: 100px;">
        @endif
        <div class="signature-line"></div>
        <div class="signature-name">{{ $purchaseOrder->approved_by_name }}</div>
        <p class="signature-title">Approved by</p>
    </div>

    <div style="clear: both;"></div>
</div>

</body>

</html>
