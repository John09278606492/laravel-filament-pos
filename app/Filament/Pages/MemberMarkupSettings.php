<?php

namespace App\Filament\Pages;

use App\Models\MemberMarkupSetting;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class MemberMarkupSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationGroup = 'Membership';
    protected static ?string $title = 'Member Markup';
    protected static ?string $slug = 'member-markup';
    protected static ?int $navigationSort = 3;
    protected static string $view = 'filament.pages.member-markup-settings';

    public ?array $data = [];
    public $markup_percentage;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('admin');
    }

    public function mount(): void
    {
        if (!auth()->user()->hasRole('admin')) {
            redirect()->to('/loon');
        }

        $this->markup_percentage = MemberMarkupSetting::getMarkupPercentage();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('markup_percentage')
                    ->label('Markup Percentage')
                    ->helperText('This percentage will be added to the total amount for all member credits')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%')
                    ->required()
                    ->columnSpan(1)
                    ->statePath('markup_percentage'),
            ])
            ->columns(2);
    }

    public function save(): void
    {
        if (!auth()->user()->hasRole('admin')) {
            Notification::make()
                ->title('You do not have permission to update markup settings')
                ->danger()
                ->send();
            return;
        }

        MemberMarkupSetting::setMarkupPercentage($this->markup_percentage);

        Notification::make()
            ->title('Markup percentage updated successfully')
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
