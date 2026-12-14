<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;

it('runs in Bahasa Melayu', function () {
    expect(app()->getLocale())->toBe('ms')
        ->and(config('app.timezone'))->toBe('Asia/Kuala_Lumpur');
});

it('uses Malay for the toast messages the controllers send', function () {
    expect(__('Profile updated.'))->toBe('Profil telah dikemas kini.')
        ->and(__('Password updated.'))->toBe('Kata laluan telah dikemas kini.');
});

it('writes the password reset email in Malay', function () {
    $user = User::factory()->create();
    $mail = (new ResetPassword('token'))->toMail($user);

    expect($mail->subject)->toBe('Tetapkan semula kata laluan anda')
        ->and($mail->actionText)->toBe('Tetapkan semula kata laluan')
        ->and($mail->introLines[0])->toContain('permintaan tetapan semula kata laluan')
        ->and($mail->outroLines[1])->toContain('tiada tindakan lanjut diperlukan');
});

it('writes the email verification email in Malay', function () {
    $user = User::factory()->unverified()->create();
    $mail = (new VerifyEmail)->toMail($user);

    expect($mail->subject)->toBe('Sahkan alamat emel anda')
        ->and($mail->actionText)->toBe('Sahkan alamat emel');
});

it('reports validation errors in Malay with Malay field names', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), ['name' => '', 'email' => 'bukan-emel'])
        ->assertSessionHasErrors([
            'name' => 'nama diperlukan.',
            'email' => 'emel mesti alamat emel yang sah.',
        ]);
});
