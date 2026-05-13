<?php

namespace App\Http\Controllers\Api\Profile;

use App\Http\Controllers\Controller;
use App\Models\AffiliateHistory;
use App\Models\AffiliateWithdraw;
use App\Models\Bau;
use App\Models\Deposit;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Setting;
use Illuminate\Http\Request;
use App\Models\GGRGames;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class AffiliateController extends Controller
{
    public function index()
    {
        $userId = auth('api')->id();
        $user = auth('api')->user();
        $indications = User::where('inviter', $userId)->count();
        $directIndications = User::where('inviter', $userId)->pluck('id');
        $totalDeposits = AffiliateHistory::where('inviter', $userId)
            ->where('deposited_amount', '>', 0)
            ->where('commission_type', 'cpa')
            ->count();
        $walletDefault = Wallet::where('user_id', $userId)->first();
        $performanceDeposits = $indications > 0 ? ($totalDeposits / $indications) * 100 : 0;
        $affiliateBauValue = $user->affiliate_bau_value;
        $totalDepositsAmount = Deposit::whereIn('user_id', $directIndications)
            ->where('status', 1)
            ->sum('amount');
        $chestImages = [];
        for ($i = 1; $i <= 40; $i++) {
            $bau = Bau::where('user_id', $user->id)->where('bau_id', $i)->first();
            if ($bau) {
                $chestImages[$i] = $bau->caminho;
            } else {
                $chestImages[$i] = '/assets/images/baulock.png'; // Caminho padrão
            }
        }
        $bonusMultipliers = [];
        for ($i = 1; $i <= 40; $i++) {
            $bonusMultipliers[$i] = $this->getBonusMultiplier($i);
        }

        // Verificando baús ao carregar a página
        $this->verificarTodosBaus($user);

        // Buscando todas as comissões do usuário com a data formatada
        $commissions = AffiliateHistory::where('inviter', $userId)
            ->Where('status', 1)
            ->selectRaw('user_id, inviter, commission, commission_type, created_at')
            ->get();

        // Obtendo os usuários indicados diretamente pelo usuário atual
        $directIndications = User::where('inviter', $userId)->pluck('id');

        // Obtendo os usuários indicados pelos usuários indicados diretamente
        $indirectIndications = User::whereIn('inviter', $directIndications)->pluck('id');

        // Combinando os IDs dos usuários indicados diretamente e indiretamente
        $allIndications = $directIndications->merge($indirectIndications);

        // Obtendo todos os depósitos desses usuários e identificando se são diretos ou indiretos
        $deposits = Deposit::whereIn('user_id', $allIndications)
            ->where('status', 1) // Verifica se o status do depósito é 1
            ->select('user_id', 'amount', 'type', 'created_at')
            ->get()
            ->map(function ($deposit) use ($directIndications) {
                $deposit->source = $directIndications->contains($deposit->user_id) ? 'direct' : 'indirect';
                // Adicionar a soma de balance_bet da tabela GGRGames
                $deposit->balance_bet = GGRGames::where('user_id', $deposit->user_id)->sum('balance_bet');
                return $deposit;
            });


        return response()->json([
            'status' => true,
            'code' => $user->inviter_code,
            'url' => config('app.url') . '/?code=' . $user->inviter_code,
            'indications' => $indications,
            'totalDeposits' => $totalDeposits,
            'performanceDeposits' => intval($performanceDeposits),
            'wallet' => $walletDefault,
            'bau_value' => $affiliateBauValue,
            'chest_images' => $chestImages,
            'commissions' => $commissions,
            'deposits' => $deposits,
            'bonus_multipliers' => $bonusMultipliers,
            'amount' => $totalDepositsAmount,
        ]);
    }




    public function generateCode()
    {
        $code = $this->gencode();
        $setting = \Helper::getSetting();

        if (!empty($code)) {
            $user = auth('api')->user();
            \DB::table('model_has_roles')->updateOrInsert(
                [
                    'role_id' => 2,
                    'model_type' => 'App\Models\User',
                    'model_id' => $user->id,
                ],
            );

            if ($user->update(['inviter_code' => $code, 'affiliate_revenue_share' => $setting->revshare_percentage])) {
                return response()->json(['status' => true, 'message' => trans('Successfully generated code')]);
            }

            return response()->json(['error' => ''], 400);
        }

        return response()->json(['error' => ''], 400);
    }

    private function gencode()
    {
        $code = \Helper::generateCode(8);

        $checkCode = User::where('inviter_code', $code)->first();
        if (empty($checkCode)) {
            return $code;
        }

        return $this->gencode();
    }

    public function makeRequest(Request $request)
    {
        $settings = Setting::where('id', 1)->first();

        if ($settings) {
            $withdrawalLimit = $settings->withdrawal_limit;
            $withdrawalPeriod = $settings->withdrawal_period;
        } else {
            $withdrawalLimit = null;
            $withdrawalPeriod = null;
        }

        if ($withdrawalLimit !== null && $withdrawalPeriod !== null) {
            $startDate = now()->startOfDay();
            $endDate = now()->endOfDay();

            switch ($withdrawalPeriod) {
                case 'daily':
                    break;
                case 'weekly':
                    $startDate = now()->startOfWeek();
                    $endDate = now()->endOfWeek();
                    break;
                case 'monthly':
                    $startDate = now()->startOfMonth();
                    $endDate = now()->endOfMonth();
                    break;
                case 'yearly':
                    $startDate = now()->startOfYear();
                    $endDate = now()->endOfYear();
                    break;
            }

            $withdrawalCount = AffiliateWithdraw::where('user_id', auth('api')->user()->id)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();

            if ($withdrawalCount >= $withdrawalLimit) {
                return response()->json(['message' => 'Você atingiu o limite de saques para este período'], 400);
            }
        }

        $rules = [
            'amount' => ['required', 'numeric', 'min:' . $settings->min_withdrawal, 'max:' . $settings->max_withdrawal],
            'pix_type' => 'required',
        ];

        switch ($request->pix_type) {
            case 'document':
                $rules['pix_key'] = 'required|cpf_ou_cnpj';
                break;
            case 'email':
                $rules['pix_key'] = 'required|email';
                break;
            default:
                $rules['pix_key'] = 'required';
                break;
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $comission = auth('api')->user()->wallet->refer_rewards;

        if (floatval($comission) >= floatval($request->amount) && floatval($request->amount) > 0) {
            AffiliateWithdraw::create([
                'user_id' => auth('api')->id(),
                'amount' => $request->amount,
                'pix_key' => $request->pix_key,
                'pix_type' => $request->pix_type,
                'currency' => 'BRL',
                'symbol' => 'R$',
            ]);

            auth('api')->user()->wallet->decrement('refer_rewards', $request->amount);

            return response()->json(['message' => trans('Commission withdrawal successfully carried out')], 200);
        }

        return response()->json(['message' => trans('Commission withdrawal error')], 400);
    }

    private function verificarTodosBaus($user)
    {
        Log::channel('bau')->info("Iniciando verificação de todos os baús para o usuário ID: {$user->id}");

        $affiliateBaseline = $user->affiliate_bau_baseline;
        $indications = User::where('inviter', $user->id)
            ->whereHas('deposits', function ($query) use ($affiliateBaseline) {
                $query->where('amount', '>=', $affiliateBaseline)
                    ->where('status', 1); // Verifica se o depósito foi pago
            })
            ->count();

        Log::channel('bau')->info("Usuário ID: {$user->id} tem {$indications} indicações qualificadas.");

        $trunkAposta = \DB::table('settings')->value('trunk_aposta');

        for ($i = 1; $i <= 40; $i++) {
            $bau = Bau::where('user_id', $user->id)->where('bau_id', $i)->first();
            $neededIndications = $this->getNeededIndications($i);

            Log::channel('bau')->info("Verificando baú ID: {$i} para o usuário ID: {$user->id} com {$neededIndications} indicações necessárias.");

            if ($indications >= $neededIndications) {
                $indicatedUsers = User::where('inviter', $user->id)->pluck('id');
                $qualifiedIndications = \DB::table('ggr_games')
                    ->select('user_id')
                    ->whereIn('user_id', $indicatedUsers)
                    ->groupBy('user_id')
                    ->havingRaw('SUM(balance_bet) >= ?', [$trunkAposta])
                    ->pluck('user_id');

                Log::channel('bau')->info("Usuário ID: {$user->id} tem {$qualifiedIndications->count()} indicações qualificadas para o baú ID: {$i}. IDs dos usuários qualificados: " . implode(', ', $qualifiedIndications->toArray()));

                foreach ($qualifiedIndications as $qualifiedUserId) {
                    $balanceBet = \DB::table('ggr_games')
                        ->where('user_id', $qualifiedUserId)
                        ->sum('balance_bet');
                    Log::channel('bau')->info("Usuário qualificado ID: {$qualifiedUserId} tem balance_bet de {$balanceBet}.");
                }

                if ($bau) {
                    if ($bau->status == 1 && $indications >= $neededIndications) {
                        $bau->status = 2;
                        $bau->caminho = '/assets/images/bauliberado.png';
                        $bau->save();
                    }
                } else {
                    if ($indications >= $neededIndications) {
                        Bau::create([
                            'status' => 2,
                            'user_id' => $user->id,
                            'bau_id' => $i,
                            'caminho' => '/assets/images/bauliberado.png',
                        ]);
                    }
                }
            }
        }
    }

    public function verificarBau(Request $request, $bauId)
    {
        $user = auth('api')->user();
        $affiliateBaseline = $user->affiliate_bau_baseline;

        $indications = User::where('inviter', $user->id)
            ->whereHas('deposits', function ($query) use ($affiliateBaseline) {
                $query->where('amount', '>=', $affiliateBaseline)
                    ->where('status', 1); // Verifica se o depósito foi pago
            })
            ->count();

        $neededIndications = $this->getNeededIndications($bauId);
        $bau = Bau::where('user_id', $user->id)->where('bau_id', $bauId)->first();

        if ($bau) {
            if ($bau->status == 3) {
                return response()->json(['status' => false, 'error' => 'Baú já foi aberto.']);
            } elseif ($bau->status == 2) {
                return response()->json(['status' => true]);
            } else {
                if ($indications >= $neededIndications) {
                    $bau->status = 2;
                    $bau->caminho = '/assets/images/bauliberado.png';
                    $bau->save();
                    return response()->json(['status' => true]);
                } else {
                    return response()->json(['status' => false, 'error' => 'Baú ainda não liberado.']);
                }
            }
        } else {
            if ($indications >= $neededIndications) {
                Bau::create([
                    'status' => 2,
                    'user_id' => $user->id,
                    'bau_id' => $bauId,
                    'caminho' => '/assets/images/bauliberado.png',
                ]);
                return response()->json(['status' => true]);
            } else {
                return response()->json(['status' => false, 'error' => 'Baú ainda não liberado.']);
            }
        }
    }

    public function abrirBau(Request $request, $bauId)
    {
        $user = auth('api')->user();
        $bau = Bau::where('user_id', $user->id)->where('bau_id', $bauId)->first();

        if ($bau && $bau->status == 2) {
            $bau->status = 3;
            $bau->caminho = '/assets/images/bauaberto.png';
            $bau->aberto_em = now();
            $bau->save();

            // Calcula o valor a ser adicionado ao saldo
            $bonusMultiplier = $this->getBonusMultiplier($bauId);
            $bonusAmount = $user->affiliate_bau_value * $bonusMultiplier;

            // Adiciona o valor do baú à carteira do usuário
            $user->wallet->increment('balance_withdrawal', $bonusAmount);

            return response()->json(['message' => 'Baú aberto com sucesso.']);
        }

        return response()->json(['error' => 'Baú não pode ser aberto.'], 400);
    }


    private function getBonusMultiplier($bauId)
    {
        if ($bauId >= 11 && $bauId <= 20) {
            return 5;
        } elseif ($bauId >= 21 && $bauId <= 30) {
            return 10;
        } elseif ($bauId >= 31 && $bauId <= 40) {
            return 20;
        }
        return 1; // Para os primeiros 10 baús, o multiplicador é 1x
    }

    private function getNeededIndications($bauId)
    {
        switch ($bauId) {
            case 11:
                return 15;
            case 12:
                return 20;
            case 13:
                return 25;
            case 14:
                return 30;
            case 15:
                return 35;
            case 16:
                return 40;
            case 17:
                return 45;
            case 18:
                return 50;
            case 19:
                return 55;
            case 20:
                return 60;
            case 21:
                return 70;
            case 22:
                return 80;
            case 23:
                return 90;
            case 24:
                return 100;
            case 25:
                return 110;
            case 26:
                return 120;
            case 27:
                return 130;
            case 28:
                return 140;
            case 29:
                return 150;
            case 30:
                return 160;
            case 31:
                return 180;
            case 32:
                return 200;
            case 33:
                return 220;
            case 34:
                return 240;
            case 35:
                return 260;
            case 36:
                return 280;
            case 37:
                return 300;
            case 38:
                return 320;
            case 39:
                return 340;
            case 40:
                return 360;
            default:
                return $bauId; // Para os primeiros 10 baús, 1 afiliação por baú
        }
    }

    private function getCaminhoImagem($bau)
    {
        if ($bau) {
            switch ($bau->status) {
                case 2:
                    return '/assets/images/bauliberado.png';
                case 3:
                    return '/assets/images/bauaberto.png';
                default:
                    return '/assets/images/baulock.png';
            }
        } else {
            return '/assets/images/baulock.png';
        }
    }
}