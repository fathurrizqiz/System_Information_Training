<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\NoHpKaryawan;
use App\Models\User;
use App\Notifications\PasswordResetLinkNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ForgotPasswordController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('auth/EmailConfirm', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        $email = Str::lower(trim($validated['email']));
        $employee = NoHpKaryawan::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNotNull('nrp')
            ->first();
        $user = $employee
            ? User::query()->where('nrp', $employee->nrp)->first()
            : null;

        if ($user) {
            $existingToken = DB::table('password_reset_tokens')
                ->where('nrp', $user->nrp)
                ->first();
            $throttle = (int) config('auth.passwords.users.throttle', 60);
            $canSend = !$existingToken
                || !$existingToken->created_at
                || Carbon::parse($existingToken->created_at)
                    ->addSeconds($throttle)
                    ->isPast();

            if ($canSend) {
                $token = Str::random(64);

                DB::table('password_reset_tokens')->updateOrInsert(
                    ['nrp' => $user->nrp],
                    [
                        'token' => Hash::make($token),
                        'created_at' => now(),
                    ],
                );

                Notification::route('mail', $employee->email)->notify(
                    new PasswordResetLinkNotification(
                        $token,
                        $employee->email,
                        (int) config('auth.passwords.users.expire', 60),
                    ),
                );
            }
        }

        return to_route('password.request')->with(
            'status',
            'Jika email tersebut terdaftar, tautan reset kata sandi akan dikirim.',
        );
    }

    public function showResetForm(Request $request, string $token): Response|RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        if (!$this->findUserWithValidToken($validated['email'], $token)) {
            return to_route('password.request')->withErrors([
                'email' => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        return Inertia::render('auth/ResetPassword', [
            'email' => $validated['email'],
            'token' => $token,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = $this->findUserWithValidToken($validated['email'], $validated['token']);

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')
            ->where('nrp', $user->nrp)
            ->delete();

        event(new PasswordReset($user));

        // return to_route('login')->with('status', 'Kata sandi berhasil direset.');
        // return redirect()->with('status', 'Kata sandi berhasil direset. Silakan login dengan kata sandi baru Anda.');
    }

    private function findUserWithValidToken(string $email, string $token): ?User
    {
        $employee = NoHpKaryawan::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower(trim($email))])
            ->whereNotNull('nrp')
            ->first();

        if (!$employee) {
            return null;
        }

        $user = User::query()->where('nrp', $employee->nrp)->first();

        if (!$user) {
            return null;
        }

        $resetToken = DB::table('password_reset_tokens')
            ->where('nrp', $user->nrp)
            ->first();

        if (!$resetToken || !$resetToken->created_at) {
            return null;
        }

        $expires = (int) config('auth.passwords.users.expire', 60);

        if (Carbon::parse($resetToken->created_at)->addMinutes($expires)->isPast()) {
            return null;
        }

        return Hash::check($token, $resetToken->token) ? $user : null;
    }
}
