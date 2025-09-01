<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use App\Models\Member;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Forms\Form;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\RawJs;

class EditSale extends EditRecord
{
    protected static string $resource = SaleResource::class;

    public ?array $cart = [];
    public $sale;
    public $customer;
    public $scannedBarcode = '';
    public $member_id = null;
    public $payment_method = null;
    public $payment_amount = 0;
    public $total = 0;
    public $change = 0;

    private $lastScannedBarcode = '';
    private $lastScannedTime = 0;
    private const SCAN_COOLDOWN = 2;
    private $modalOpen = false;

    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl('index');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Customer & Payment Details')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('member_id')
                                    ->label('Customer')
                                    ->options(
                                        ['walk-in' => 'Walk-in Customer'] + Member::query()->pluck('name', 'id')->toArray()
                                    )
                                    ->disabled()
                                    ->dehydrated()
                                    ->required()
                                    ->reactive()
                                    ->extraInputAttributes(['class' => 'bg-gray-100 font-semibold']),

                                Select::make('payment_method')
                                    ->options(function (callable $get) {
                                        $allMethods = config('pos.payment_methods');
                                        if ($get('member_id') === 'walk-in') {
                                            return collect($allMethods)->except('Credit')->toArray();
                                        }
                                        return $allMethods;
                                    })
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        // Auto-set status depending on selected payment method
                                        $status = $state === 'Credit' ? 'credit' : 'completed';
                                        $set('status', $status);
                                    }),
                            ]),

                        TextInput::make('status')
                            ->required()
                            ->readOnly()
                            ->reactive()
                            ->extraInputAttributes(['class' => 'font-semibold']),
                    ])
                    ->collapsible()
                    ->persistCollapsed(),

                Section::make('Payment Information')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('total')
                                    ->label('Total Amount Due')
                                    ->prefix('₱')
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->numeric()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, $get, $set) {
                                        $paymentAmount = (float) str_replace(',', '', $get('payment_amount'));
                                        $total = (float) str_replace(',', '', $state);
                                        $set('change', max(0, $paymentAmount - $total));
                                    })
                                    ->dehydrateStateUsing(fn ($state) => (float) str_replace(',', '', $state))
                                    ->rules(fn (callable $get) => $get('payment_method') === 'Credit'
                                        ? ['nullable']
                                        : ['required', 'numeric', 'min:0'])
                                    ->readOnly()
                                    ->extraInputAttributes(['class' => 'font-bold text-lg']),

                                TextInput::make('payment_amount')
                                    ->label('Total Paid So Far')
                                    ->prefix('₱')
                                    ->readOnly()
                                    ->numeric()
                                    ->extraInputAttributes(['class' => 'font-semibold text-green-600']),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('running_balance')
                                    ->label('Running Balance')
                                    ->prefix('₱')
                                    ->readOnly()
                                    ->numeric()
                                    ->reactive()
                                    ->afterStateHydrated(function (callable $get, callable $set) {
                                        $total = (float) ($get('total') ?? 0);
                                        $paid = (float) ($get('payment_amount') ?? 0);
                                        $newPayment = (float) ($get('new_payment_amount') ?? 0);
                                        // Running balance = total - (existing paid + new payment)
                                        $runningBalance = max(0, $total - ($paid + $newPayment));
                                        $set('running_balance', $runningBalance);
                                    })
                                    ->afterStateUpdated(function (callable $get, callable $set) {
                                        $total = (float) ($get('total') ?? 0);
                                        $paid = (float) ($get('payment_amount') ?? 0);
                                        $newPayment = (float) ($get('new_payment_amount') ?? 0);
                                        // Running balance = total - (existing paid + new payment)
                                        $runningBalance = max(0, $total - ($paid + $newPayment));
                                        $set('running_balance', $runningBalance);
                                    })
                                    ->extraInputAttributes(['class' => 'font-semibold text-red-600']),

                                TextInput::make('change')
                                    ->label('Change')
                                    ->prefix('₱')
                                    ->readOnly()
                                    ->numeric()
                                    ->extraInputAttributes(['class' => 'font-semibold text-blue-600']),
                            ]),
                    ])
                    ->columns(1),

                Section::make('Make Payment')
                    ->schema([
                        TextInput::make('new_payment_amount')
                            ->label('💰 Payment This Time')
                            ->prefix('₱')
                            ->placeholder('Enter payment amount...')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->live(debounce: 500) // Add debouncing to prevent rapid updates
                            ->dehydrateStateUsing(fn ($state) => (float) str_replace(',', '', $state ?? 0))
                            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                // Skip if state is empty or not numeric
                                if (empty($state) || !is_numeric($state)) {
                                    return;
                                }
                                
                                $newPayment = (float) $state;
                                $total = (float) str_replace(',', '', $get('total') ?? 0);
                                $existingPaid = (float) str_replace(',', '', $get('payment_amount') ?? 0);

                                // Calculate total payments (existing + new)
                                $totalPaid = $existingPaid + $newPayment;
                                
                                // Calculate change (only if total payments exceed total amount)
                                $change = max(0, $totalPaid - $total);
                                
                                // Calculate running balance (remaining amount to pay)
                                $runningBalance = max(0, $total - $totalPaid);

                                // Update fields
                                $set('change', $change);
                                $set('running_balance', $runningBalance);

                                // Update status based on total payments
                                if ($totalPaid >= $total) {
                                    $set('status', 'completed');
                                    if ($get('payment_method') === 'Credit') {
                                        $set('payment_method', 'Cash');
                                    }
                                } else {
                                    $set('status', 'credit');
                                    $set('payment_method', 'Credit');
                                }
                            })
                            ->rules(function (callable $get) {
                                $paymentMethod = $get('payment_method');
                                $newPayment = (float) ($get('new_payment_amount') ?? 0);
                                $existingPaid = (float) str_replace(',', '', $get('payment_amount') ?? 0);
                                $total = (float) str_replace(',', '', $get('total'));

                                if ($paymentMethod === 'Credit') {
                                    return ['nullable', 'numeric', 'gt:0'];
                                }

                                // Walk-in (non-credit) must pay full remaining balance
                                $remaining = $total - $existingPaid;
                                return ['required', 'numeric', 'min:' . max(0, $remaining)];
                            })
                            ->helperText(fn (callable $get) => 
                                'Remaining balance: ₱' . number_format((float) str_replace(',', '', $get('running_balance') ?? 0), 2)
                            )
                            ->extraInputAttributes([
                                'class' => 'text-xl font-bold',
                                'style' => 'font-size: 1.25rem; padding: 12px;'
                            ]),
                    ])
                    ->description('Enter the amount being paid in this transaction')
                    ->icon('heroicon-o-credit-card'),
            ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $newPayment = (float) ($data['new_payment_amount'] ?? 0);
        $total = (float) ($data['total'] ?? 0);
        $existingPaid = (float) ($this->record->payment_amount ?? 0);

        // Calculate total payments (existing + new payment this time)
        $totalPaid = $existingPaid + $newPayment;
        
        // Update payment_amount to reflect total paid so far
        $data['payment_amount'] = $totalPaid;

        // Update status based on total payments vs total amount
        if ($totalPaid >= $total) {
            $data['status'] = 'completed';
            if ($data['payment_method'] === 'Credit') {
                $data['payment_method'] = 'Cash';
            }
        } else {
            $data['status'] = 'credit';
            $data['payment_method'] = 'Credit';
        }

        // Remove the temporary field
        unset($data['new_payment_amount']);

        return $data;
    }

    protected function resolveRecord(string|int $key): \Illuminate\Database\Eloquent\Model
    {
        $sale = \App\Models\Sale::with(['customer', 'member'])->findOrFail($key);
        $sale->autoApplyMonthlyChargeIfDue();
        return $sale;
    }
}
