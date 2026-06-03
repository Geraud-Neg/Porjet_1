<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\OTPMail;
use App\Models\User;
use App\Services\Sms\SmsProviderInterface;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private SmsProviderInterface $smsProvider)
    {
    }

    /**
     * Inscription d'un nouvel utilisateur
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'phone' => 'required|string|unique:users',
            'roles' => 'required|array|min:1',
            'roles.*' => 'in:client,artisan',
            'otp_channel' => 'nullable|in:email,sms',
            'ville' => 'nullable|string',
            'quartier' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors()->all();
            return response()->json([
                'success' => false,
                'message' => implode(' ', $errors),
                'errors' => $validator->errors()
            ], 422);
        }

        $otpChannel = $request->input('otp_channel', $request->filled('email') ? 'email' : 'sms');
        if ($otpChannel === 'email' && !$request->filled('email')) {
            return response()->json([
                'success' => false,
                'message' => 'Une adresse email est requise pour recevoir le code OTP par email.',
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'ville' => $request->ville,
            'quartier' => $request->quartier,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        $roles = $request->roles;

        if (in_array('client', $roles)) {
            \App\Models\Client::create(['user_id' => $user->id]);
            \App\Models\Solde::create(['user_id' => $user->id, 'contexte' => 'client']);
        }

        if (in_array('artisan', $roles)) {
            \App\Models\Artisan::create([
                'user_id' => $user->id,
                'ville' => $request->ville,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'metier' => $request->metier ?? 'Non renseigne',
            ]);
            \App\Models\Solde::create(['user_id' => $user->id, 'contexte' => 'artisan']);
        }

        $otp = $this->refreshOtp($user);
        $sent = $this->sendOtpToUser($user, $otp, $otpChannel);
        $identifier = $otpChannel === 'sms' ? $user->phone : $user->email;

        return response()->json([
            'success' => true,
            'message' => $sent
                ? 'Inscription reussie ! Un code de verification a ete envoye.'
                : 'Inscription reussie, mais l\'envoi du code a echoue. Vous pouvez demander un renvoi.',
            'otp_channel' => $otpChannel,
            'identifier' => $identifier,
            'email' => $user->email,
            'phone' => $user->phone,
            'debug_otp' => config('app.debug') ? $otp : null,
        ], 201);
    }

    /**
     * Verification de l'OTP par email ou telephone.
     */
    public function verifyOTP(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'nullable|string',
            'email' => 'nullable|string',
            'phone' => 'nullable|string',
            'otp' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $identifier = $this->otpIdentifierFromRequest($request);
        if (!$identifier) {
            return response()->json(['success' => false, 'message' => 'Email ou numero de telephone requis.'], 422);
        }

        $user = $this->findUserForOtp($identifier);

        if (!$user || !$user->otp_code || !Hash::check($request->otp, $user->otp_code)) {
            return response()->json(['success' => false, 'message' => 'Code de verification incorrect.'], 401);
        }

        if (!$user->otp_expires_at || Carbon::now()->isAfter($user->otp_expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Le code a expire. Demandez un nouveau code.',
                'expired' => true,
            ], 401);
        }

        $user->otp_code = null;
        $user->otp_expires_at = null;
        $user->email_verified_at = Carbon::now();
        $user->save();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Compte verifie avec succes !',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => $user->getRoles()
            ],
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Renvoie un nouveau code OTP par email ou SMS.
     */
    public function resendOTP(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'nullable|string',
            'email' => 'nullable|string',
            'phone' => 'nullable|string',
            'otp_channel' => 'nullable|in:email,sms',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $identifier = $this->otpIdentifierFromRequest($request);
        if (!$identifier) {
            return response()->json(['success' => false, 'message' => 'Email ou numero de telephone requis.'], 422);
        }

        $user = $this->findUserForOtp($identifier);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Aucun compte trouve pour cet identifiant.'], 404);
        }

        if ($user->email_verified_at) {
            return response()->json(['success' => true, 'message' => 'Ce compte est deja verifie.']);
        }

        $otpChannel = $request->input('otp_channel')
            ?: ($this->looksLikeEmail($identifier) ? 'email' : 'sms');

        if ($otpChannel === 'email' && !$user->email) {
            return response()->json(['success' => false, 'message' => 'Aucune adresse email disponible pour ce compte.'], 422);
        }

        $otp = $this->refreshOtp($user);
        $sent = $this->sendOtpToUser($user, $otp, $otpChannel);

        return response()->json([
            'success' => $sent,
            'message' => $sent ? 'Nouveau code OTP envoye.' : 'Impossible d\'envoyer le code OTP pour le moment.',
            'otp_channel' => $otpChannel,
            'identifier' => $otpChannel === 'sms' ? $user->phone : $user->email,
            'debug_otp' => config('app.debug') ? $otp : null,
        ], $sent ? 200 : 500);
    }

    /**
     * Connexion
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Champs requis manquants',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)
                    ->orWhere('phone', $request->email)
                    ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Identifiants incorrects'
            ], 401);
        }

        if (!$user->isAdmin() && is_null($user->email_verified_at)) {
            $otpChannel = $user->email ? 'email' : 'sms';
            return response()->json([
                'success' => false,
                'message' => 'Votre compte n\'est pas encore verifie. Veuillez valider le code OTP avant de vous connecter.',
                'requires_verification' => true,
                'identifier' => $user->email ?: $user->phone,
                'email' => $user->email,
                'phone' => $user->phone,
                'otp_channel' => $otpChannel,
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Connexion reussie !',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => $user->getRoles()
            ],
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Deconnexion
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Deconnexion reussie'
        ]);
    }

    private function refreshOtp(User $user): string
    {
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->otp_code = Hash::make($otp);
        $user->otp_expires_at = Carbon::now()->addMinutes(10);
        $user->save();

        return $otp;
    }

    private function sendOtpToUser(User $user, string $otp, string $channel): bool
    {
        try {
            if ($channel === 'sms') {
                return $this->smsProvider->sendOTP($user->phone, $otp);
            }

            Mail::to($user->email)->send(new OTPMail($user->name, $otp));
            return true;
        } catch (\Throwable $e) {
            Log::error('Erreur envoi OTP: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'channel' => $channel,
            ]);
            return false;
        }
    }

    private function otpIdentifierFromRequest(Request $request): ?string
    {
        return $request->input('identifier')
            ?: $request->input('email')
            ?: $request->input('phone');
    }

    private function findUserForOtp(string $identifier): ?User
    {
        $identifier = trim($identifier);

        return User::where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();
    }

    private function looksLikeEmail(string $identifier): bool
    {
        return filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
    }
}