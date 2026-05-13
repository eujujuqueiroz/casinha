<?php

namespace App\Traits\Gateways;

use App\Helpers\Core as Helper;
use App\Models\AffiliateHistory;
use App\Models\Deposit2;
use App\Models\Gateway;
use App\Models\Setting;
use App\Models\SuitPayPayment;
use App\Models\Transaction2;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\NewDepositNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

trait SuitpayTrait2
{
    /**
     * @var $uri
     * @var $clienteId
     * @var $clienteSecret
     */
    protected static string $uri2;
    protected static string $clienteId2;
    protected static string $clienteSecret2;

    /**
     * Generate Credentials
     * Metodo para gerar credenciais
     *
     * @return void
     */
    private static function generateCredentials2()
    {
        $setting = Gateway::first();
        if (!empty($setting)) {
            self::$uri2 = $setting->getAttributes()['suitpay2_uri'] ?? '';
            self::$clienteId2 = $setting->getAttributes()['suitpay2_cliente_id'] ?? '';
            self::$clienteSecret2 = $setting->getAttributes()['suitpay2_cliente_secret'] ?? '';
        }
    }

    /**
     * Request QRCODE
     * Metodo para solicitar uma QRCODE PIX
     *
     * @return array
     */
    public static function requestQrcode2($request)
    {
        $setting = \Helper::getSetting();
        $rules = [
    		'amount' => ['required', 'numeric', 'min:' . $setting->min_deposit, 'max:' . $setting->max_deposit],
            'cpf' => ['required', 'max:255'],
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        self::generateCredentials2();
        $requestNumber = uniqid(mt_rand(), true);
        $response = Http::withHeaders([
            'ci' => self::$clienteId2,
            'cs' => self::$clienteSecret2
        ])->post(self::$uri2 . 'gateway/request-qrcode', [
            "requestNumber" => $requestNumber,
            "dueDate" => Carbon::now()->addDay(),
            "amount" => \Helper::amountPrepare($request->amount),
            "shippingAmount" => 0.0,
            "usernameCheckout" => "checkout",
            "callbackUrl" => url('/suitpay2/callback'),
            "client" => [
                "name" => auth('api')->user()->name,
                "document" => \Helper::soNumero($request->cpf),
                "phoneNumber" => \Helper::soNumero(auth('api')->user()->phone),
                "email" => auth('api')->user()->email
            ],
        ]);


        if ($response->successful()) {
            $responseData = $response->json();
            $idTransaction = self::generateTransaction2(
                $responseData['idTransaction'],
                \Helper::amountPrepare($request->amount),
                $request->accept_bonus,
                $requestNumber
            ); // Gerando histórico

            self::generateDeposit2($responseData['idTransaction'], \Helper::amountPrepare($request->amount)); /// gerando deposito
            
            return [
                'status' => true,
                'idTransaction' => $idTransaction->id,
                'qrcode' => $responseData['paymentCode'],
            ];
        }

        return [
            'status' => false,
        ];
    }

    /**
     * Consult Status Transaction
     * Consultar o status da transação
     *
     *
     * @param $request
     * @return \Illuminate\Http\JsonResponse
     */
    public static function consultStatusTransaction2($request)
    {
        try {
            $transaction = Transaction2::where('id', $request->idTransaction)->where('status', 1)->first();
            if (!empty($transaction)) {
                return response()->json(['status' => 'PAID']);
            }
            return response()->json(['status' => 0], 400);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Ocorreu um erro durante a consulta de status da transação.'], 500);
        }
    }

    /**
     * @param $idTransaction
     *
     * @return bool
     */
    public static function finalizePayment2($idTransaction): bool
    {
        $transaction = Transaction2::where('payment_id', $idTransaction)->where('status', 0)->first();
        $setting = \Helper::getSetting();

        if (!empty($transaction)) {
            $user = User::find($transaction->user_id);

            $wallet = Wallet::where('user_id', $transaction->user_id)->first();
            if (!empty($wallet)) {
                $setting = Setting::first();

                /// verifica se é o primeiro deposito, verifica as transações, somente se for transações concluidas
                $checkTransactions = Transaction2::where('user_id', $transaction->user_id)
                    ->where('status', 1)
                    ->count();

                if ($checkTransactions == 0 || empty($checkTransactions)) {
                    /// pagar o bonus
                    $bonus = Helper::porcentagem_xn($setting->initial_bonus, $transaction->price);
                    $wallet->increment('balance_bonus', $bonus);

                    if (!$setting->disable_rollover) {
                        $wallet->update(['balance_bonus_rollover' => $bonus * $setting->rollover]);
                    }
                }

                /// rollover deposito
                if (!$setting->disable_rollover) {
                    $wallet->update(['balance_deposit_rollover' => $transaction->price * intval($setting->rollover_deposit)]);
                }

                /// acumular bonus
                Helper::payBonusVip($wallet, $transaction->price);

                if ($setting->disable_rollover) {
                    $wallet->increment('balance_withdrawal', $transaction->price);
                } else {
                    $wallet->increment('balance', $transaction->price);
                }

                if ($transaction->update(['status' => 1])) {
                    $deposit = Deposit2::where('payment_id', $idTransaction)->where('status', 0)->first();
                    if (!empty($deposit)) {
						
                        DB::table('settings')->update(['deposit_counter' => 0]);
                        /// fazer o deposito em cpa
                        $affHistoryCPA = AffiliateHistory::where('user_id', $user->id)
                            ->where('commission_type', 'cpa')
                        //->where('deposited', 1)
                        //->where('status', 0)
                            ->first();

                        if (!empty($affHistoryCPA)) {
                            /// faz uma soma de depositos feitos pelo indicado
                            $affHistoryCPA->increment('deposited_amount', $transaction->price);

                            /// verifcia se já pode receber o cpa
                            $sponsorCpa = User::find($user->inviter);
                            if (!empty($sponsorCpa) && $affHistoryCPA->status == 0) {
                                if ($affHistoryCPA->deposited_amount >= $sponsorCpa->affiliate_baseline || $deposit->amount >= $sponsorCpa->affiliate_baseline) {
                                    $walletCpa = Wallet::where('user_id', $affHistoryCPA->inviter)->first();
                                    if (!empty($walletCpa)) {

                                        /// paga o valor de CPA
                                        $walletCpa->increment('refer_rewards', $sponsorCpa->affiliate_cpa); /// coloca a comissão
                                        $affHistoryCPA->update(['status' => 1, 'commission_paid' => $sponsorCpa->affiliate_cpa]); /// desativa cpa
                                    }
                                } else {
                                    $affHistoryCPA->update(['deposited_amount' => $transaction->price]);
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
     *
     * @return void
     */
private static function generateDeposit2($idTransaction, $amount)
{
    $userId = auth('api')->user()->id;
    $wallet = Wallet::where('user_id', $userId)->first();

    Deposit2::create([
        'payment_id' => $idTransaction,
        'user_id' => $userId,
        'amount' => $amount,
        'type' => 'pix',
        'currency' => $wallet->currency,
        'symbol' => $wallet->symbol,
        'status' => 0
    ]);
}
   

    /**
     * @param $idTransaction
     * @param $amount
     *
     * @return void
     */
    private static function generateTransaction2($idTransaction, $amount, $accept_bonus, $referenceToken): object
    {
        $setting = \Helper::getSetting();

        $transaction = Transaction2::create([
            'payment_id' => $idTransaction,
            'user_id' => auth('api')->user()->id,
            'payment_method' => 'pix',
            'price' => $amount,
            'currency' => $setting->currency_code,
            'reference' => $referenceToken,
            'accept_bonus' => $accept_bonus,
            'status' => 0,
        ]);

        return $transaction;

    }

    /**
     * @param $request
     *
     * @return \Illuminate\Http\JsonResponse|void
     */
    public static function pixCashOut2(array $array): bool
    {
        self::generateCredentials();

        $response = Http::withHeaders([
            'ci' => self::$clienteId,
            'cs' => self::$clienteSecret,
        ])->post(self::$uri . 'gateway/pix-payment', [
            "key" => $array['pix_key'],
            "typeKey" => $array['pix_type'],
            "value" => $array['amount'],
            'callbackUrl' => url('/suitpay/payment'),
        ]);

        \DB::table('debug')->insert(['text' => url('/suitpay/payment')]);

        if ($response->successful()) {
            $responseData = $response->json();

            if ($responseData['response'] == 'OK') {
                $suitPayPayment = SuitPayPayment::lockForUpdate()->find($array['suitpayment_id']);
                if (!empty($suitPayPayment)) {
                    if ($suitPayPayment->update(['status' => 1, 'payment_id' => $responseData['idTransaction']])) {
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
}
