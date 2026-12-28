<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_portal_user_is_sent_to_the_verification_prompt(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'customer']);

        $this->actingAs($user)->get(route('customer.discover'))
            ->assertRedirect(route('verification.notice'));

        $this->get(route('verification.notice'))->assertOk()->assertSee('Verify your email');
    }

    public function test_user_can_resend_and_complete_email_verification(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['role' => 'customer']);

        $this->actingAs($user)->post(route('verification.send'))
            ->assertRedirect()->assertSessionHas('status');
        Notification::assertSentTo($user, VerifyEmail::class);

        $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->get($verificationUrl)->assertRedirect('/customer/discover');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }
}
