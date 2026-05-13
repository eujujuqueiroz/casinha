<?php

namespace App\Traits\Gateways;

use App\Models\AffiliateHistory;
use App\Models\Deposit;
use App\Models\GamesKey;
use App\Models\Gateway;
use App\Models\Setting;
use App\Models\SuitPayPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\NewDepositNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use App\Helpers\Core as Helper;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

trait SuitpayTrait
{
    /**
     * @var $uri
     * @var $clienteId
     * @var $clienteSecret
     */
    protected static string $uri;
    protected static string $clienteId;
    protected static string $clienteSecret;

    /**
     * Generate Credentials
     * Metodo para gerar credenciais
     * @dev victormsalatiel - Corra de golpista, me chame no instagram
     * @return void
     */
    private static function generateCredentials()
    {
        $setting = Gateway::first();
        if (!empty($setting)) {
            self::$clienteId = $setting->suitpay_cliente_id;
            self::$clienteSecret = $setting->suitpay_cliente_secret;

            return self::authentication();
        }

        return false;
    }

    /**
     * Authentication
     *
     * @return false
     */
    private static function authentication()
    {
        $client_id      = self::$clienteId;
        $client_secret  = self::$clienteSecret;
        $credentials = base64_encode($client_id . ":" . $client_secret);

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . $credentials
        ])->asForm()->post('https://api.pixupbr.com/v2/oauth/token', [
            'grant_type' => 'client_credentials',
        ]);

        if ($response->successful()) {
            $data = $response->json();
            return $data['access_token'];
        } else {
            self::$statusCode = $response->status();
            self::$errorBody = $response->body();
            return false;
        }
    }

    /**
     * Request QRCODE
     * Metodo para solicitar uma QRCODE PIX
     * @dev victormsalatiel - Corra de golpista, me chame no instagram
     * @return array
     */
    public static function requestQrcode($request)
    {
        if ($access_token = self::generateCredentials()) {
            $setting = \Helper::getSetting();
            $rules = [
                'amount' => ['required', 'max:' . $setting->min_deposit, 'max:' . $setting->max_deposit],
                'cpf'    => ['required', 'max:255'],
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json($validator->errors(), 400);
            }

            $postback = env('APP_URL') . "/suitpay/callback";
            $code = "OCPG";
            $email = auth('api')->user()->email ?? auth('api')->user()->name . $code . "@gmail.com";

            $parameters = [
                'amount' => \Helper::amountPrepare($request->amount),
                "external_id" => auth('api')->user()->id,
                "payerQuestion" => "Pagamento referente ao serviço/produto X",
                "payer" => [
                    "name" => auth('api')->user()->name,
                    "document" => \Helper::soNumero($request->cpf),
                    "email" => $email
                ],
                "postbackUrl" => $postback
            ];

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json',
            ])->post('https://api.pixupbr.com/v2/pix/qrcode', $parameters);

            $idUnico = uniqid();

            if ($response->successful()) {
                $responseData = $response->json();

                self::generateTransaction($responseData['transactionId'], \Helper::amountPrepare($request->amount), $idUnico); /// gerando historico
                self::generateDeposit($responseData['transactionId'], \Helper::amountPrepare($request->amount)); /// gerando deposito

                return [
                    'status' => true,
                    'qrcode' => $responseData['qrcode']
                ];
            } else {
                self::$statusCode = $response->status();
                self::$errorBody = $response->body();
                return false;
            }
        }
    }

    /**
     * Consult Status Transaction
     * Consultar o status da transação
     * @dev victormsalatiel - Corra de golpista, me chame no instagram
     *
     * @param $request
     * @return \Illuminate\Http\JsonResponse
     */
    public static function consultStatusTransaction($request)
    {

        $transaction = Transaction::where('id', $request->idTransaction)->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found'
            ], 400);
        }

        if ($transaction->status == 1) {
            return response()->json(['status' => 'PAID']);
        } else {
            return response()->json(['status' => 'NO_PAID'], 400);
        }
    }

    /**
     * @param $idTransaction
     * @dev victormsalatiel - Corra de golpista, me chame no instagram
     * @return bool
     */
    public static function finalizePayment($idTransaction): bool
    {
        $transaction = Transaction::where('payment_id', $idTransaction)->where('status', 0)->first();
        $setting = Helper::getSetting();

        if (!empty($transaction)) {
            $user = User::find($transaction->user_id);

            $wallet = Wallet::where('user_id', $transaction->user_id)->first();
            if (!empty($wallet)) {

                /// verifica se é o primeiro deposito, verifica as transações, somente se for transações concluidas
                $checkTransactions = Transaction::where('user_id', $transaction->user_id)
                    ->where('status', 1)
                    ->count();

                if ($checkTransactions == 0 || empty($checkTransactions)) {
                    if ($transaction->accept_bonus) {
                        /// pagar o bonus
                        $bonus = Helper::porcentagem_xn($setting->initial_bonus, $transaction->price);
                        $wallet->increment('balance_bonus', $bonus);

                        if (!$setting->disable_rollover) {
                            $wallet->update(['balance_bonus_rollover' => $bonus * $setting->rollover]);
                        }
                    }
                }

                /// rollover deposito
                if ($setting->disable_rollover == false) {
                    $wallet->increment('balance_deposit_rollover', ($transaction->price * intval($setting->rollover_deposit)));
                }

                /// acumular bonus
                Helper::payBonusVip($wallet, $transaction->price);

                /// quando tiver desativado o rollover, ele manda o dinheiro depositado direto pra carteira de saque
                if ($setting->disable_rollover) {
                    $wallet->increment('balance_withdrawal', $transaction->price); /// carteira de saque
                } else {
                    $wallet->increment('balance', $transaction->price); /// carteira de jogos, não permite sacar
                }

                if ($transaction->update(['status' => 1])) {
                    $deposit = Deposit::where('payment_id', $idTransaction)->where('status', 0)->first();
                    if (!empty($deposit)) {

                        /// fazer o deposito em cpa
                        $affHistoryCPA = AffiliateHistory::where('user_id', $user->id)
                            ->where('commission_type', 'cpa')
                            ->first();

                        \Log::info(json_encode($affHistoryCPA));
                        if (!empty($affHistoryCPA)) {
                            /// faz uma soma de depositos feitos pelo indicado
                            $affHistoryCPA->increment('deposited_amount', $transaction->price);

                            /// verifcia se já pode receber o cpa
                            $sponsorCpa = User::find($user->inviter);

                            \Log::info(json_encode($sponsorCpa));
                            /// verifica se foi pago ou não
                            if (!empty($sponsorCpa) && $affHistoryCPA->status == 'pendente') {
                                \Log::info('Deposited Amount: ' . $affHistoryCPA->deposited_amount);
                                \Log::info('Affiliate Baseline: ' . $sponsorCpa->affiliate_baseline);
                                \Log::info('Amount: ' . $deposit->amount);

                                if ($affHistoryCPA->deposited_amount >= $sponsorCpa->affiliate_percentage_baseline || $deposit->amount >= $sponsorCpa->affiliate_percentage_baseline) {
                                    /// paga a % do valor depositado
                                    $commissionPercentage = ($transaction->price * $sponsorCpa->affiliate_percentage_cpa) / 100;
                                    $walletCpa = Wallet::where('user_id', $affHistoryCPA->inviter)->first();
                                    if (!empty($walletCpa)) {
                                        $walletCpa->increment('refer_rewards', $commissionPercentage); /// coloca a comissão
                                        $affHistoryCPA->update(['status' => 1, 'commission_paid' => $commissionPercentage]); /// desativa cpa
                                    }
                                } else if ($affHistoryCPA->deposited_amount >= $sponsorCpa->affiliate_baseline || $deposit->amount >= $sponsorCpa->affiliate_baseline) {
                                    /// paga o valor de CPA
                                    $walletCpa = Wallet::where('user_id', $affHistoryCPA->inviter)->first();
                                    if (!empty($walletCpa)) {
                                        $walletCpa->increment('refer_rewards', $sponsorCpa->affiliate_cpa); /// coloca a comissão
                                        $affHistoryCPA->update(['status' => 1, 'commission_paid' => $sponsorCpa->affiliate_cpa]); /// desativa cpa
                                    }
                                }
                            }
                        }

                        if ($deposit->update(['status' => 1])) {
                            $admins = User::where('role_id', 0)->get();
                            foreach ($admins as $admin) {
                                $admin->notify(new NewDepositNotification($user->name, $transaction->price));
                            }

                            return true;
                        }
                        return false;
                    }
                    return false;
                }

                return false;
            }
            return false;
        }
        return false;
    }

    /**
     * @param $idTransaction
     * @param $amount
     * @dev victormsalatiel - Corra de golpista, me chame no instagram
     * @return void
     */
    private static function generateDeposit($idTransaction, $amount)
    {
        $userId = auth('api')->user()->id;
        $wallet = Wallet::where('user_id', $userId)->first();

        Deposit::create([
            'payment_id' => $idTransaction,
            'user_id'   => $userId,
            'amount'    => $amount,
            'type'      => 'pix',
            'currency'  => $wallet->currency,
            'symbol'    => $wallet->symbol,
            'status'    => 0
        ]);
    }

    /**
     * @param $idTransaction
     * @param $amount
     * @dev victormsalatiel - Corra de golpista, me chame no instagram
     * @return void
     */
    private static function generateTransaction($idTransaction, $amount, $accept_bonus)
    {
        $setting = \Helper::getSetting();

        return Transaction::create([
            'payment_id' => $idTransaction,
            'user_id' => auth('api')->user()->id,
            'payment_method' => 'pix',
            'price' => $amount,
            'currency' => $setting->currency_code,
            'accept_bonus' => $accept_bonus,
            'status' => 0
        ]);
    }

