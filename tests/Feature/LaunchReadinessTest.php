<?php
namespace Tests\Feature;

use App\Models\{User,MobileToken};
use App\Services\Members\Accounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Notification,Password,URL,Hash};
use Illuminate\Auth\Notifications\{VerifyEmail,ResetPassword};
use Tests\TestCase;

class LaunchReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_can_be_closed_without_affecting_public_browsing(): void
    {
        config(['donghua.registration_enabled'=>false]);
        $this->get('/register')->assertForbidden();
        $this->postJson('/api/v1/auth/register',[])->assertForbidden();
        $this->get('/')->assertOk()->assertHeader('Cache-Control','no-store, private');
    }

    public function test_robots_only_advertises_the_production_sitemap(): void
    {
        config(['app.url'=>'https://test.hostingersite.com','seo.public_host'=>'test.hostingersite.com','seo.indexing_enabled'=>true]);
        $this->get('https://test.hostingersite.com/robots.txt')->assertOk()->assertDontSee('Sitemap:');
        config(['app.url'=>'https://example.test','seo.public_host'=>'example.test','seo.indexing_enabled'=>true]);
        $this->get('https://example.test/robots.txt')->assertOk()->assertSee('Sitemap: https://example.test/sitemap.xml',false);
        $this->get('https://other.test/robots.txt')->assertOk()->assertDontSee('Sitemap:');
    }

    public function test_verification_requires_signed_link_and_password_reset_revokes_tokens(): void
    {
        config(['donghua.account_mail_enabled'=>true,'mail.default'=>'smtp','app.url'=>'https://example.test']);
        Notification::fake();
        $u=User::factory()->unverified()->create(['password'=>'Old-password-12345']);
        $this->actingAs($u)->post('/account/resend-verification')->assertRedirect();
        Notification::assertSentTo($u,VerifyEmail::class);
        $this->get('/verify-email/'.$u->id.'/'.sha1($u->email))->assertForbidden();
        $path=URL::temporarySignedRoute('verification.verify',now()->addMinutes(15),['id'=>$u->id,'hash'=>sha1($u->email)],absolute:false);
        $this->get($path)->assertRedirect();
        $this->assertNotNull($u->fresh()->email_verified_at);
        $token=Accounts::token($u,'test')['token'];
        $this->post('/forgot-password',['email'=>$u->email])->assertRedirect();
        Notification::assertSentTo($u,ResetPassword::class);
        $resetToken=Password::broker()->createToken($u);
        $this->post('/reset-password',['email'=>$u->email,'token'=>$resetToken,'password'=>'New-password-12345','password_confirmation'=>'New-password-12345'])->assertRedirect(route('member.login'));
        $this->assertTrue(Hash::check('New-password-12345',$u->fresh()->password));
        $this->getJson('/api/v1/me',['Authorization'=>'Bearer '.$token])->assertUnauthorized();
    }

    public function test_launch_checks_fail_on_temporary_host(): void
    {
        config(['app.url'=>'https://test.hostingersite.com','seo.public_host'=>'test.hostingersite.com','seo.indexing_enabled'=>true]);
        $this->artisan('donghua:check',['--launch'=>true])->assertFailed();
    }
}
