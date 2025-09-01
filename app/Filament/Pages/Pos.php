<?php

namespace App\Filament\Pages;

use App\Models\Customer;
use App\Models\Member;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Unit;
use DefStudio\SearchableInput\DTO\SearchResult;
use DefStudio\SearchableInput\Forms\Components\SearchableInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\RawJs;
use Illuminate\Support\Str;
use Livewire\Attributes\On;

class Pos extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'mdi-point-of-sale';

    protected static ?string $navigationLabel = 'POS Terminal';

    protected static string $view = 'filament.pages.pos';

    protected static ?string $slug = 'pos-terminal';

    protected static ?string $title = '';

    protected static ?int $navigationSort = 1;

    public ?array $cart = [];

    public $sale;

    public $customer;

    public $scannedBarcode = '';

    public $member_id = null;

    public $payment_method = null;

    public $payment_amount = 0;

    public $total = 0;

    public $manual_discount = 0;

    private $lastScannedBarcode = '';

    private $lastScannedTime = 0;

    private const SCAN_COOLDOWN = 2;

    private $modalOpen = false;

    public ?string $productName = '';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('cashier') && ! auth()->user()->hasRole('admin');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getViewData(): array
    {
        return [
            'pageTitle' => 'POS Terminal',
        ];
    }

    public function mount(): void
    {
        if (! auth()->user()->hasRole('cashier')) {
            redirect()->to('/loon');
        }

        $this->cart = session('cart', []);

        $this->cart = collect($this->cart)->map(function ($item) {
            if (! isset($item['unique_id'])) {
                $item['unique_id'] = (string) Str::uuid();
            }

            return $item;
        })->toArray();

        session(['cart' => $this->cart]);

        $this->calculateTotal();
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                SearchableInput::make('name')
                    ->label('Product Name')
                    ->placeholder('Search product name')
                    ->statePath('productName')
                    ->searchUsing(function(string $search){

                        return Product::query()
                            ->where('name', 'like', "%$search%")
                            ->limit(15)
                            ->chunkMap(fn(Product $product) => SearchResult::make($product->name, "[$product->barcode] $product->name")
                                ->withData('id', $product->id)
                                ->withData('barcode', $product->barcode)
                            )
                            ->toArray();

                })
                    ->onItemSelected(function(SearchResult $item, $state) {
                        $barcode = $item->get('barcode');
                        $this->handleBarcode($barcode);
                        $this->productName = '';
                    }),

                Select::make('member_id')
                    ->label('Customer')
                    ->options(
                        ['walk-in' => 'Walk-in Customer'] + Member::query()->pluck('name', 'id')->toArray()
                    )
                    ->searchable()
                    ->placeholder('Choose a Customer')
                    ->required()
                    ->afterStateUpdated(function () {
                        $this->calculateTotal();
                    })
                    ->extraAttributes(['class' => 'mb-0'])
                    ->reactive(),

                Select::make('payment_method')
                    ->options(function (callable $get) {
                        $allMethods = config('pos.payment_methods');

                        // If walk-in, exclude 'credit'
                        if ($get('member_id') === 'walk-in') {
                            return collect($allMethods)->except('Credit')->toArray();
                        }

                        return $allMethods;
                    })
                    ->afterStateUpdated(function () {
                        $this->calculateTotal();
                    })
                    ->extraAttributes(['class' => 'mb-0'])
                    ->required()
                    ->reactive(),

                TextInput::make('payment_amount')
                    ->label('Amount')
                    ->prefix('₱')
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(',')
                    ->numeric()
                    ->reactive()
                    ->extraAttributes(['class' => 'mb-0'])
                    ->dehydrateStateUsing(function ($state) {
                        return (float) str_replace(',', '', $state);
                    })
                    ->afterStateUpdated(function () {
                        $this->calculateChange();
                    })
                    ->rules(function (callable $get) {
                        $paymentMethod = $get('payment_method');

                        if ($paymentMethod === 'Credit') {
                            return ['required', 'numeric', 'min:0.01'];
                        }

                        return ['required', 'numeric', 'min:' . $this->total];
                    })
                    ->disabled(fn (callable $get) => false),

                TextInput::make('manual_discount')
                    ->label('Discount')
                    ->prefix('₱')
                    ->numeric()
                    ->default(0)
                    ->reactive()
//                    ->visible(fn (callable $get) => $get('member_id') !== 'walk-in')
                    ->afterStateUpdated(function () {
                        $this->calculateTotal();
                    }),
            ])
            ->columns(1);
    }

    #[On('handleBarcode')]
    public function handleBarcode($barcode)
    {
        $currentTime = time();

        $this->modalOpen = true;

        $processedBarcodes = session('processed_barcodes', []);

//        if (isset($processedBarcodes[$barcode])) {
//            $lastProcessed = $processedBarcodes[$barcode];
//            $timeDiff = $currentTime - $lastProcessed;
//
//            if ($timeDiff < 10) {
//                $this->dispatch('scan-complete', [
//                    'success' => false,
//                    'message' => 'Already processed this barcode',
//                    'keep_scanner_open' => true,
//                    'keep_modal_open' => true,
//                ]);
//
//                return;
//            }
//        }

        $processedBarcodes[$barcode] = $currentTime;
        session(['processed_barcodes' => $processedBarcodes]);

        $this->lastScannedBarcode = $barcode;
        $this->lastScannedTime = $currentTime;

        $product = (new Product)->newQuery()
            ->where('barcode', $barcode)
            ->first();

        if (! $product) {
            Notification::make()
                ->title('Product not found')
                ->danger()
                ->send();

            $this->dispatch('scan-complete', [
                'success' => false,
                'message' => 'Product not found',
                'keep_scanner_open' => true,
                'keep_modal_open' => true,
            ]);

            return;
        }

        $this->addToCartOnce($product);

        $this->dispatch('scan-complete', [
            'success' => true,
            'message' => 'Product added to cart',
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->selling_price,
            ],
            'keep_scanner_open' => true,
            'keep_modal_open' => true,
        ]);
    }

    public function addToCartOnce($product)
    {
        $uniqueId = (string) Str::uuid();

        $cartItem = collect($this->cart)->first(function ($item) use ($product) {
            return $item['id'] === $product->id;
        });

        if ($cartItem) {
            $newQuantity = $cartItem['quantity'] + 1;

            if ($newQuantity > $product->stock) {
                Notification::make()
                    ->title("Cannot add more: Only {$product->stock} in stock for {$product->name}.")
                    ->warning()
                    ->send();

                return;
            }

            $this->cart = collect($this->cart)
                ->map(function ($item) use ($product) {
                    if ($item['id'] === $product->id) {
                        $item['quantity'] += 1;
                        $item['subtotal'] = $item['price'] * $item['quantity'];
                    }
                    return $item;
                })
                ->toArray();
        } else {
            if ($product->stock < 1) {
                Notification::make()
                    ->title("Product '{$product->name}' is out of stock.")
                    ->warning()
                    ->send();

                return;
            }

            $this->cart[] = [
                'unique_id' => $uniqueId,
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->selling_price,
                'quantity' => 1,
                'subtotal' => $product->selling_price,
            ];
        }

        $this->calculateTotal();
        session(['cart' => $this->cart]);

        $this->modalOpen = true;

        $this->dispatch('cart-updated', [
            'cart_count' => count($this->cart),
            'total' => $this->total,
            'keep_scanner_open' => true,
            'keep_modal_open' => true,
        ]);
    }


