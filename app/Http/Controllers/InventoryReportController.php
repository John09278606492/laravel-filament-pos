<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ReceiptDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;

class InventoryReportController extends Controller
{
    /**
     * Generate an inventory report in PDF format
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function inventoryPdfReport(Request $request)
    {
        // Get company details
        $details = ReceiptDetails::first();

        // Build the query with filters if any
        $query = Product::with(['category', 'unit', 'productType', 'latest_purchase_order_item'])
            ->where('is_active', true);

        // Apply filters if they exist in the request
        if ($request->has('filters')) {
            $filters = $request->get('filters', []);
            
            // Apply category filter
            if (!empty($filters['category'])) {
                $query->where('category_id', $filters['category']);
            }
            
            // Apply product type filter
            if (!empty($filters['productType'])) {
                $query->where('product_type_id', $filters['productType']);
            }
            
            // Apply unit filter
            if (!empty($filters['unit'])) {
                $query->where('unit_id', $filters['unit']);
            }
            
            // Apply stock level filter
            if (!empty($filters['stock_level'])) {
                switch ($filters['stock_level']) {
                    case 'low':
                        $query->where('stock', '>', 0)->where('stock', '<=', 10);
                        break;
                    case 'medium':
                        $query->where('stock', '>', 10)->where('stock', '<=', 50);
                        break;
                    case 'high':
                        $query->where('stock', '>', 50);
                        break;
                    case 'out_of_stock':
                        $query->where('stock', '=', 0);
                        break;
                }
            }
            
            // Apply can_supply filter
            if (isset($filters['can_supply']) && $filters['can_supply'] !== '') {
                $query->where('can_supply', (bool) $filters['can_supply']);
            }
        }

        // Apply search if it exists
        if ($request->has('search') && !empty($request->get('search'))) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($categoryQuery) use ($search) {
                      $categoryQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Get the products
        $products = $query->orderBy('name', 'asc')->get();

        // Calculate summary statistics
        $totalProducts = $products->count();
        $totalStockQuantity = $products->sum('stock');
        $totalInventoryValue = $products->sum(function ($product) {
            return (float) $product->stock * (float) $product->selling_price;
        });
        $totalInventoryCost = $products->sum(function ($product) {
            $costPrice = $product->latest_purchase_order_item?->unit_price ?? 0;
            return (float) $product->stock * (float) $costPrice;
        });
        $lowStockProducts = $products->where('stock', '>', 0)->where('stock', '<=', 10)->count();
        $outOfStockProducts = $products->where('stock', '=', 0)->count();

        // Get company info
        $companyInfo = [
            'name' => $details->store_name ?? 'Your Store Name',
            'address' => $details->store_address ?? 'Store Address',
            'phone' => $details->store_phone ?? 'Phone Number',
            'email' => $details->store_email ?? 'email@store.com',
        ];

        // Create PDF content
        $html = view('reports.inventory', compact(
            'products',
            'totalProducts',
            'totalStockQuantity',
            'totalInventoryValue',
            'totalInventoryCost',
            'lowStockProducts',
            'outOfStockProducts',
            'companyInfo'
        ))->render();

        // Generate PDF
        $mpdf = new Mpdf([
            'format' => 'A4',
            'orientation' => 'L', // Landscape for better table display
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 20,
            'margin_bottom' => 20,
            'margin_header' => 10,
            'margin_footer' => 10
        ]);

        $mpdf->WriteHTML($html);

        // Return PDF download
        $filename = 'inventory-report-' . now()->format('Y-m-d-H-i-s') . '.pdf';
        return response($mpdf->Output($filename, 'D'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }
}
