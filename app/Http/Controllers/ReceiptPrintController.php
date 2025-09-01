<?php

namespace App\Http\Controllers;

use App\Models\ReceiptDetails;
use App\Models\Sale;
use Illuminate\Http\Request;
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
// use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;

class ReceiptPrintController extends Controller
{
    public function print(Sale $sale)
    {
        try {
            // For Windows shared printer
            $connector = new WindowsPrintConnector("POS-58");

            // Or for Network printer
            // $connector = new NetworkPrintConnector("192.168.0.100", 9100);

            $printer = new Printer($connector);
            $details = ReceiptDetails::first();
            $printer->initialize();
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setEmphasis(true);
            $printer->text($details->company_name . "\n");
            $printer->setEmphasis(false);
            $printer->text($details->address . "\n");
            $formattedPhone = preg_replace('/^(\d{4})(\d{3})(\d{4})$/', '$1 $2 $3', $details->phone_number);
            $printer->text($formattedPhone . "\n");
            $printer->text($details->email . "\n");
            $printer->feed(1);

            $printer->setEmphasis(true);
            $printer->text("UNOFFICIAL RECEIPT\n");
            $printer->setEmphasis(false);
            $printer->feed(1);

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text("Receipt #:   {$sale->reference}\n");
            $printer->text("Date:        " . $sale->created_at->setTimezone(config('app.timezone'))->format('M d, Y') . "\n");
            $printer->text("Time:        " . $sale->created_at->setTimezone(config('app.timezone'))->format('h:i A') . "\n");
            $printer->text("Cashier:     {$sale->user->name}\n");

            if ($sale->member?->name || $sale->customer?->name) {
                $printer->text("Customer:    " . ($sale->member?->name ?? $sale->customer?->name) . "\n");
            }

//            $printer->feed(1);
            $printer->text(str_repeat('-', 32) . "\n");
            $printer->text("Item         Qty  Price   Total\n");
            $printer->text(str_repeat('-', 32) . "\n");

            foreach ($sale->items as $item) {
                $name = $item->product_name;
                $qty = $item->quantity;
                $price = number_format($item->unit_price, 2);
                $total = number_format($item->subtotal, 2);

                $maxNameLength = 12;
                $nameLines = mb_str_split($name, $maxNameLength);

                // First line with qty, price, total
                $printer->text(sprintf("%-12s %3s %6s %7s\n", $nameLines[0], $qty, $price, $total));

                // Remaining lines with wrapped product name only
                for ($i = 1; $i < count($nameLines); $i++) {
                    $printer->text(sprintf("%-12s\n", $nameLines[$i]));
                }
            }

            $printer->text(str_repeat('-', 32) . "\n");

            $printer->text(sprintf("%-20s %11s\n", "Subtotal:", number_format($sale->subtotal, 2)));

            if ($sale->tax > 0) {
                $printer->text(sprintf("%-20s %11s\n", "Tax:", number_format($sale->tax, 2)));
            }

            if ($sale->markup_amount > 0) {
                $percentage = number_format(($sale->markup_amount / max($sale->subtotal, 1)) * 100, 2);
                $label = "Member Markup ({$percentage}%):";
                $printer->text(sprintf("%-20s %11s\n", $label, number_format($sale->markup_amount, 2)));
            }

            // Calculate amount before discount (subtotal + tax + markup)
            $amountBeforeDiscount = $sale->subtotal + $sale->tax + $sale->markup_amount;
            
            // Show amount before discount if there's a discount
            if ($sale->discount > 0) {
                $printer->text(sprintf("%-20s %11s\n", "Amount Before Discount:", number_format($amountBeforeDiscount, 2)));
                $printer->text(sprintf("%-20s %11s\n", "Discount (-):", number_format($sale->discount, 2)));
            }

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->setEmphasis(true);
            $printer->text(sprintf("%-20s %11s\n", "TOTAL:", number_format($sale->total, 2)));
            $printer->setEmphasis(false);
            if ($sale->payment_method === 'Credit') {
                $printer->text(sprintf("%-20s %11s\n", 'Partial Payment' . ":", number_format($sale->payment_amount, 2)));
            } else {
                $printer->text(sprintf("%-20s %11s\n", strtoupper($sale->payment_method) . ":", number_format($sale->payment_amount, 2)));
            }

            $printer->text(sprintf("%-20s %11s\n", "CHANGE:", number_format($sale->change, 2)));
            if ($sale->payment_method === 'Credit') {
                $printer->setEmphasis(true);
                $label = "REMAINING BALANCE:";
                $printer->text(sprintf("%-20s %11s\n", $label, number_format($sale->total - $sale->payment_amount, 2)));
                $printer->setEmphasis(false);
            }

            $printer->feed(2);
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text(config('pos.receipt.footer.thank_you_message') . "\n");
            $printer->text(config('pos.receipt.footer.return_policy') . "\n\n");
            $printer->feed(1);
            $printer->feed(2);
            $printer->feed(3);
            $printer->cut();
            $printer->close();

            return response()->json(['message' => 'Receipt printed successfully.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Printing failed: ' . $e->getMessage()], 500);
        }
    }
}
