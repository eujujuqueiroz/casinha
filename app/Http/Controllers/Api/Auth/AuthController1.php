<?php

namespace App\Http\Controllers\Api\Auth;

use App\Models\SpinRuns;
use App\Models\Setting;
use App\Models\Wallet;
use App\Traits\Affiliates\AffiliateHistoryTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use AffiliateHistoryTrait;

    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth.jwt', ['except' => ['login', 'register', 'submitForgetPassword', 'submitResetPassword']]);
    }

    /**
     * @return \Illuminate\Http\JsonResponse
     */
    public function verify()
    {
        return response()->json(auth('api')->user());
    }

    /**
     * Get a JWT via given credentials.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
{
    try {
        // Validar entrada
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        // Sanitizar o número de telefone
        $phone = preg_replace('/\D/', '', $request->input('phone')); // Remove todos os caracteres não numéricos

        // Capturar credenciais
        $credentials = [
            'phone' => $phone,
            'password' => $request->input('password'),
        ];
        \Log::info('Tentativa de login com', ['phone' => $credentials['phone']]);

        // Tentar autenticar
        if (!$token = auth('api')->attempt($credentials)) {
            \Log::warning('Falha na autenticação', ['credentials' => $credentials]);
            return response()->json(['error' => 'Credenciais incorretas'], 400);
        }

        \Log::info('Autenticação bem-sucedida', ['token' => $token]);

        return $this->respondWithToken($token);
    } catch (JWTException $e) {
        \Log::error('Erro ao criar token JWT', ['exception' => $e]);
        return response()->json(['error' => 'Não foi possível criar o token'], 500);
    } catch (\Exception $e) {
        \Log::error('Erro inesperado no login', [
            'exception' => $e->getMessage(),
            'request' => $request->all()
        ]);
        return response()->json(['error' => 'Erro inesperado no login'], 500);
    }
}

    
    

    /**
     * Register a new user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        try {
            $setting = \Helper::getSetting();
    
            $rules = [
                'name'          => 'required|string',
                'phone'         => 'required|string|unique:users|max:30',
                'password'      => ['required', 'confirmed', Rules\Password::min(6)],
                'email'         => 'nullable|email',
                'term_a'        => 'required',
                'agreement'     => 'required',
            ];
    
            $validator = \Validator::make($request->all(), $rules);
    
            if ($validator->fails()) {
                \Log::error('Validação de registro falhou', ['errors' => $validator->errors()]);
                return response()->json($validator->errors(), 400);
            }
    
            $userData = $request->only(['name', 'password', 'email', 'phone', 'cpf']);
            $userData['phone'] = \Helper::soNumero($userData['phone']);
            $userData['email'] = $request->input('email') ?? null;
            $userData['password'] = Hash::make($request->input('password')); // Hash da senha
    
            \Log::info('Dados do usuário para registro', ['userData' => $userData]);
    
            // Criando dados do afiliado
            $userData['affiliate_revenue_share']    = $setting->revshare_percentage;
            $userData['affiliate_cpa']              = $setting->cpa_value;
            $userData['affiliate_baseline']         = $setting->cpa_baseline;
    
            // Criar o usuário
            $user = User::create($userData);
            \Log::info('Usuário criado', ['user_id' => $user->id]);
    
            if (isset($request->reference_code) && !empty($request->reference_code)) {
                $checkAffiliate = User::where('inviter_code', $request->reference_code)->first();
                if (!empty($checkAffiliate)) {
                    if ($checkAffiliate->affiliate_revenue_share > 0 || $checkAffiliate->affiliate_cpa > 0) {
                        $user->update(['inviter' => $checkAffiliate->id]);
                        self::saveAffiliateHistory($user);
                    }
                }
            }
    
            // Criar a carteira do usuário
            $this->createWallet($user);
    
            // Processar spin token, se houver
            if ($setting->disable_spin) {
                if (!empty($request->spin_token)) {
                    try {
                        $str = base64_decode($request->spin_token);
                        $obj = json_decode($str);
    
                        $spin_run = SpinRuns::where([
                            'key'   => $obj->signature,
                            'nonce' => $obj->nonce
                        ])->first();
    
                        $data = $spin_run->prize;
                        $obj = json_decode($data);
                        $value = $obj->value;
    
                        Wallet::where('user_id', $user->id)->increment('balance_bonus', $value);
    
                    } catch (\Exception $e) {
                        \Log::error('Erro ao processar spin token', ['exception' => $e]);
                        return response()->json(['error' => $e->getMessage()], 400);
                    }
                }
            }
    
            // Autenticar o usuário após o registro
            $credentials = ['phone' => $userData['phone'], 'password' => $request->input('password')];
            if (!$token = auth('api')->attempt($credentials)) {
                \Log::error('Falha na autenticação após registro', ['phone' => $request->phone]);
                return response()->json(['error' => 'Unauthorized'], 401);
            }
    
            \Log::info('Usuário autenticado após registro', ['user_id' => $user->id]);
    
            return $this->respondWithToken($token);
    
        } catch (\Exception $e) {
            \Log::error('Erro no registro', ['exception' => $e]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * @param $user
     * @return void
     */
    private function createWallet($user)
    {
        $setting = \Helper::getSetting();

        Wallet::create([
            'user_id'   => $user->id,
            'currency'  => $setting->currency_code,
            'symbol'    => $setting->prefix,
            'active'    => 1
        ]);
    }

    /**
     * Get the authenticated User.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        return response()->json(auth('api')->user());
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        auth('api')->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        return $this->respondWithToken(auth('api')->refresh());
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function submitForgetPassword(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|exists:users,phone',
        ]);

        $token = Str::random(5);

        $psr = DB::table('password_reset_tokens')->where('phone', $request->phone)->first();
        if (!empty($psr)) {
            DB::table('password_reset_tokens')->where('phone', $request->phone)->delete();
        }

        DB::table('password_reset_tokens')->insert([
            'phone' => $request->phone,
            'token' => $token,
            'created_at' => Carbon::now()
        ]);

        // Enviar o token por SMS ou outro método
        // \Mail::send(...);

        return response()->json(['status' => true, 'message' => 'Enviamos seu token de redefinição de senha!'], 200);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function submitResetPassword(Request $request)
    {
        try {
            $request->validate([
                'phone' => 'required|string|exists:users,phone',
                'password' => 'required|string|min:6|confirmed',
                'password_confirmation' => 'required',
                'token' =>'required',
            ]);

            $checkToken = DB::table('password_reset_tokens')->where('token', $request->token)->first();
            if (!empty($checkToken)) {
                $user = User::where('phone', $request->phone)->first();
                if (!empty($user)) {
                    if ($user->update(['password' => bcrypt($request->password)])) {
                        DB::table('password_reset_tokens')->where(['phone' => $request->phone])->delete();
                        return response()->json(['status' => true, 'message' => 'Sua senha foi alterada!'], 200);
                    } else {
                        return response()->json(['error' => 'Erro ao atualizar senha'], 400);
                    }
                } else {
                    return response()->json(['error' => 'Número de telefone não é válido!'], 400);
                }
            }

            return response()->json(['error' => 'Token não é válido!'], 400);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get the token array structure.
     *
     * @param string $token
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function respondWithToken(string $token)
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'user' => auth('api')->user(),
            'expires_in' => time() + 3600 // Token expira em 1 hora
            //'expires_in' => auth('api')->factory()->getTTL() * 60 // Ajuste conforme necessário
        ]);
    }
}
