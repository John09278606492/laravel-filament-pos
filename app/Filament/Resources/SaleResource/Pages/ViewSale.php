<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use App\Http\Controllers\ReceiptPrintController;
use App\Models\Sale;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewSale extends ViewRecord
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('print')
//                ->icon('heroicon-m-printer')
//                ->url(fn () => route('sales.print', $this->record))
//                ->openUrlInNewTab(),
                ->icon('heroicon-m-printer')
                ->action(function (Sale $record) {
                    try {
                        app(ReceiptPrintController::class)->print($record);
                    } catch (\Exception $e) {
                        return back()->with('error', 'Printing failed: ' . $e->getMessage());
                    }

                    \Filament\Notifications\Notification::make()
                        ->title('Receipt printed')
                        ->body('Receipt printed successfully.')
                        ->success()
                        ->send();

                    return back()->with('success', 'Receipt printed successfully.');
                })
                ->requiresConfirmation()
                ->color('primary'),
        ];
    }

    protected function resolveRecord(string|int $key): \Illuminate\Database\Eloquent\Model
    {
        $sale = Sale::with(['customer', 'member'])->findOrFail($key);
        $sale->autoApplyMonthlyChargeIfDue();
        return $sale;
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Sale Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('reference'),
                        Infolists\Components\TextEntry::make('customer_display')
                            ->label('Customer')
                            ->getStateUsing(function () {
                                $record = $this->getRecord();

                                if ($record->member_id) {
                                    return optional($record->member)->name ?? 'Member';
                                }

                                if ($record->customer_id) {
                                    return optional($record->customer)->name ?? 'Customer';
                                }

                                return 'Walk-in';
                            }),
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('Cashier'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Date')
                            ->dateTime('M j, Y : g:i A'),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('Items')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('product_name'),
                                Infolists\Components\TextEntry::make('quantity'),
                                Infolists\Components\TextEntry::make('unit_price')
                                    ->money('PHP'),
                                Infolists\Components\TextEntry::make('subtotal')
                                    ->money('PHP')
                            ])
                            ->columns(4),
                    ]),

                Infolists\Components\Section::make('Payment Information')
                    ->schema([
                        Infolists\Components\Grid::make(4)
                            ->schema([
                                Infolists\Components\TextEntry::make('subtotal')->money('PHP'),
                                Infolists\Components\TextEntry::make('tax')->money('PHP'),
                                Infolists\Components\TextEntry::make('discount')->money('PHP'),
                                Infolists\Components\TextEntry::make('markup_amount')
                                    ->label('Credit Markup')
                                    ->visible(fn ($record) => $record->member_id !== null)
                                    ->getStateUsing(function ($record) {
                                        if ($record->markup_amount > 0 && $record->subtotal > 0 && $record->member_id !== null) {
                                            $percent = round(($record->markup_amount / $record->subtotal) * 100, 2);
                                            return '₱' . number_format($record->markup_amount, 2) . ' (' . $percent . '%)';
                                        }
                                        return null;
                                    }),
                            ]),
                        Infolists\Components\TextEntry::make('divider')
                            ->state('<hr>')
                            ->html()
                            ->label(false),
                        Infolists\Components\Grid::make(5)
                            ->schema([
                                Infolists\Components\TextEntry::make('total')->money('PHP')->weight('bold'),
                                Infolists\Components\TextEntry::make('payment_method')->label('Payment Method'),
                                Infolists\Components\TextEntry::make('payment_amount')->label('Payment Amount')->money('PHP'),
                                Infolists\Components\TextEntry::make('change')->money('PHP'),
                                Infolists\Components\TextEntry::make('status')->badge(),
                            ]),
                        Infolists\Components\Section::make('Credit Information')
                            ->schema([
                                Infolists\Components\TextEntry::make('monthly_charge')
                                    ->money('PHP')
                                    ->visible(fn ($record) => $record && $record->payment_method === 'Credit' && $record->status === 'credit'),
                                Infolists\Components\TextEntry::make('last_charge_date')
                                    ->dateTime('M d, Y - h:i a')
                                    ->visible(fn ($record) => $record && $record->payment_method === 'Credit' && $record->status === 'credit'),
                            ])
                            ->visible(fn ($record) => $record && $record->payment_method === 'Credit' && $record->status === 'credit'),
                    ]),
            ]);
    }
}