//    public function addToCartOnce($product)
//    {
//        $uniqueId = (string) Str::uuid();
//
//        $cartItem = collect($this->cart)->first(function ($item) use ($product) {
//            return $item['id'] === $product->id;
//        });
//
//        if ($cartItem) {
//            $this->cart = collect($this->cart)
//                ->map(function ($item) use ($product) {
//                    if ($item['id'] === $product->id) {
//                        $item['quantity'] += 1;
//                        $item['subtotal'] = $item['price'] * $item['quantity'];
//                    }
//
//                    return $item;
//                })
//                ->toArray();
//        } else {
//            $this->cart[] = [
//                'unique_id' => $uniqueId,
//                'id' => $product->id,
//                'name' => $product->name,
//                'price' => $product->selling_price,
//                'quantity' => 1,
//                'subtotal' => $product->selling_price,
//            ];
//        }
//
//        $this->calculateTotal();
//        session(['cart' => $this->cart]);
//
//        $this->modalOpen = true;
//
////        Notification::make()
////            ->title('Product added to cart')
////            ->success()
////            ->send();
//
//        $this->dispatch('cart-updated', [
//            'cart_count' => count($this->cart),
//            'total' => $this->total,
//            'keep_scanner_open' => true,
//            'keep_modal_open' => true,
//        ]);
//    }

    public function addToCart($product)
    {
        $uniqueId = (string) Str::uuid();

        $cartItemKey = collect($this->cart)->search(function ($item) use ($product) {
            return $item['id'] === $product->id;
        });

        if ($cartItemKey !== false) {
            $cartItem = $this->cart[$cartItemKey];

            // Check if current quantity is already at or exceeds stock
            if ($cartItem['quantity'] >= $product->stock) {
                Notification::make()
                    ->title('Cannot add more. Stock limit reached.')
                    ->warning()
                    ->send();
                return;
            }

            $this->incrementQuantity($product->id);
        } else {
            // Ensure initial quantity doesn't exceed stock
            if ($product->stock < 1) {
                Notification::make()
                    ->title('Product is out of stock')
                    ->danger()
                    ->send();
                return;
            }

            $this->cart[] = [
                'unique_id' => $uniqueId,
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->selling_price,
                'quantity' => 1,
                'subtotal' => $product->selling_price,
            ];
        }

        $this->calculateTotal();
        session(['cart' => $this->cart]);

        $this->dispatch('cart-updated', [
            'cart_count' => count($this->cart),
            'total' => $this->total,
            'keep_scanner_open' => true,
        ]);

        Notification::make()
            ->title('Product added to cart')
            ->success()
            ->send();
    }


