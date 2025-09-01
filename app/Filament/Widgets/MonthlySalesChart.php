<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class MonthlySalesChart extends ChartWidget
{
    protected static ?string $heading = 'Monthly Sales Growth';

    protected static ?string $pollingInterval = null;
    protected static bool $isLazy = false;
    protected static ?int $sort = 2;
    protected static ?array $options = [
        'plugins' => [
            'legend' => [
                'display' => true,
                'position' => 'top',
            ],
            'tooltip' => [
                'enabled' => true,
                'mode' => 'index',
                'intersect' => false,
            ],
        ],
        'animation' => [
            'duration' => 2000,
            'easing' => 'easeInOutQuart',
        ],
        'elements' => [
            'line' => [
                'tension' => 0.3,
            ],
            'point' => [
                'radius' => 4,
                'hoverRadius' => 6,
            ],
        ],
        'scales' => [
            'y' => [
                'grid' => [
                    'display' => true,
                    'drawBorder' => false,
                ],
                'ticks' => [
                    'callback' => 'function(value) { return "₱" + value.toLocaleString(); }',
                ],
                'beginAtZero' => true,
            ],
            'x' => [
                'grid' => [
                    'display' => false,
                    'drawBorder' => false,
                ],
            ],
        ],
    ];
    protected function getColors(): array
    {
        return [
            'Sales This Year' => 'rgb(245, 158, 11)', // Amber
            'Sales Last Year' => 'rgb(156, 163, 175)', // Gray
        ];
    }

    protected function getData(): array
    {
        $monthlyData = $this->getMonthlyData();

        return [
            'datasets' => [
                [
                    'label' => 'Sales This Year',
                    'data' => $monthlyData['thisYear'],
                    'borderColor' => 'rgb(245, 158, 11)',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'fill' => false,
                    'tension' => 0.3,
                    'pointBackgroundColor' => 'rgb(245, 158, 11)',
                    'pointBorderColor' => '#fff',
                    'pointHoverBackgroundColor' => '#fff',
                    'pointHoverBorderColor' => 'rgb(245, 158, 11)',
                    'pointBorderWidth' => 2,
                    'pointHoverBorderWidth' => 3,
                ],
                [
                    'label' => 'Sales Last Year',
                    'data' => $monthlyData['lastYear'],
                    'borderColor' => 'rgb(156, 163, 175)',
                    'backgroundColor' => 'rgba(156, 163, 175, 0.1)',
                    'fill' => false,
                    'tension' => 0.3,
                    'pointBackgroundColor' => 'rgb(156, 163, 175)',
                    'pointBorderColor' => '#fff',
                    'pointHoverBackgroundColor' => '#fff',
                    'pointHoverBorderColor' => 'rgb(156, 163, 175)',
                    'pointBorderWidth' => 2,
                    'pointHoverBorderWidth' => 3,
                ],
            ],
            'labels' => $monthlyData['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    private function getMonthlyData(): array
    {
        $now = Carbon::now();
        $startOfYear = $now->copy()->startOfYear()->subYear(); // Include last year

        $driver = DB::getDriverName(); // Get the current DB driver

        // Use the correct functions based on the driver
        if ($driver === 'sqlite') {
            $monthSelect = "strftime('%m', created_at)";
            $yearSelect = "strftime('%Y', created_at)";
        } else { // Assuming MySQL
            $monthSelect = "MONTH(created_at)";
            $yearSelect = "YEAR(created_at)";
        }

        $monthlySales = DB::table('sales')
            ->select(
                DB::raw("$monthSelect as month"),
                DB::raw("$yearSelect as year"),
                DB::raw('SUM(total) as total')
            )
            ->where('created_at', '>=', $startOfYear)
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $months = [];
        $thisYearData = array_fill(0, 6, 0);
        $lastYearData = array_fill(0, 6, 0);

        for ($i = 0; $i < 6; $i++) {
            $month = Carbon::create(null, $i + 1, 1)->format('M');
            $months[] = $month;
        }

        foreach ($monthlySales as $sale) {
            $monthIndex = intval($sale->month) - 1;

            if ($monthIndex >= 6 || $monthIndex < 0) {
                continue;
            }

            if ($sale->year == $now->year) {
                $thisYearData[$monthIndex] = round($sale->total, 2);
            } elseif ($sale->year == $now->year - 1) {
                $lastYearData[$monthIndex] = round($sale->total, 2);
            }
        }

        return [
            'labels' => $months,
            'thisYear' => $thisYearData,
            'lastYear' => $lastYearData,
        ];
    }

//    private function getMonthlyData(): array
//    {
//        $now = Carbon::now();
//        $startOfYear = Carbon::now()->startOfYear();
//
//        $monthlySales = DB::table('sales')
//            ->select(
//                DB::raw("strftime('%m', created_at) as month"),
//                DB::raw("strftime('%Y', created_at) as year"),
//                DB::raw('SUM(total) as total')
//            )
//            ->where('created_at', '>=', $startOfYear->copy()->subYear())
//            ->groupBy('year', 'month')
//            ->orderBy('year')
//            ->orderBy('month')
//            ->get();
//
//        $months = [];
//        $thisYearData = array_fill(0, 6, 0);
//        $lastYearData = array_fill(0, 6, 0);
//
//        for ($i = 0; $i < 6; $i++) {
//            $month = Carbon::create(null, $i + 1, 1)->format('M');
//            $months[] = $month;
//        }
//
//        foreach ($monthlySales as $sale) {
//            $monthIndex = intval($sale->month) - 1;
//
//            if ($monthIndex >= 6) {
//                continue;
//            }
//
//            if ($sale->year == $now->year) {
//                $thisYearData[$monthIndex] = round($sale->total, 2);
//            } elseif ($sale->year == $now->year - 1) {
//                $lastYearData[$monthIndex] = round($sale->total, 2);
//            }
//        }
//
//        return [
//            'labels' => $months,
//            'thisYear' => $thisYearData,
//            'lastYear' => $lastYearData,
//        ];
//    }


    public function getColumnSpan(): int|string|array
    {
        return 1;
    }
}