public static function MakePayment(array $data)
{
    // Gerar o token de acesso
    $accessToken = self::generateCredentials();
    Log::info('Token de acesso gerado', ['token' => $accessToken]);

    // Definindo os parâmetros necessários para o pagamento PIX
    $pixKey  = $data['pix_key'];
    $pixType = self::BSPayFormatPixType($data['pix_type']);
    $amount  = floatval(\Helper::amountPrepare($data['amount']));
    Log::info('Dados de pagamento preparados', ['pixKey' => $pixKey, 'pixType' => $pixType, 'amount' => $amount]);

    // Definindo o ID externo
    $externalId = auth('api')->check() ? auth('api')->user()->id : Str::uuid();
    Log::info('ID externo definido', ['externalId' => $externalId]);

    // Definindo os parâmetros para a requisição
    $parameters = [
        'amount' => $amount,
        'external_id' => $externalId,
        'description' => 'Descrição do pagamento',
        'payerQuestion' => 'Fazendo pagamento.',
        'postbackUrl' => '/bspay/payment',
        'creditParty' => [
            'key' => $pixKey,
            'keyType' => $pixType,
            'name' => auth('api')->check() ? auth('api')->user()->name : 'Administrador',
            // 'taxId' => '02488371254' // CPF fixo ou do usuário autenticado
        ],
    ];
    Log::info('Parâmetros para a requisição PIX preparados', ['parameters' => $parameters]);

    // Fazendo a requisição para a API PIX
    $response = Http::withHeaders([
        'Authorization' => 'Bearer ' . $accessToken,
        'Content-Type' => 'application/json',
    ])->post('https://api.pixupbr.com/v2/pix/payment', $parameters);
    Log::info('Requisição para API PIX enviada', ['response_status' => $response->status()]);

    // Verificando se a requisição foi bem-sucedida
    if ($response->successful()) {
        $responseData = $response->json();
        Log::info('Resposta da API recebida com sucesso', ['responseData' => $responseData]);

        // Verifique se 'response' e 'transactionId' existem no array antes de acessá-los
        if (isset($responseData['response']) && $responseData['response'] === 'OK') {
            Log::info('Pagamento aceito pela API', ['response' => $responseData['response']]);

            if (isset($responseData['transactionId'])) {
                Log::info('Transaction ID encontrado', ['transactionId' => $responseData['transactionId']]);

                // Atualizando o status do pagamento
                $bsPayPayment = BsPayPayment::lockForUpdate()->find($data['bspayment_id']);
                if ($bsPayPayment && $bsPayPayment->update([
                    'status' => 1,
                    'payment_id' => $responseData['transactionId'],
                ])) {
                    Log::info('Status do pagamento atualizado com sucesso', ['bspayment_id' => $data['bspayment_id']]);
                    return true;
                } else {
                    Log::error('Falha ao atualizar o status do pagamento', ['bspayment_id' => $data['bspayment_id']]);
                }
            } else {
                Log::error('Transaction ID não encontrado na resposta da API', ['responseData' => $responseData]);
            }
        } else {
            Log::error('Pagamento não foi aceito pela API', ['response' => $responseData['response']]);
        }
    } else {
        Log::error('Falha na requisição para API PIX', ['status' => $response->status(), 'body' => $response->body()]);
    }

    return false;
}



    /**
     * @param $type
     * @return string|void
     */
    private static function BSPayFormatPixType($type)
    {
        switch ($type) {
            case 'email':
                return 'EMAIL';
            case 'document':
                return 'CPF';
            case 'document':
                return 'CNPJ';
            case 'randomKey':
                return 'ALEATORIA';
            case 'phoneNumber':
                return 'TELEFONE';
        }
    }
}

