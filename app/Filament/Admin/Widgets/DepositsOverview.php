<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Deposit;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class DepositsOverview extends BaseWidget
{
    protected static ?string $pollingInterval = '2s';
    
    protected function getStats (): array
    {
        // ALL
        $totalOrders = Deposit::where('status', 1)->count();
        $countAll = Deposit::where('status', 1)->sum(DB::raw('amount'));
        $totalValue = "R$ " . number_format($countAll, 2, ',', '.');
        
        // YESTERDAY
        $totalOrders_yesterday = Deposit::where('status', 1)->whereDate('created_at', Carbon::yesterday())->count();
        $countTodayApprovedDeposits_yesterday = Deposit::where('status', 1)->whereDate('created_at', Carbon::yesterday())->sum(DB::raw('amount'));
        $totalValue_yesterday = "R$ " . number_format($countTodayApprovedDeposits_yesterday, 2, ',', '.');
        
        // TODAY
        $totalOrders_today = Deposit::where('status', 1)->whereDate('created_at', Carbon::today())->count();
        $countTodayApprovedDeposits_Today = Deposit::where('status', 1)->whereDate('created_at', Carbon::today())->sum(DB::raw('amount'));
        $totalValue_Today = "R$ " . number_format($countTodayApprovedDeposits_Today, 2, ',', '.');
        
        // Last 7 Days
        $totalOrdersLast7Days = Deposit::where('status', 1)->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()])->count();
        $countApprovedDepositsLast7Days = Deposit::where('status', 1)->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()])->sum(DB::raw('amount'));
        $totalValueLast7Days = "R$ " . number_format($countApprovedDepositsLast7Days, 2, ',', '.');
        
        // Last 30 Days
        $totalOrdersLast30Days = Deposit::where('status', 1)->whereBetween('created_at', [Carbon::now()->subDays(30), Carbon::now()])->count();
        $countApprovedDepositsLast30Days = Deposit::where('status', 1)->whereBetween('created_at', [Carbon::now()->subDays(30), Carbon::now()])->sum(DB::raw('amount'));
        $totalValueLast30Days = "R$ " . number_format($countApprovedDepositsLast30Days, 2, ',', '.');
        
        // Last 90 Days
        $totalOrdersLast90Days = Deposit::where('status', 1)->whereBetween('created_at', [Carbon::now()->subDays(90), Carbon::now()])->count();
        $countApprovedDepositsLast90Days = Deposit::where('status', 1)->whereBetween('created_at', [Carbon::now()->subDays(90), Carbon::now()])->sum(DB::raw('amount'));
        $totalValueLast90Days = "R$ " . number_format($countApprovedDepositsLast90Days, 2, ',', '.');
        
        
        return [
            Stat::make('Depósitos Hoje', $totalValue_Today)
                ->description('Pedidos ' . $totalOrders_today )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            
            Stat::make('Depósitos Ontem', $totalValue_yesterday)
                ->description('Pedidos ' . $totalOrders_yesterday )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            
            Stat::make('Depósitos 7d', $totalValueLast7Days)
                ->description('Pedidos ' . $totalOrdersLast7Days )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            
            Stat::make('Depósitos 30d', $totalValueLast30Days)
                ->description('Pedidos ' . $totalOrdersLast30Days )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            
            Stat::make('Depósitos 90d', $totalValueLast90Days)
                ->description('Pedidos ' . $totalOrdersLast90Days )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            
            Stat::make('Depósitos Totais', $totalValue)
                ->description('Pedidos ' . $totalOrders )
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
