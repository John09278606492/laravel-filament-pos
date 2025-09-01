<?php

namespace App\Filament\Pages;

use App\Models\ReceiptDetails;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Ysfkaya\FilamentPhoneInput\Forms\PhoneInput;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    public $company_name;
    public $address;
    public $email;
    public $phone_number;
    public $stock_threshold;
    public $printer_name;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.pages.settings';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $breadcrumb = 'Settings';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('admin');
    }

    public function mount(): void
    {
        if (!auth()->user()->hasRole('admin')) {
            redirect()->to('/loon');
        }

        $details = ReceiptDetails::getDetails();

        $this->company_name = $details->company_name;
        $this->address = $details->address;
        $this->email = $details->email;
        $this->phone_number = $details->phone_number;
        $this->stock_threshold = $details->stock_threshold;
//        $this->printer_name = $details->printer_name;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('company_name')
                ->label('Company Name')
                ->required(),

            Textarea::make('address')
                ->label('Business Address')
                ->required()
                ->columnSpanFull(),

            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required(),

            PhoneInput::make('phone_number')
                ->strictMode()
                ->defaultCountry('philippines'),

            TextInput::make('stock_threshold')
                ->label('Stock Threshold')
                ->numeric()
                ->required(),

//            TextInput::make('printer_name')
//                ->required(),
        ])->columns(2);
    }

    public function save(): void
    {
        if (!auth()->user()->hasRole('admin')) {
            Notification::make()
                ->title('You do not have permission to update details')
                ->danger()
                ->send();
            return;
        }

        ReceiptDetails::setDetails([
            'company_name' => $this->company_name,
            'address' => $this->address,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'stock_threshold' => $this->stock_threshold,
//            'printer_name' => $this->printer_name,
        ]);

        Notification::make()
            ->title('POS settings updated successfully')
            ->success()
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            \Filament\Actions\Action::make('save')
                ->label('Save Changes')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }
}
