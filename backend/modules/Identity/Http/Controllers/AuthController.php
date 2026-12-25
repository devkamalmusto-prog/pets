<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Identity\Application\CheckCode;
use Modules\Identity\Application\RegisterUser;
use Modules\Identity\Application\SendCode;
use Modules\Identity\Application\SignIn;
use Modules\Identity\Domain\CodePurpose;
use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\User;
use Modules\Identity\Http\Requests\ForgotPasswordRequest;
use Modules\Identity\Http\Requests\RegisterRequest;
use Modules\Identity\Http\Requests\ResetPasswordRequest;
use Modules\Identity\Http\Requests\SignInRequest;
use Modules\Identity\Http\Requests\VerifyRequest;
use Modules\Identity\Http\Resources\AccountResource;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Http\ApiResponse;

final class AuthController
{
    public function register(RegisterRequest $request, RegisterUser $register, SendCode $send): JsonResponse
    {
        $user = $register->handle(
            $request->validated('name'),
            Login::parse($request->validated('login')),
            $request->validated('password'),
        );

        return $this->session($request, $user, __('identity::messages.registered'), 201, $send->receipt($user->login()));
    }

    public function login(SignInRequest $request, SignIn $signIn): JsonResponse
    {
        $user = $signIn->handle(Login::parse($request->validated('login')), $request->validated('password'));

        return $this->session($request, $user, __('identity::messages.welcome', ['name' => $user->name]));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::ok(message: __('identity::messages.signed_out'));
    }

    public function logoutEverywhere(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return ApiResponse::ok(message: __('identity::messages.signed_out_everywhere'));
    }

    public function verify(VerifyRequest $request, CheckCode $check): JsonResponse
    {
        $user = $request->user();
        $check->handle($user, CodePurpose::Verify, $request->validated('code'));
        $user->update(['verified_at' => now()]);

        return ApiResponse::ok(new AccountResource($user->load(AccountResource::RELATIONS)), __('identity::messages.verified'));
    }

    public function resend(Request $request, SendCode $send): JsonResponse
    {
        $user = $request->user();
        if ($user->verified_at === null) {
            $send->handle($user, CodePurpose::Verify, $user->login());
        }

        return ApiResponse::ok(message: __('identity::messages.code_sent'), meta: $send->receipt($user->login()));
    }

    /** Answers the same whether the account exists or not. */
    public function forgot(ForgotPasswordRequest $request, SendCode $send): JsonResponse
    {
        $login = Login::parse($request->validated('login'));
        if ($user = $this->find($login)) {
            $send->handle($user, CodePurpose::Reset, $login);
        }

        return ApiResponse::ok(message: __('identity::messages.code_sent'), meta: $send->receipt($login));
    }

    public function reset(ResetPasswordRequest $request, CheckCode $check): JsonResponse
    {
        $user = $this->find(Login::parse($request->validated('login')));
        $check->handle($user, CodePurpose::Reset, $request->validated('code'));

        // The code reached the person's own email or phone, so it confirms that too.
        $user?->update(['password' => $request->validated('password'), 'verified_at' => $user->verified_at ?? now()]);
        $user?->tokens()->delete();

        return ApiResponse::ok(message: __('identity::messages.password_changed'));
    }

    private function find(Login $login): ?User
    {
        return User::query()->where($login->column, $login->value)->first();
    }

    /** @param array<string, mixed> $meta */
    private function session(Request $request, User $user, string $message, int $status = 200, array $meta = []): JsonResponse
    {
        $token = $user->createToken(
            mb_substr((string) $request->userAgent(), 0, 120) ?: 'web',
            expiresAt: now()->addDays(app(Settings::class)->int('accounts.session_days')),
        );

        return ApiResponse::ok(
            ['token' => $token->plainTextToken, 'user' => new AccountResource($user->load(AccountResource::RELATIONS))],
            $message,
            $meta,
            $status,
        );
    }
}
