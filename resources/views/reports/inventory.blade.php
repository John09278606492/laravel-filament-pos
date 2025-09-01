<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 0;
            padding: 0;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        
        .header h2 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }
        
        .report-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-size: 9px;
        }
        
        .summary-section {
            background-color: #f8f9fa;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        
        .summary-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
        }
        
        .summary-item {
            text-align: center;
            padding: 10px;
            background-color: white;
            border-radius: 3px;
            border: 1px solid #e9ecef;
        }
        
        .summary-label {
            font-size: 9px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .summary-value {
            font-size: 12px;
            font-weight: bold;
            color: #333;
        }
        
        .summary-value.warning {
            color: #f39c12;
        }
        
        .summary-value.danger {
            color: #e74c3c;
        }
        
        .summary-value.success {
            color: #27ae60;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 8px;
        }
        
        table, th, td {
            border: 1px solid #ddd;
        }
        
        th {
            background-color: #f2f2f2;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            font-size: 9px;
        }
        
        td {
            padding: 6px;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .stock-low {
            background-color: #fff3cd !important;
            color: #856404;
        }
        
        .stock-out {
            background-color: #f8d7da !important;
            color: #721c24;
        }
        
        .stock-good {
            background-color: #d4edda !important;
            color: #155724;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 8px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        
        @media print {
            .pagebreak {
                page-break-before: always;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>Inventory Report</h2>
    </div>

    <div class="report-info">
        <div>
            <strong>Report Generated:</strong> {{ now()->format('F j, Y g:i A') }}
        </div>
        <div>
            <strong>Total Products:</strong> {{ number_format($totalProducts) }}
        </div>
    </div>

    <div class="summary-section">
        <div class="summary-title">Inventory Summary</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-label">Total Products</div>
                <div class="summary-value">{{ number_format($totalProducts) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Total Stock Quantity</div>
                <div class="summary-value">{{ number_format($totalStockQuantity, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Total Inventory Value</div>
                <div class="summary-value success">₱{{ number_format($totalInventoryValue, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Total Inventory Cost</div>
                <div class="summary-value info">₱{{ number_format($totalInventoryCost ?? 0, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Low Stock Products</div>
                <div class="summary-value {{ $lowStockProducts > 0 ? 'warning' : 'success' }}">{{ number_format($lowStockProducts) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Out of Stock Products</div>
                <div class="summary-value {{ $outOfStockProducts > 0 ? 'danger' : 'success' }}">{{ number_format($outOfStockProducts) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Average Product Value</div>
                <div class="summary-value">₱{{ $totalProducts > 0 ? number_format($totalInventoryValue / $totalProducts, 2) : '0.00' }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Average Product Cost</div>
                <div class="summary-value">₱{{ $totalProducts > 0 ? number_format(($totalInventoryCost ?? 0) / $totalProducts, 2) : '0.00' }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Total Profit Potential</div>
                <div class="summary-value {{ ($totalInventoryValue - ($totalInventoryCost ?? 0)) > 0 ? 'success' : 'danger' }}">₱{{ number_format($totalInventoryValue - ($totalInventoryCost ?? 0), 2) }}</div>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 20%;">Product Name</th>
                <th style="width: 10%;">Barcode</th>
                <th style="width: 12%;">Category</th>
                <th style="width: 8%;">Type</th>
                <th style="width: 8%;">Stock</th>
                <th style="width: 6%;">Unit</th>
                <th style="width: 10%;">Selling Price</th>
                <th style="width: 12%;">Total Value</th>
                <th style="width: 10%;">Total Cost</th>
                <th style="width: 8%;">Can Supply</th>
                <th style="width: 6%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $product)
                @php
                    $stock = (float) $product->stock;
                    $stockClass = $stock == 0 ? 'stock-out' : ($stock <= 10 ? 'stock-low' : 'stock-good');
                    $totalValue = $stock * (float) $product->selling_price;
                    $costPrice = $product->latest_purchase_order_item?->unit_price ?? 0;
                    $stockStatus = $stock == 0 ? 'Out' : ($stock <= 10 ? 'Low' : 'Good');
                @endphp
                <tr class="{{ $stockClass }}">
                    <td>{{ $product->name }}</td>
                    <td class="text-center">{{ $product->barcode ?: 'N/A' }}</td>
                    <td>{{ $product->category?->name ?? 'N/A' }}</td>
                    <td>{{ $product->productType?->name ?? 'N/A' }}</td>
                    <td class="text-right">{{ number_format($stock, 2) }}</td>
                    <td class="text-center">{{ $product->unit?->unit_name ?? 'N/A' }}</td>
                    <td class="text-right">₱{{ number_format((float) $product->selling_price, 2) }}</td>
                    <td class="text-right">₱{{ number_format($totalValue, 2) }}</td>
                    <td class="text-right">₱{{ $costPrice > 0 ? number_format((float) $product->stock * $costPrice, 2) : 'N/A' }}</td>
                    <td class="text-center">{{ $product->can_supply ? 'Yes' : 'No' }}</td>
                    <td class="text-center">{{ $stockStatus }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($products->isEmpty())
        <div style="text-align: center; padding: 40px; color: #666;">
            <h3>No products found matching the selected criteria.</h3>
        </div>
    @endif

    <div class="footer">
        <div>
            <strong>Report Legend:</strong>
            <span style="background-color: #d4edda; padding: 2px 5px; margin: 0 5px;">Good Stock</span>
            <span style="background-color: #fff3cd; padding: 2px 5px; margin: 0 5px;">Low Stock (≤ 10)</span>
            <span style="background-color: #f8d7da; padding: 2px 5px; margin: 0 5px;">Out of Stock</span>
        </div>
        <div style="margin-top: 10px;">
            This report was generated automatically on {{ now()->format('F j, Y \a\t g:i A') }}
        </div>
    </div>
</body>
</html>
