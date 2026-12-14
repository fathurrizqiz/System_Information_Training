<?php

use App\Models\NoHpKaryawan;
use App\Models\User;
use App\Notifications\PasswordResetLinkNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function createResettableUser(string $nrp, string $email): User
{
    $user = User::create([
        'name' => 'Test User',
        'nrp' => $nrp,
        'password' => 'OldPassword123!',
    ]);

    NoHpKaryawan::create([
        'nama' => 'Test User',
        'nomor_wa' => '628123456789',
        'nrp' => $nrp,
        'email' => $email,
    ]);

    return $user;
}

test('reset password page can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk()->assertInertia(
        fn($page) => $page->component('auth/EmailConfirm'),
    );
});

test('reset link is sent to the email associated with the user NRP', function () {
    Notification::fake();

    createResettableUser('10001', 'employee@example.com');

    $response = $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'EMPLOYEE@example.com']);

    $response->assertRedirect(route('password.request'))
        ->assertSessionHas('status');

    $token = null;
    Notification::assertSentOnDemand(
        PasswordResetLinkNotification::class,
        function ($notification, $channels) use (&$token) {
            $token = $notification->token;

            return in_array('mail', $channels, true);
        },
    );

    expect($token)->not->toBeNull();
    expect(DB::table('password_reset_tokens')->where('nrp', '10001')->exists())->toBeTrue();
});

test('password reset email uses the system logo branding', function () {
    $notification = new PasswordResetLinkNotification(
        'test-token',
        'employee@example.com',
        60,
    );

    $mail = $notification->toMail((object) []);
    $html = view($mail->view, $mail->viewData)->render();

    expect($mail->view)->toBe('email.password-reset')
        ->and($mail->viewData['logoUrl'])->toContain('diklat_template/logo_sistem/icon_baru.png')
        ->and($html)->toContain('src="' . $mail->viewData['logoUrl'] . '"')
        ->and($mail->viewData['resetUrl'])->toContain('/reset-password/test-token')
        ->and($mail->viewData['expires'])->toBe(60);
});

test('unknown email gets the same generic response without a notification', function () {
    Notification::fake();

    $response = $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'unknown@example.com']);

    $response->assertRedirect(route('password.request'))
        ->assertSessionHas('status');

    Notification::assertNothingSent();
});

test('password can be reset with a valid token', function () {
    Notification::fake();

    $user = createResettableUser('10002', 'reset@example.com');

    $this->post(route('password.email'), ['email' => 'reset@example.com']);

    $token = null;
    Notification::assertSentOnDemand(
        PasswordResetLinkNotification::class,
        function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        },
    );

    $response = $this->post(route('password.store'), [
        'token' => $token,
        'email' => 'reset@example.com',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
    expect(DB::table('password_reset_tokens')->where('nrp', '10002')->exists())->toBeFalse();
});

test('password cannot be reset with an invalid token', function () {
    $user = createResettableUser('10003', 'invalid@example.com');
    $oldPassword = $user->password;

    $response = $this->post(route('password.store'), [
        'token' => 'invalid-token',
        'email' => 'invalid@example.com',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ]);

    $response->assertSessionHasErrors('email');
    expect($user->fresh()->password)->toBe($oldPassword);
});