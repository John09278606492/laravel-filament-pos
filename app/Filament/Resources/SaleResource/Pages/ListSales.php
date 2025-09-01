<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Tab;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\Action;
use App\Models\Sale;
use App\Exports\CustomExcelExport;
use App\Exports\YearlyExcelExport;
use App\Exports\MonthlyExcelExport;
use App\Exports\CustomDateRangeExcelExport;
use Maatwebsite\Excel\Facades\Excel;

class ListSales extends ListRecords
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Monthly Report (PDF or Excel Export)
            Action::make('exportMonthly')
                ->label('Export Monthly Report')
                ->icon('heroicon-o-document-chart-bar')
                ->color('success')
                ->modalHeading('Export Monthly Sales Report')
                ->modalDescription('Select a month and year to export the report.')
                ->modalSubmitActionLabel('Export')
                ->form([
                    \Filament\Forms\Components\Grid::make()
                        ->schema([
                            \Filament\Forms\Components\Select::make('month')
                                ->label('Month')
                                ->options([
                                    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                                ])
                                ->default(now()->month)
                                ->required(),
                            \Filament\Forms\Components\Select::make('year')
                                ->label('Year')
                                ->options(function () {
                                    $years = [];
                                    $currentYear = now()->year;
                                    for ($i = $currentYear; $i >= $currentYear - 5; $i--) {
                                        $years[$i] = $i;
                                    }
                                    return $years;
                                })
                                ->default(now()->year)
                                ->required(),
                            \Filament\Forms\Components\Select::make('format')
                                ->label('Format')
                                ->options([
                                    'pdf' => 'PDF',
                                    'excel' => 'Excel',
                                ])
                                ->default('pdf')
                                ->required(),
                        ])
                        ->columns(3),
                ])
                ->action(function (array $data) {
                    if ($data['format'] === 'excel') {
                        $monthName = date('F', mktime(0, 0, 0, $data['month'], 1));
                        $filename = "monthly-sales-report-{$monthName}-{$data['year']}.xlsx";

                        return Excel::download(
                            new MonthlyExcelExport($data['month'], $data['year']),
                            $filename
                        );
                    }

                    // PDF Export
                    $params = [
                        'month' => $data['month'],
                        'year' => $data['year'],
                        'format' => 'pdf',
                    ];
                    return redirect()->to(route('sales.reports.monthly', $params));
                }),

            // Yearly Report (PDF or Excel Export)
            Action::make('exportYearly')
                ->label('Export Yearly Report')
                ->icon('heroicon-o-document-chart-bar')
                ->color('primary')
                ->modalHeading('Export Yearly Sales Report')
                ->modalDescription('Select a year to export the report.')
                ->modalSubmitActionLabel('Export')
                ->form([
                    \Filament\Forms\Components\Grid::make()
                        ->schema([
                            \Filament\Forms\Components\Select::make('year')
                                ->label('Year')
                                ->options(function () {
                                    $years = [];
                                    $currentYear = now()->year;
                                    for ($i = $currentYear; $i >= $currentYear - 5; $i--) {
                                        $years[$i] = $i;
                                    }
                                    return $years;
                                })
                                ->default(now()->year)
                                ->required(),
                            \Filament\Forms\Components\Select::make('format')
                                ->label('Format')
                                ->options([
                                    'pdf' => 'PDF',
                                    'excel' => 'Excel',
                                ])
                                ->default('pdf')
                                ->required(),
                        ])
                        ->columns(2),
                ])
                ->action(function (array $data) {
                    if ($data['format'] === 'excel') {
                        $filename = "yearly-sales-report-{$data['year']}.xlsx";

                        return Excel::download(
                            new YearlyExcelExport($data['year']),
                            $filename
                        );
                    }

                    // PDF Export
                    $params = [
                        'year' => $data['year'],
                        'format' => 'pdf',
                    ];
                    return redirect()->to(route('sales.reports.yearly', $params));
                }),

            // Custom Date Range Report (PDF or Excel Export)
            Action::make('exportCustomDateRange')
                ->label('Export Custom Date Range Report')
                ->icon('heroicon-o-calendar')
                ->color('warning')
                ->modalHeading('Export Custom Date Range Sales Report')
                ->modalDescription('Select a start and end date to export the report.')
                ->modalSubmitActionLabel('Export')
                ->form([
                    \Filament\Forms\Components\Grid::make()
                        ->schema([
                            \Filament\Forms\Components\DatePicker::make('start_date')
                                ->label('Start Date')
                                ->required()
                                ->default(now()),

                            \Filament\Forms\Components\DatePicker::make('end_date')
                                ->label('End Date')
                                ->required()
                                ->default(now())
                                ->rules([
                                    fn (callable $get) => function ($attribute, $value, $fail) use ($get) {
                                        $startDate = $get('start_date');
                                        if ($startDate && $value < $startDate) {
                                            $fail('The end date must be the same as or after the start date.');
                                        }
                                    },
                                ]),
                            \Filament\Forms\Components\Select::make('format')
                                ->label('Format')
                                ->options([
                                    'pdf' => 'PDF',
                                    'excel' => 'Excel',
                                ])
                                ->default('pdf')
                                ->required(),
                        ])
                        ->columns(3),
                ])
                ->action(function (array $data) {
                    if ($data['format'] === 'excel') {
                        $startDate = date('Y-m-d', strtotime($data['start_date']));
                        $endDate = date('Y-m-d', strtotime($data['end_date']));
                        $filename = "custom-range-sales-report-{$startDate}-to-{$endDate}.xlsx";

                        return Excel::download(
                            new CustomDateRangeExcelExport($data['start_date'], $data['end_date']),
                            $filename
                        );
                    }

                    // PDF Export
                    $params = [
                        'start_date' => $data['start_date'],
                        'end_date' => $data['end_date'],
                        'format' => 'pdf',
                    ];
                    return redirect()->to(route('sales.reports.custom-date-range', $params));
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'today' => Tab::make('Today')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('created_at', today()))
                ->badge(static::getModel()::whereDate('created_at', today())->count())
                ->badgeColor('success'),

            'this_week' => Tab::make('This Week')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereBetween('created_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek(),
                ]))
                ->badge(static::getModel()::whereBetween('created_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek(),
                ])->count()),

            'this_month' => Tab::make('This Month')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereMonth('created_at', now()->month))
                ->badge(static::getModel()::whereMonth('created_at', now()->month)->count()),

            'all' => Tab::make('All Sales')
                ->modifyQueryUsing(fn (Builder $query) => $query)
                ->badge(static::getModel()::count()),
        ];
    }
}
