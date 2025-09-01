<?php

namespace App\Http\Controllers;

use App\Exports\CustomExcelExport;
use App\Models\ReceiptDetails;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;

class SalesReportController extends Controller
{
    /**
     * Generate a monthly sales report in PDF format
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function monthlyReport(Request $request)
    {
        // Validate the request
        $request->validate([
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|min:2000',
            'format' => 'nullable|in:pdf,excel',
        ]);

        $month = $request->input('month');
        $year = $request->input('year');

        $details = ReceiptDetails::first();

        // Build the query
        $query = Sale::with([
                'member',
                'customer',
                'user',
                'items.product.productType',
                'items.product.unit',
                'items.product.latest_purchase_order_item'
            ])
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year);

        // Handle Excel export if requested
        if ($request->input('format') === 'excel') {
            return (new CustomExcelExport($query))
                ->download("sales-report-" . strtolower(date('F', mktime(0, 0, 0, $month, 1))) . "-" . $year . ".xlsx");
        }

        // Get sales data for PDF
        $sales = $query->get();

        // Calculate totals
        $totalSales = $sales->count();
        $totalRevenue = $sales->sum('total');
        $totalTax = $sales->sum('tax');
        $totalDiscount = $sales->sum('discount');

        // Get daily sales for the month
        $dailySales = Sale::whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as total_amount')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Get payment method breakdown
        $paymentMethods = Sale::whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as total_amount'))
            ->groupBy('payment_method')
            ->get();

        // Format month name
        $monthName = date('F', mktime(0, 0, 0, $month, 1));

        // Get company info
        $companyInfo = [
            'name' => config('pos.receipt.header.company_name'),
            'address' => config('pos.receipt.header.address'),
            'phone' => config('pos.receipt.header.phone'),
            'email' => config('pos.receipt.header.email'),
        ];

        \Log::debug('Generating monthly report', [
            'month' => $month,
            'year' => $year,
            'total_sales' => $totalSales
        ]);

        $html = view('reports.monthly', compact(
            'sales',
            'totalSales',
            'totalRevenue',
            'totalTax',
            'totalDiscount',
            'dailySales',
            'paymentMethods',
            'month',
            'year',
            'details',
            'monthName',
            'companyInfo'
        ))->render();

        try {
            // Generate PDF with explicit config
            $mpdf = new Mpdf([
                'margin_left' => 10,
                'margin_right' => 10,
                'margin_top' => 15,
                'margin_bottom' => 20,
                'format' => 'A4',
                'orientation' => 'P',
                'default_font' => 'Arial'
            ]);

            $mpdf->SetTitle("Sales Report - $monthName $year");

            // Debug log
            \Log::debug('Generated HTML content length: ' . strlen($html));

            $mpdf->WriteHTML($html);

            // Debug log
            \Log::debug('PDF generation completed');

            $filename = "sales-report-" . strtolower($monthName) . "-" . $year . ".pdf";

            // Force download instead of inline display
            return response($mpdf->Output($filename, 'D'), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Description' => 'File Transfer',
                'Content-Transfer-Encoding' => 'binary',
                'Cache-Control' => 'public, must-revalidate, max-age=0',
                'Pragma' => 'public',
                'Expires' => '0',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ]);

        } catch (\Exception $e) {
            \Log::error('PDF Generation failed:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Generate a yearly sales report in PDF format
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function yearlyReport(Request $request)
    {
        // Validate the request
        $request->validate([
            'year' => 'required|integer|min:2000',
            'format' => 'nullable|in:pdf,excel',
        ]);

        $year = $request->input('year');

        $details = ReceiptDetails::first();

        // Build the query
        $query = Sale::with([
                'member',
                'customer',
                'user',
                'items.product.productType',
                'items.product.unit',
                'items.product.latest_purchase_order_item'
            ])
            ->whereYear('created_at', $year);

        // Handle Excel export if requested
        if ($request->input('format') === 'excel') {
            return (new CustomExcelExport($query))
                ->download("sales-report-" . $year . ".xlsx");
        }

        // Get sales data for PDF
        $sales = $query->get();

        // Calculate totals
        $totalSales = $sales->count();
        $totalRevenue = $sales->sum('total');
        $totalTax = $sales->sum('tax');
        $totalDiscount = $sales->sum('discount');

        // Get monthly sales for the year
        $monthlySales = Sale::whereYear('created_at', $year)
            ->select(
                DB::raw("CAST(strftime('%m', created_at) AS INTEGER) as month"),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as total_amount')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Add month names to the monthly sales data
        foreach ($monthlySales as $monthlySale) {
            $monthlySale->month_name = date('F', mktime(0, 0, 0, $monthlySale->month, 1));
        }

        // Get payment method breakdown
        $paymentMethods = Sale::whereYear('created_at', $year)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as total_amount'))
            ->groupBy('payment_method')
            ->get();

        // Get company info
        $companyInfo = [
            'name' => config('pos.receipt.header.company_name'),
            'address' => config('pos.receipt.header.address'),
            'phone' => config('pos.receipt.header.phone'),
            'email' => config('pos.receipt.header.email'),
        ];

        // Generate HTML content
        $html = view('reports.yearly', compact(
            'sales',
            'totalSales',
            'totalRevenue',
            'totalTax',
            'totalDiscount',
            'monthlySales',
            'paymentMethods',
            'year',
            'details',
            'companyInfo'
        ))->render();

        // Generate PDF
        $mpdf = new Mpdf([
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 20,
        ]);

        $mpdf->SetTitle("Yearly Sales Report - $year");
        $mpdf->WriteHTML($html);

        return response($mpdf->Output("sales-report-{$year}.pdf", 'D'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="sales-report-' . $year . '.pdf"'
        ]);
    }

    /**
     * Generate a custom date range sales report in PDF format
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function customDateRangeReport(Request $request)
    {
        // Validate the request
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'format' => 'nullable|in:pdf,excel',
        ]);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $details = ReceiptDetails::first();

        // Build the query
        $query = Sale::with([
                'member',
                'customer',
                'user',
                'items.product.productType',
                'items.product.unit',
                'items.product.latest_purchase_order_item'
            ])
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        // Handle Excel export if requested
        if ($request->input('format') === 'excel') {
            $filename = "sales-report-" . date('Y-m-d', strtotime($startDate)) . "-to-" . date('Y-m-d', strtotime($endDate)) . ".xlsx";
            return (new CustomExcelExport($query))
                ->download($filename);
        }

        // Get sales data for PDF
        $sales = $query->get();

        // Calculate totals
        $totalSales = $sales->count();
        $totalRevenue = $sales->sum('total');
        $totalTax = $sales->sum('tax');
        $totalDiscount = $sales->sum('discount');

        // Get daily sales for the date range
        $dailySales = Sale::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as total_amount')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Get payment method breakdown
        $paymentMethods = Sale::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as total_amount'))
            ->groupBy('payment_method')
            ->get();

        // Format date range for display
        $formattedStartDate = date('F j, Y', strtotime($startDate));
        $formattedEndDate = date('F j, Y', strtotime($endDate));

        // Get company info
        $companyInfo = [
            'name' => config('pos.receipt.header.company_name'),
            'address' => config('pos.receipt.header.address'),
            'phone' => config('pos.receipt.header.phone'),
            'email' => config('pos.receipt.header.email'),
        ];

        // Generate HTML content
        $html = view('reports.custom-date-range', compact(
            'sales',
            'totalSales',
            'totalRevenue',
            'totalTax',
            'totalDiscount',
            'dailySales',
            'paymentMethods',
            'startDate',
            'endDate',
            'details',
            'formattedStartDate',
            'formattedEndDate',
            'companyInfo'
        ))->render();

        // Generate PDF
        $mpdf = new Mpdf([
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 20,
        ]);

        $mpdf->SetTitle("Sales Report - $formattedStartDate to $formattedEndDate");
        $mpdf->WriteHTML($html);

        $filename = "sales-report-" . date('Y-m-d', strtotime($startDate)) . "-to-" . date('Y-m-d', strtotime($endDate)) . ".pdf";
        return response($mpdf->Output($filename, 'D'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"'
        ]);
    }
}
