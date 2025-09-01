<?php

use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalesReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/print-receipt/{sale}', [\App\Http\Controllers\ReceiptPrintController::class, 'print'])
->name('print_receipt');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Sales routes
    Route::get('/sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');

    // Sales Reports routes
    Route::get('/sales/reports/monthly', [SalesReportController::class, 'monthlyReport'])->name('sales.reports.monthly');
    Route::get('/sales/reports/yearly', [SalesReportController::class, 'yearlyReport'])->name('sales.reports.yearly');
    Route::get('/sales/reports/custom-date-range', [SalesReportController::class, 'customDateRangeReport'])->name('sales.reports.custom-date-range');

    // Inventory Reports routes
    Route::get('/inventory/reports/pdf', [InventoryReportController::class, 'inventoryPdfReport'])->name('inventory.pdf');

    // Barcode routes
    Route::get('/products/{product}/barcode', [BarcodeController::class, 'print'])->name('products.barcode.print');
    Route::get('/products/barcodes/print', [BarcodeController::class, 'printMultiple'])->name('products.barcodes.print');

    // Purchase Order routes
    Route::get('/purchase-orders/{purchaseOrder}/print', [PurchaseOrderController::class, 'print'])
        ->name('purchase-orders.print');
});
