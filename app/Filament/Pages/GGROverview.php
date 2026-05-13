<?php

namespace App\Filament\Pages;

use App\Models\GGRGamesDrakon;
use App\Traits\Providers\DrakonTrait;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Http;

class GGROverview extends BaseWidget
{
    use DrakonTrait;

    protected function getStats(): array
    {
        $balance = $this->getBalanceDrakon();
        $creditoGastos = GGRGamesDrakon::sum('balance_bet');
        $totalPartidas = GGRGamesDrakon::count();

        return [
            Stat::make('Créditos Fivers', ($balance ?? '0'))
                ->description('Saldo atual na World Slot')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),
            Stat::make('Créditos Gastos Fivers', \Helper::amountFormatDecimal($creditoGastos))
                ->description('Créditos gastos por usuários')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),
            Stat::make('Total de Partidas Fivers', $totalPartidas)
                ->description('Total de Partidas World Slot')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),
        ];
    }

    /**
     * @return bool
     */
    public static function canView(): bool
    {
        return auth()->user()->hasRole('admin');
    }

    /**
     * Retorna o saldo Drakon
     * @return mixed
     */
    private function getBalanceDrakon()
    {
        // Obtém o token de autenticação
        $token = self::DrakonAuthentication();
        if ($token) {
            $userId = auth()->user()->id;
            $response = Http::withToken($token)->post(self::$apiUriDrakon.'user_balance', [
                'user_id' => $userId,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['balance'] ?? 0;
            }
        }
        return 0;
    }
}
