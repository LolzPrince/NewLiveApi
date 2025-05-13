<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\VerificationCodeMail;
use Illuminate\Support\Carbon;

class UserController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate(
            ['name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'phone' => 'required|digits:10|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'checked' => 'required']);

        // Проверяем существование пользователя
        $user = User::where('email', $validated['email'])->first();

        if ($user) {
            // Если пользователь не подтвердил email
            if (!$user->email_verified) {
                // Проверяем, не истек ли срок действия предыдущего кода
                if ($user->verification_expires_at && $user->verification_expires_at->gt(now())) {
                    return response()->json([
                        'message' => 'На этот email уже был отправлен код подтверждения',
                        'requires_verification' => true,
                        'verification_token' => $this->createVerificationToken($user),
                    ], 200);
                }

                // Обновляем данные пользователя и отправляем новый код
                $user->update([
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'password' => bcrypt($validated['password']),
                ]);

                $verificationCode = $user->generateVerificationCode();
                $this->sendVerificationCode($user, $verificationCode);

                return response()->json([
                    'message' => 'Новый код подтверждения отправлен',
                    'requires_verification' => true,
                    'verification_token' => $this->createVerificationToken($user),
                ], 200);
            }

            return response()->json(['error' => 'Пользователь с таким email уже существует'], 422);
        }

        // Создаем нового пользователя
        $token = Str::random(27);
        $data = $request->all(["name", "email", "phone"]);
        $data['token'] = $token;
        $data['password'] = Hash::make($request->get('password'));
        $user = User::create($data);

        $verificationCode = $user->generateVerificationCode();
        $this->sendVerificationCode($user, $verificationCode);
        $user->save();

        return response()->json([
            'message' => 'Код подтверждения отправлен',
            'requires_verification' => true,
            'verification_token' => $this->createVerificationToken($user),
        ], 201);
    }
    public function verify(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
            'token' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->firstOrFail();

        if (!$this->validateVerificationToken($user, $request->token)) {
            return response()->json(['error' => 'Invalid token'], 401);
        }

        if ($user->hasExceededVerificationAttempts()) {
            return response()->json(['error' => 'Too many attempts. Please request a new code.'], 429);
        }

        if ($user->verification_code !== $request->code) {
            $user->incrementVerificationAttempts();
            return response()->json(['error' => 'Invalid verification code'], 422);
        }

        // Проверяем, не устарел ли код (например, 15 минут)
        if ($user->verification_code_sent_at->diffInMinutes(Carbon::now()) > 15) {
            return response()->json(['error' => 'Verification code expired'], 422);
        }

        $user->markEmailAsVerified();
        $token = $user->token;

        return response()->json([
            'message' => 'Email verified successfully',
            'token' => $token,
            'user_id' => $user->id,
        ]);
    }

    public function resend(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->firstOrFail();

        // Если email уже подтвержден
        if ($user->email_verified) {
            return response()->json(['error' => 'Email уже подтвержден'], 400);
        }

        $verificationCode = $user->generateVerificationCode();
        $this->sendVerificationCode($user, $verificationCode);

        return response()->json([
            'message' => 'Новый код подтверждения отправлен',
            'verification_token' => $this->createVerificationToken($user),
        ]);
    }

    protected function sendVerificationCode(User $user, string $code)
    {
        Mail::to($user->email)->send(new VerificationCodeMail($code));
    }

    protected function createVerificationToken(User $user): string
    {
        return hash('sha256', $user->id . $user->email . config('app.key'));
    }

    protected function validateVerificationToken(User $user, string $token): bool
    {
        return $token === $this->createVerificationToken($user);
    }
    function auth(Request $request){
        $validate = Validator::make($request->all(), [
            'phone' => 'required|digits:10',
            'password' => 'required']);
        if ($validate->fails()){
            return response()->json(["error"=>["errors"=>$validate->errors()]], 400);
        }
        $token = Str::random(27);
        $user = User::where('phone', $request->get('phone'))->first();
        if ($user && Hash::check($request->get('password'), $user->password)) {
            $user->token = $token;
            $user->save();
            return response(['token' => $token, 'user_id' => $user->id]);
        }
        return response()->json(['message' => 'Неверный номер телефона или пароль',
            "error"=>["errors"=>['password'=>['Неверный номер телефона или пароль']]]], 401);
    }
    public function requestPasswordReset(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users',
        ]);

        $user = User::where('email', $request->email)->first();

        // Генерируем код и токен
        $resetCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $resetToken = $this->createPasswordResetToken($user);

        $user->update([
            'password_reset_code' => $resetCode,
            'password_reset_code_sent_at' => now(),
            'password_reset_attempts' => 0,
            'password_reset_token' => $resetToken,
        ]);

        Mail::to($user->email)->send(new VerificationCodeMail($resetCode));

        return response()->json([
            'message' => 'Код сброса пароля отправлен на вашу почту',
            'reset_token' => $resetToken,
            'expires_in' => 900 // 15 минут в секундах
        ]);
    }

    public function verifyPasswordResetCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users',
            'code' => 'required|string|size:6',
            'reset_token' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        // Проверка токена
        if (!$this->validatePasswordResetToken($user, $request->reset_token)) {
            return response()->json(['error' => 'Неверный токен сброса'], 401);
        }

        // Проверка попыток
        if ($user->password_reset_attempts >= 5) {
            return response()->json([
                'error' => 'Слишком много попыток. Запросите новый код.',
                'retry_after' => 3600 // 1 час в секундах
            ], 429);
        }

        // Проверка кода
        if (!hash_equals($user->password_reset_code, $request->code)) {
            $user->increment('password_reset_attempts');
            return response()->json([
                'error' => 'Неверный код сброса',
                'attempts_left' => 5 - $user->password_reset_attempts
            ], 422);
        }

        // Проверка срока действия
        if ($user->password_reset_code_sent_at->diffInMinutes(now()) > 15) {
            return response()->json(['error' => 'Срок действия кода истек'], 410);
        }

        // Генерация финального токена
        $accessToken = Str::random(64);
        $user->update([
            'password_reset_verified_at' => now(),
            'password_reset_access_token' => hash('sha256', $accessToken),
            'password_reset_access_token_expires_at' => now()->addHour(),
        ]);

        return response()->json([
            'message' => 'Код подтвержден',
            'password_reset_token' => $accessToken,
            'expires_in' => 3600 // 1 час в секундах
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users',
            'password' => 'required|string|min:8|confirmed',
            'password_reset_token' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        // Проверка токена
        if (!$user->password_reset_verified_at ||
            !hash_equals($user->password_reset_access_token, hash('sha256', $request->password_reset_token))) {
            return response()->json(['error' => 'Неверный токен сброса пароля'], 401);
        }

        // Проверка срока действия
        if ($user->password_reset_access_token_expires_at < now()) {
            return response()->json(['error' => 'Срок действия токена истек'], 410);
        }

        // Обновление пароля
        $user->update([
            'password' => Hash::make($request->password),
            'password_reset_code' => null,
            'password_reset_code_sent_at' => null,
            'password_reset_attempts' => 0,
            'password_reset_token' => null,
            'password_reset_verified_at' => null,
            'password_reset_access_token' => null,
            'password_reset_access_token_expires_at' => null,
        ]);

        return response()->json(['message' => 'Пароль успешно изменен']);
    }

    protected function createPasswordResetToken(User $user): string
    {
        $plainToken = Str::random(64);
        $hashedToken = hash('sha256', $user->id . $user->email . $plainToken . config('app.key'));

        $user->update(['password_reset_token_plain' => $plainToken]);

        return $hashedToken;
    }

    protected function validatePasswordResetToken(User $user, string $token): bool
    {
        $expectedToken = hash('sha256', $user->id . $user->email . $user->password_reset_token_plain . config('app.key'));
        return hash_equals($expectedToken, $token);
    }
    function getUser(Request $request){
        $user = User::where('token', $request->get('token'))->first();
        if (is_null($user)){
            return response()->json([
                "message"=>"Unauthorized"
            ], status: 401);
        }
        $user->ann_count = Announcement::where('user_id', $user->id)->count();
        $user->fin_count = Announcement::where('user_id', $user->id)->where('status_id', 3)->count();
        return response()->json($user);
    }
}
