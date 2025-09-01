<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sales Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }
        .report-header {
            text-align: center;
            background-color: #f5f5f5;
            padding: 20px;
            margin-bottom: 30px;
        }
        .report-title {
            font-size: 20px;
            font-weight: bold;
            margin: 0;
            margin-bottom: 10px;
        }
        .report-subtitle {
            color: #666;
            margin: 0;
            font-size: 14px;
        }
        .section {
            margin-bottom: 30px;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 15px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }
        .summary-item {
            margin: 10px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background-color: #f5f5f5;
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        td {
            border: 1px solid #ddd;
            padding: 8px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #666;
            font-size: 12px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="report-header">
        <div class="report-title">Monthly Sales Report</div>
        <div class="report-subtitle">{{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}</div>
        <div class="report-subtitle">Generated on: {{ now()->format('F j, Y, g:i a') }}</div>
    </div>

    <div class="section">
        <div class="section-title">Summary</div>

        <div class="summary-item">
            Total Sales:<br>
            {{ $sales->count() }}
        </div>

        <div class="summary-item">
            Total Revenue:<br>
            ₱{{ number_format($sales->sum('total'), 2) }}
        </div>

        <div class="summary-item">
            Total Cost of Goods:<br>
            ₱{{ number_format($sales->sum(function($sale) {
                return $sale->items->sum(function($item) {
                    return $item->quantity * ($item->product->latest_purchase_order_item?->unit_price ?? 0);
                });
            }), 2) }}
        </div>

        <div class="summary-item">
            Gross Profit:<br>
            ₱{{ number_format($sales->sum('total') - $sales->sum(function($sale) {
                return $sale->items->sum(function($item) {
                    return $item->quantity * ($item->product->latest_purchase_order_item?->unit_price ?? 0);
                });
            }), 2) }}
        </div>

        <div class="summary-item">
            Total Tax:<br>
            ₱{{ number_format($sales->sum('tax'), 2) }}
        </div>

        <div class="summary-item">
            Total Discount:<br>
            ₱{{ number_format($sales->sum('discount'), 2) }}
        </div>

        <div class="summary-item">
            Total Cash on Hand:<br>
            ₱{{ number_format($sales->where('payment_method', 'Cash')->sum('total'), 2) }}
        </div>

        <div class="summary-item">
            Total Receivables:<br>
            ₱{{ number_format($sales->where('payment_method', 'Credit')->sum('total'), 2) }}
        </div>
    </div>

    <div class="section">
        <div class="section-title">Daily Sales</div>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Number of Sales</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $dailySales = $sales->groupBy(function($sale) {
                        return $sale->created_at->format('Y-m-d');
                    });
                @endphp
                @foreach($dailySales as $date => $salesForDay)
                <tr>
                    <td>{{ date('F j, Y', strtotime($date)) }}</td>
                    <td>{{ $salesForDay->count() }}</td>
                    <td>₱{{ number_format($salesForDay->sum('total'), 2) }}</td>
                </tr>
                @endforeach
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
                @php
                    $paymentMethods = $sales->groupBy('payment_method');
                @endphp
                @foreach($paymentMethods as $method => $salesByMethod)
                <tr>
                    <td>{{ $method }}</td>
                    <td>{{ $salesByMethod->count() }}</td>
                    <td>₱{{ number_format($salesByMethod->sum('total'), 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        This report is generated automatically. For any questions, please contact the administrator.
    </div>
</body>
</html>
