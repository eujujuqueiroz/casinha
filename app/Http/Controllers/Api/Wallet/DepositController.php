<?php

namespace App\Http\Controllers\Api\Wallet;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Traits\Gateways\DigitoPayTrait;
use App\Traits\Gateways\MercadoPagoTrait;
use App\Traits\Gateways\SharkPayTrait;
use App\Traits\Gateways\SuitpayTrait;
use App\Traits\Gateways\SuitpayTrait2;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepositController extends Controller
{
    use SuitpayTrait, SharkPayTrait, MercadoPagoTrait, DigitoPayTrait,SuitpayTrait2;

    /**
     * @param Request $request
     * @return array|false[]
     */
    public function submitPayment(Request $request)
    {

        switch ($request->gateway) {
            case 'suitpay':
                return self::requestQrcode($request);
            case 'digitopay':
                    return self::digitoPayRequestQrcode($request);
            case 'mercadopago':
                    return self::requestQrcodeMercadoPago($request);
            case 'sharkpay':
                    return self::requestQrcodeSharkPay($request);
        }
    }
 
    /**
     * Show the form for creating a new resource.
     */
    public function consultStatusTransactionPix(Request $request)
    {
        return self::consultStatusTransaction($request);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $deposits = Deposit::whereUserId(auth('api')->id())->paginate();
        return response()->json(['deposits' => $deposits], 200);
    }
    protected function getDepositCounter()
    {
        
        $depositCounter = DB::table('settings')->value('deposit_counter');

        return (int) $depositCounter;
    }

    /**
     * Get the deposit threshold from the settings.
     *
     * @return int
     */
    protected function getDepositThreshold()
    {
        
        $depositThreshold = DB::table('settings')->value('deposit_threshold');

        return (int) $depositThreshold;
    }

}
