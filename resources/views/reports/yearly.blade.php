<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Yearly Sales Report - {{ $year }}</title>
    <style>
        .logo-preload {
            position: absolute;
            left: -9999px;
            width: 1px;
            height: 1px;
            overflow: hidden;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: #333;
        }
        .container {
            width: 100%;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f5f5f5;
        }
        .header h1 {
            margin: 0;
            color: #333;
            font-size: 24px;
        }
        .header p {
            margin: 5px 0 0;
            color: #666;
            font-size: 14px;
        }
        .summary {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 5px;
        }
        .summary-title {
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 16px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .summary-item {
            padding: 8px;
        }
        .summary-label {
            font-weight: bold;
            color: #555;
        }
        .summary-value {
            font-size: 16px;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 16px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="logo-preload">
        <img src="{{ public_path('images/LSP-MPC.jpg') }}" alt="Preloaded Logo">
    </div>
    <div class="container">
        <table style="width: 100%; border-collapse: collapse; background-color: #f5f5f5; margin-bottom: 20px; border: none;">
            <tr style="border: none;">
                <td style="width: 80px; padding: 15px; vertical-align: middle; border: none;">
                    <img src="{{ public_path('images/LSP-MPC.jpg') }}" style="width: 70px; height: 70px; object-fit: contain;" alt="Company Logo">
                </td>
                <td style="padding: 10px 15px; vertical-align: middle; border: none;">
                    <h3 style="margin: 0 0 12px 0; font-size: 16px;">{{ $details->company_name }}</h3>
                    <p style="margin: 0 0 8px 0; font-size: 13px; color: #555;">{{ $details->address }}</p>
                    <p style="margin: 0; font-size: 13px; color: #555;">Phone Number: {{ $details->phone_number }} | E-mail: {{ $details->email }}</p>
                </td>
            </tr>
        </table>

        <div style="text-align: center; margin-top: 20px;">
            <h1>Yearly Sales Report</h1>
            <p>{{ $year }}</p>
            <p>Generated on: {{ date('F j, Y, g:i a') }}</p>
        </div>

        @php
            // Calculate accurate cost of goods using same logic as Inventory Overview
            $totalCostOfGoods = 0;
            foreach ($sales as $sale) {
                foreach ($sale->items as $item) {
                    $product = $item->product;
                    if (!$product) continue;

                    $saleDate = $sale->created_at;

                    // Get the most recent purchase (manual or regular) before the sale date
                    $purchaseItem = $product->purchaseOrderItems()
                        ->whereHas('purchaseOrder', function ($q) {
                            $q->whereNotIn('status', ['draft', 'cancelled']); // exclude only invalid purchases
                        })
                        ->whereDate('created_at', '<=', $saleDate) // only purchases before or on the sale
                        ->orderByDesc('created_at')
                        ->first();

                    $costPrice = $purchaseItem?->unit_price ?? 0;
                    $totalCostOfGoods += $item->quantity * $costPrice;
                }
            }
            $accurateGrossProfit = $totalRevenue - $totalCostOfGoods;
        @endphp

        <div class="summary">
            <div class="summary-title">Annual Summary</div>
            <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                <!-- First row with 4 columns -->
                <tr>
                    <td style="padding: 8px; border: 1px solid #eee; width: 25%;">
                        <div class="summary-label">Total Sales:</div>
                        <div class="summary-value">{{ $totalSales }}</div>
                    </td>
                    <td style="padding: 8px; border: 1px solid #eee; width: 25%;">
                        <div class="summary-label">Total Revenue:</div>
                        <div class="summary-value">₱{{ number_format($totalRevenue, 2) }}</div>
                    </td>
                    <td style="padding: 8px; border: 1px solid #eee; width: 25%;">
                        <div class="summary-label">Total Cost of Goods:</div>
                        <div class="summary-value">₱{{ number_format($totalCostOfGoods, 2) }}</div>
                    </td>
                    <td style="padding: 8px; border: 1px solid #eee; width: 25%;">
                        <div class="summary-label">Gross Profit:</div>
                        <div class="summary-value">₱{{ number_format($accurateGrossProfit, 2) }}</div>
                    </td>
                </tr>

                <!-- Second row with 4 columns -->
                <tr>
                    <td style="padding: 8px; border: 1px solid #eee; width: 25%;">
                        <div class="summary-label">Total Tax:</div>
                        <div class="summary-value">₱{{ number_format($totalTax, 2) }}</div>
                    </td>
                    <td style="padding: 8px; border: 1px solid #eee; width: 25%;">
                        <div class="summary-label">Total Discount:</div>
                        <div class="summary-value">₱{{ number_format($totalDiscount, 2) }}</div>
                    </td>
                    <td style="padding: 8px; border: 1px solid #eee; width: 25%;">
                        <div class="summary-label">Total Cash on Hand:</div>
                        <div class="summary-value">₱{{ number_format($sales->where('payment_method', 'Cash')->sum('total'), 2) }}</div>
                    </td>
                    <td style="padding: 8px; border: 1px solid #eee; width: 25%;">
                        <div class="summary-label">Total Receivables:</div>
                        <div class="summary-value">₱{{ number_format($sales->where('payment_method', 'Credit')->sum('total'), 2) }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Sales Breakdown by Product</div>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Type</th>
                        <th>Total Quantity Sold</th>
                        <th>Total Sales Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $productBreakdown = [];
                        foreach ($sales as $sale) {
                            foreach ($sale->items as $item) {
                                $productId = $item->product_id;
                                $productName = $item->product->name ?? 'Unknown';
                                $productType = $item->product->productType->name ?? '';
                                $unit = $item->product->unit->unit_name ?? '';
                                if (!isset($productBreakdown[$productId])) {
                                    $productBreakdown[$productId] = [
                                        'name' => $productName,
                                        'type' => '(' . trim($productType ?? '') . ', ' . trim($unit ?? '') . ')',
                                        'quantity' => 0,
                                        'amount' => 0,
                                    ];
                                }
                                $productBreakdown[$productId]['quantity'] += $item->quantity;
                                $productBreakdown[$productId]['amount'] += $item->subtotal;
                            }
                        }
                    @endphp
                    @foreach($productBreakdown as $product)
                    <tr>
                        <td>{{ $product['name'] }}</td>
                        <td>{{ $product['type'] }}</td>
                        <td>{{ $product['quantity'] }}</td>
                        <td>₱{{ number_format($product['amount'], 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Monthly Sales</div>
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Number of Sales</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($monthlySales as $monthly)
                        <tr>
                            <td>{{ $monthly->month_name }}</td>
                            <td>{{ $monthly->count }}</td>
                            <td>₱{{ number_format($monthly->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align: center;">No sales data available for this year</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Payment Method Breakdown</div>
            <table>
                <thead>
                    <tr>
                        <th>Payment Method</th>
                        <th>Number of Sales</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paymentMethods as $method)
                        <tr>
                            <td>{{ $method->payment_method }}</td>
                            <td>{{ $method->count }}</td>
                            <td>₱{{ number_format($method->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align: center;">No payment method data available</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>


        <div class="section">
            <div class="section-title">Quarterly Performance</div>
            <table>
                <thead>
                    <tr>
                        <th>Quarter</th>
                        <th>Total Sales</th>
                        <th>Total Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $quarters = [
                            'Q1 (Jan-Mar)' => [1, 2, 3],
                            'Q2 (Apr-Jun)' => [4, 5, 6],
                            'Q3 (Jul-Sep)' => [7, 8, 9],
                            'Q4 (Oct-Dec)' => [10, 11, 12]
                        ];

                        $quarterlyData = [];
                        foreach ($quarters as $name => $months) {
                            $quarterSales = $monthlySales->whereIn('month', $months);
                            $quarterlyData[$name] = [
                                'count' => $quarterSales->sum('count'),
                                'total' => $quarterSales->sum('total_amount')
                            ];
                        }
                    @endphp

                    @foreach($quarterlyData as $quarter => $data)
                        <tr>
                            <td>{{ $quarter }}</td>
                            <td>{{ $data['count'] }}</td>
                            <td>₱{{ number_format($data['total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Inventory Overview</div>
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Latest Selling Price</th>
                    <th>Latest Cost Price</th>
                    <th>Current Stock</th>
                    <th>Total Units Sold</th>
                    <th>Total Sales</th>
                    <th>Total Cost</th>
                    <th>Gross Profit</th>
                </tr>
                </thead>
                <tbody>
                @php
                    $inventoryData = [];
                    $totals = [
                        'stock' => 0,
                        'sold' => 0,
                        'sales_total' => 0,
                        'cost_total' => 0,
                        'gross_profit' => 0,
                    ];

                    foreach ($sales as $sale) {
                        foreach ($sale->items as $item) {
                            $product = $item->product;
                            if (!$product) continue;

                            $productId = $product->id;
                            $saleDate  = $sale->created_at;

                            // Get the most recent purchase (manual or regular) before the sale date
                            $purchaseItem = $product->purchaseOrderItems()
                                ->whereHas('purchaseOrder', function ($q) {
                                    $q->whereNotIn('status', ['draft', 'cancelled']); // exclude only invalid purchases
                                })
                                ->whereDate('created_at', '<=', $saleDate) // only purchases before or on the sale
                                ->orderByDesc('created_at')
                                ->first();

                            $costPrice = $purchaseItem?->unit_price ?? 0;

                            if (!isset($inventoryData[$productId])) {
                                $inventoryData[$productId] = [
                                    'name'        => $product->name,
                                    'type'        => ($product->productType->name ?? '') . ' (' . ($product->unit->unit_name ?? '') . ')',
                                    'latest_sell' => $product->selling_price ?? 0,
                                    'latest_cost' => $costPrice, // last known purchase cost at report date
                                    'stock'       => $product->stock ?? 0,
                                    'sold'        => 0,
                                    'sales_total' => 0,
                                    'cost_total'  => 0,
                                ];
                            }

                            $inventoryData[$productId]['sold']        += $item->quantity;
                            $inventoryData[$productId]['sales_total'] += $item->subtotal;
                            $inventoryData[$productId]['cost_total']  += $item->quantity * $costPrice;
                        }
                    }

                    // compute totals
                    foreach ($inventoryData as $inv) {
                        $totals['stock']       += $inv['stock'];
                        $totals['sold']        += $inv['sold'];
                        $totals['sales_total'] += $inv['sales_total'];
                        $totals['cost_total']  += $inv['cost_total'];
                        $totals['gross_profit']+= $inv['sales_total'] - $inv['cost_total'];
                    }
                @endphp

                @forelse($inventoryData as $inv)
                    <tr>
                        <td>{{ $inv['name'] }}</td>
                        <td>{{ $inv['type'] }}</td>
                        <td>₱{{ number_format($inv['latest_sell'], 2) }}</td>
                        <td>₱{{ number_format($inv['latest_cost'], 2) }}</td>
                        <td>{{ $inv['stock'] }}</td>
                        <td>{{ $inv['sold'] }}</td>
                        <td>₱{{ number_format($inv['sales_total'], 2) }}</td>
                        <td>₱{{ number_format($inv['cost_total'], 2) }}</td>
                        <td>₱{{ number_format($inv['sales_total'] - $inv['cost_total'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center;">No inventory data available</td>
                    </tr>
                @endforelse

                {{-- Totals Row --}}
                @if(!empty($inventoryData))
                    <tr style="font-weight: bold; background-color: #f2f2f2;">
                        <td colspan="4" style="text-align: right;">TOTAL:</td>
                        <td>{{ $totals['stock'] }}</td>
                        <td>{{ $totals['sold'] }}</td>
                        <td>₱{{ number_format($totals['sales_total'], 2) }}</td>
                        <td>₱{{ number_format($totals['cost_total'], 2) }}</td>
                        <td>₱{{ number_format($totals['gross_profit'], 2) }}</td>
                    </tr>
                @endif
                </tbody>
            </table>
        </div>

        <div class="footer">
            <p>This report is generated automatically. For any questions, please contact the administrator.</p>
        </div>
    </div>
</body>
</html>
