<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ReceiptDetails;
use Illuminate\Http\Request;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;
use Milon\Barcode\DNS1D;

class BarcodeController extends Controller
{
    public function print(Product $product)
    {
        try {
            // Generate EAN-13 barcode
//            $barcode = (new DNS1D)->getBarcodeHTML($product->barcode, 'C128');

            $connector = new WindowsPrintConnector("POS-58");

            $printer = new Printer($connector);
            $printer->initialize();
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setEmphasis(true);
            $printer->text($product->name . "\n");
            $printer->text($product->selling_price . "\n");
            $printer->barcode($product->barcode, Printer::BARCODE_CODE93);

            $printer->text(" " . "\n");
            $printer->text(" " . "\n");
            $printer->text(" " . "\n");
            $printer->cut();
            $printer->close();

            return response()->json(['message' => 'Receipt printed successfully.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Printing failed: ' . $e->getMessage()], 500);
        }

    }

    public function printMultiple(array $productIds)
    {
        try {
            $products = Product::whereIn('id', $productIds)->get();

            if ($products->isEmpty()) {
                return response()->json(['error' => 'No products found for printing.'], 404);
            }

            $connector = new WindowsPrintConnector("POS-58");
            $printer = new Printer($connector);
            $printer->initialize();

            foreach ($products as $product) {
                $printer->setJustification(Printer::JUSTIFY_CENTER);
                $printer->setEmphasis(true);
                $printer->text($product->name . "\n");
                $printer->setEmphasis(false);
                $printer->text(number_format($product->selling_price, 2) . "\n");

                // Print barcode (will be automatically centered)
                $printer->barcode($product->barcode, Printer::BARCODE_CODE93);
                $printer->text(" " . "\n");
                $printer->text(" " . "\n");
                $printer->text(" " . "\n");
            }

            $printer->text(" " . "\n");
            $printer->text(" " . "\n");
            $printer->cut();
            $printer->close();

            return response()->json(['message' => 'All barcodes printed successfully.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Printing failed: ' . $e->getMessage()], 500);
        }
    }
}