//    public function addToCart($product)
//    {
//        $uniqueId = (string) Str::uuid();
//
//        $cartItem = collect($this->cart)->first(function ($item) use ($product) {
//            return $item['id'] === $product->id;
//        });
//
//        if ($cartItem) {
//            $this->incrementQuantity($product->id);
//        } else {
//            $this->cart[] = [
//                'unique_id' => $uniqueId,
//                'id' => $product->id,
//                'name' => $product->name,
//                'price' => $product->selling_price,
//                'quantity' => 1,
//                'subtotal' => $product->selling_price,
//            ];
//        }
//
//        $this->calculateTotal();
//        session(['cart' => $this->cart]);
//
//        $this->dispatch('cart-updated', [
//            'cart_count' => count($this->cart),
//            'total' => $this->total,
//            'keep_scanner_open' => true,
//        ]);
//
//        Notification::make()
//            ->title('Product added to cart')
//            ->success()
//            ->send();
//    }

    public function incrementQuantity($uniqueIdOrProductId)
    {
        $this->updateCartItemQuantity($uniqueIdOrProductId, 1);
    }

    public function decrementQuantity($uniqueIdOrProductId)
    {
        $this->updateCartItemQuantity($uniqueIdOrProductId, -1);
    }

    public function removeFromCart($uniqueIdOrProductId)
    {
        $this->cart = collect($this->cart)
            ->filter(function ($item) use ($uniqueIdOrProductId) {
                return $item['unique_id'] !== $uniqueIdOrProductId && $item['id'] !== $uniqueIdOrProductId;
            })
            ->values()
            ->toArray();

        $this->calculateTotal();
        session(['cart' => $this->cart]);

        $this->dispatch('cart-updated', [
            'cart_count' => count($this->cart),
            'total' => $this->total,
            'keep_scanner_open' => false,
        ]);

        Notification::make()
            ->title('Product removed from cart')
            ->success()
            ->send();
    }

    public function setCartItemQuantity($uniqueIdOrProductId, $quantity)
    {
        if ($quantity === '' || $quantity === null || !is_numeric($quantity)) {
            return;
        }

        $quantity = round(floatval($quantity), 2);

        $this->cart = collect($this->cart)
            ->map(function ($item) use ($uniqueIdOrProductId, $quantity) {
                if ($item['unique_id'] === $uniqueIdOrProductId || $item['id'] === $uniqueIdOrProductId) {
                    $product = Product::find($item['id']);
                    if (!$product) {
                        return $item;
                    }

                    // Clamp quantity between 1 and product stock
                    $clampedQuantity = min($quantity, $product->stock);

                    // If requested quantity is above stock, show warning
                    if ($quantity > $product->stock) {
                        Notification::make()
                            ->title("Cannot add more: Only {$product->stock} in stock for {$product->name}.")
                            ->warning()
                            ->send();
                    }

                    return [
                        ...$item,
                        'quantity' => $clampedQuantity,
                        'subtotal' => $item['price'] * $clampedQuantity,
                    ];
                }

                return $item;
            })
            ->filter()
            ->values()
            ->toArray();

        $this->calculateTotal();
        session(['cart' => $this->cart]);

        $this->dispatch('cart-updated', [
            'cart_count' => count($this->cart),
            'total' => $this->total,
            'keep_scanner_open' => true,
        ]);
    }


    private function updateCartItemQuantity($uniqueIdOrProductId, $change)
    {
        $this->cart = collect($this->cart)
            ->map(function ($item) use ($uniqueIdOrProductId, $change) {
                if ($item['unique_id'] === $uniqueIdOrProductId || $item['id'] === $uniqueIdOrProductId) {
                    // Fetch latest product stock
                    $product = Product::find($item['id']);
                    if (!$product) {
                        return $item;
                    }

                    $newQuantity = $item['quantity'] + $change;

                    // Prevent quantity from dropping below 1 or exceeding stock
                    if ($newQuantity < 1 || $newQuantity > $product->stock) {
                        // Optional: Show stock warning only when exceeding
                        if ($newQuantity > $product->stock) {
                            Notification::make()
                                ->title("Cannot add more: Only {$product->stock} in stock for {$product->name}.")
                                ->warning()
                                ->send();
                        }

                        return $item;
                    }

                    return [
                        ...$item,
                        'quantity' => $newQuantity,
                        'subtotal' => $item['price'] * $newQuantity,
                    ];
                }

                return $item;
            })
            ->filter()
            ->values()
            ->toArray();

        $this->calculateTotal();
        session(['cart' => $this->cart]);

        $this->dispatch('cart-updated', [
            'cart_count' => count($this->cart),
            'total' => $this->total,
            'keep_scanner_open' => true,
        ]);
    }


