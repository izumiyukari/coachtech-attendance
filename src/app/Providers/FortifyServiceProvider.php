<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 会員登録後はメール認証画面へ遷移
        $this->app->singleton(RegisterResponseContract::class, fn() => new class implements RegisterResponseContract {
            public function toResponse($request)
            {
                return redirect()->route('verification.notice');
            }
        });

        // ログイン後の遷移先を権限ごとに切り替え
        $this->app->singleton(LoginResponseContract::class, fn() => new class implements LoginResponseContract {
            public function toResponse($request)
            {
                $user = $request->user();

                if (!$user) {
                    return redirect('/login');
                }

                if ($user->role === User::ROLE_ADMIN) {
                    return redirect()->intended(route('admin.attendance.list'));
                }

                if (!$user->hasVerifiedEmail()) {
                    return redirect()->route('verification.notice');
                }
                return redirect()->intended(route('attendance.index'));
            }
        });

        // ログアウト時はログイン画面へ遷移
        $this->app->singleton(LogoutResponseContract::class, fn() => new class implements LogoutResponseContract {
            public function toResponse($request)
            {
                return str_contains($request->fullUrl(), 'admin')
                    || str_contains(url()->previous(), 'admin')
                    ? redirect('/admin/login')
                    : redirect('/login');
            }
        });
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::none()->by($request->email.$request->ip());
        });

        // ログイン画面切り替え
        Fortify::loginView(function () {
            if (request()->is('admin/*') || request()->is('admin')) {
                return view('admin.login');
            }
            return view('auth.login');
        });

        Fortify::registerView(fn() => view('auth.register'));

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // 認証処理
        Fortify::authenticateUsing(function (Request $request) {
            $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required'],
                'login_type' => ['nullable'],
            ], [
                'email.required' => 'メールアドレスを入力してください',
                'email.email'    => 'メールアドレスはメール形式で入力してください',
                'password.required' => 'パスワードを入力してください',
            ]);

            $user = User::where('email', $request->email)->first();

            if ($user && Hash::check($request->password, $user->password)) {
                $isAdminLogin = ($request->input('login_type') === 'admin');
                $isUserAdmin = ($user->role === User::ROLE_ADMIN);

                if ($isAdminLogin === $isUserAdmin) {
                    return $user;
                }
            }

            throw ValidationException::withMessages([
                'email' => 'ログイン情報が登録されていません',
            ]);
        });
    }
}