//    private function updateCartItemQuantity($uniqueIdOrProductId, $change)
//    {
//        $this->cart = collect($this->cart)
//            ->map(function ($item) use ($uniqueIdOrProductId, $change) {
//                if ($item['unique_id'] === $uniqueIdOrProductId || $item['id'] === $uniqueIdOrProductId) {
//                    $newQuantity = $item['quantity'] + $change;
//                    if ($newQuantity > 0) {
//                        return [
//                            ...$item,
//                            'quantity' => $newQuantity,
//                            'subtotal' => $item['price'] * $newQuantity,
//                        ];
//                    }
//
//                    return null;
//                }
//
//                return $item;
//            })
//            ->filter()
//            ->values()
//            ->toArray();
//
//        $this->calculateTotal();
//        session(['cart' => $this->cart]);
//
//        $this->dispatch('cart-updated', [
//            'cart_count' => count($this->cart),
//            'total' => $this->total,
//            'keep_scanner_open' => true,
//        ]);
//    }

    private function calculateTotal()
    {
        $subtotal = collect($this->cart)->sum(function ($item) {
            return (float) $item['subtotal'];
        });

        // Apply markup for member purchases
        if ($this->payment_method === 'Credit' && $this->member_id !== 'walk-in') {
            $markupPercentage = (float) \App\Models\MemberMarkupSetting::getMarkupPercentage();
            $markupAmount = $subtotal * ($markupPercentage / 100);
            $total = $subtotal + $markupAmount;
        } else {
            $total = $subtotal;
        }

        // Apply manual discount for members
//        if ($this->member_id !== 'walk-in' && $this->manual_discount > 0) {
//            $total -= $this->manual_discount;
//        }

        $total -= (float) ($this->manual_discount);

        $this->total = max(0, $total);
    }

    private function calculateChange()
    {
        return max(0, (float) str_replace(',', '', $this->payment_amount) - $this->total);
    }

    public function checkout()
    {
        $this->validate([
            'member_id' => 'required',
            'payment_method' => 'required',
            'payment_amount' => $this->payment_method === 'Credit'
                ? 'nullable'
                : 'required|numeric|min:' . $this->total,
        ]);

        $discount = (float) ($this->manual_discount);

        if ($this->member_id === 'walk-in') {
            $customer = Customer::createDefault();
            $sale = Sale::create([
                'reference' => Sale::generateReference(),
                'customer_id' => $customer->id,
                'member_id' => null,
                'user_id' => auth()->id(),
                'payment_method' => $this->payment_method,
                'payment_amount' => (float) str_replace(',', '', $this->payment_amount),
                'subtotal' => $this->total,
                'tax' => 0,
                'discount' => $discount,
                'total' => $this->total,
                'change' => $this->calculateChange(),
                'status' => 'completed',
            ]);
        } else {
            $customer = Member::find($this->member_id);
            $customerMember = Customer::where('member_id', $this->member_id)->first();

            if (! $customerMember) {
                $customerMember = Customer::createDefaultMember($this->member_id);
            }

            $subtotal = collect($this->cart)->sum('subtotal');
            $markupPercentage = \App\Models\MemberMarkupSetting::getMarkupPercentage();
            $markupAmount = $subtotal * ($markupPercentage / 100);

            if ($this->payment_method === 'Credit') {
                $sale = Sale::create([
                    'reference' => Sale::generateReference(),
                    'customer_id' => $customerMember->id,
                    'member_id' => $this->member_id,
                    'user_id' => auth()->id(),
                    'payment_method' => $this->payment_method,
                    'payment_amount' => (float) str_replace(',', '', $this->payment_amount),
                    'subtotal' => $subtotal,
                    'tax' => 0,
                    'discount' => $discount,
                    'markup_amount' => $markupAmount,
                    'total' => $this->total,
                    'change' => 0,
                    'status' => 'credit',
                ]);
            } else {
                $sale = Sale::create([
                    'reference' => Sale::generateReference(),
                    'customer_id' => $customerMember->id,
                    'member_id' => $this->member_id,
                    'user_id' => auth()->id(),
                    'payment_method' => $this->payment_method,
                    'payment_amount' => (float) str_replace(',', '', $this->payment_amount),
                    'subtotal' => $subtotal,
                    'tax' => 0,
                    'discount' => $discount,
                    'markup_amount' => 0,
                    'total' => $this->total,
                    'change' => $this->calculateChange(),
                    'status' => 'completed',
                ]);
            }
        }

        foreach ($this->cart as $item) {
            $product = Product::find($item['id']);

            if ($product) {
                // Get latest purchase unit price
                $purchasePrice = $product->purchaseOrderItems()->latest('created_at')->value('unit_price') ?? 0;

                // Calculate gross profit = (selling price - purchase price) * quantity
                $grossProfit = ($item['price'] - $purchasePrice) * $item['quantity'];

                $sale->items()->create([
                    'product_id'    => $item['id'],
                    'product_name'  => $item['name'],
                    'quantity'      => $item['quantity'],
                    'unit_price'    => $item['price'],  // selling price
                    'subtotal'      => $item['subtotal'],
                    'gross_profit'  => $grossProfit,
                ]);

                $product->decrement('stock', $item['quantity']);
            }
        }

//        foreach ($this->cart as $item) {
//            $sale->items()->create([
//                'product_id' => $item['id'],
//                'product_name' => $item['name'],
//                'quantity' => $item['quantity'],
//                'unit_price' => $item['price'],
//                'subtotal' => $item['subtotal'],
//            ]);
//
//            $product = (new Product)->newQuery()->find($item['id']);
//            if ($product) {
//                $product->decrement('stock', $item['quantity']);
//            }
//        }

        Notification::make()
            ->title('Sale completed successfully!')
            ->body("Customer: {$customer->name}")
            ->success()
            ->send();

        $this->cart = [];
        session()->forget('cart');
        $this->reset(['payment_method', 'payment_amount', 'total', 'member_id']);

        try {
            // Call the print controller method directly
            app(\App\Http\Controllers\ReceiptPrintController::class)->print($sale);
        } catch (\Exception $e) {
            return back()->with('error', 'Printing failed: ' . $e->getMessage());
        }

        return back()->with('success', 'Receipt printed successfully.');

    }

    public function clearCart()
    {
        $this->cart = [];
        session()->forget('cart');
        $this->total = 0;

        session()->forget('processed_barcodes');

        Notification::make()
            ->title('Cart cleared')
            ->success()
            ->send();
    }

    public function searchBarcode()
    {
        if (! empty($this->scannedBarcode)) {
            $this->handleBarcode($this->scannedBarcode);
            $this->scannedBarcode = '';
        }
    }

    protected function getScripts(): array
    {
        return [
            'https://cdn.jsdelivr.net/npm/quagga@0.12.1/dist/quagga.min.js',
        ];
    }

    #[On('modalClosed')]
    public function handleModalClosed($data = [])
    {
        $this->modalOpen = false;

        session()->forget('temp_scan_session');

        if (empty($data['userClosed'])) {
            $this->dispatch('checkScanningState');
        }
    }

    #[On('fixModalClose')]
    public function fixModalClose()
    {
        if ($this->modalOpen) {
            $this->dispatch('forceReopenModal');
        } else {
            $this->dispatch('ensureModalClosed');
        }
    }

    public function updatedMemberId()
    {
        $this->calculateTotal();
    }

    // Helper to get member total before discount
    public function calculateMemberTotalBeforeDiscount()
    {
        $subtotal = collect($this->cart)->sum(function ($item) {
            return (float) $item['subtotal'];
        });

        if ($this->payment_method === 'Credit' && $this->member_id !== 'walk-in') {
            $markupPercentage = (float) \App\Models\MemberMarkupSetting::getMarkupPercentage();
            $markupAmount = $subtotal * ($markupPercentage / 100);
            return $subtotal + $markupAmount;
        }
        return $subtotal;
    }

    // Add this method to enable round down from Blade
    public function roundDown()
    {
        $currentTotal = $this->calculateMemberTotalBeforeDiscount();
        $rounded = floor($currentTotal);
        $discount = $currentTotal - $rounded;
        $discount = $discount > 0 ? round($discount, 2) : 0;
        $this->manual_discount = $discount;
        $this->form->fill(['manual_discount' => number_format($this->manual_discount, 2, '.', '')]);
        $this->calculateTotal();
    }

    // Helper methods for the POS display breakdown
    public function getSubtotal()
    {
        $subtotal = collect($this->cart)->sum(function ($item) {
            return (float) ($item['subtotal'] ?? 0);
        });
        return (float) $subtotal;
    }

    public function getTotalDiscount()
    {
        $discount = $this->manual_discount ?? 0;
        // Handle case where manual_discount might be a string from form input
        if (is_string($discount)) {
            $discount = str_replace(',', '', $discount);
        }
        return (float) $discount;
    }

    public function getTotalTax()
    {
        // Currently no tax implementation, but method available for future use
        return (float) 0;
    }

    public function getMarkupAmount()
    {
        if ($this->payment_method === 'Credit' && $this->member_id !== 'walk-in') {
            $subtotal = $this->getSubtotal();
            $markupPercentage = (float) (\App\Models\MemberMarkupSetting::getMarkupPercentage() ?? 0);
            return (float) ($subtotal * ($markupPercentage / 100));
        }
        return (float) 0;
    }

    // Helper method for safe number formatting
    public function formatCurrency($value)
    {
        // Handle string values with commas
        if (is_string($value)) {
            $value = str_replace(',', '', $value);
        }
        
        // Convert to float and format
        $floatValue = (float) ($value ?? 0);
        return number_format($floatValue, 2);
    }
}
