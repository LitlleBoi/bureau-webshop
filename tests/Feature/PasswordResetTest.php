<?php

namespace Tests\Feature;

use App\Mail\PasswordReset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'employee'): User
    {
        return User::create(['name' => 'Jan', 'email' => 'jan@example.com', 'password' => 'oudwachtwoord', 'role' => $role]);
    }

    private function passwords(string $token, array $extra = []): array
    {
        return $extra + ['token' => $token, 'email' => 'jan@example.com', 'password' => 'nieuw123', 'password_confirmation' => 'nieuw123'];
    }

    public function test_klant_kan_nieuw_wachtwoord_kiezen(): void
    {
        Mail::fake();
        $user = $this->user();
        $this->get('/inloggen')->assertSee('Wachtwoord vergeten?');
        $this->get('/wachtwoord-vergeten')->assertOk();
        $this->post('/wachtwoord-vergeten', ['email' => $user->email])->assertSessionHas('success');

        $url = null;
        Mail::assertSent(PasswordReset::class, function (PasswordReset $mail) use (&$url) {
            $url = $mail->resetUrl;
            $mail->assertSeeInHtml('60 minuten');
            $mail->assertSeeInText($url);

            return $mail->hasTo('jan@example.com');
        });
        $this->get($url)->assertOk()->assertSee('jan@example.com');

        $token = basename(parse_url($url, PHP_URL_PATH));
        $this->post('/wachtwoord-herstellen', $this->passwords($token, ['password_confirmation' => 'anders1']))->assertSessionHasErrors('password');
        $this->post('/wachtwoord-herstellen', $this->passwords($token))->assertRedirect('/inloggen');
        $this->assertTrue(Hash::check('nieuw123', $user->fresh()->password));

        // Link werkt maar één keer
        $this->post('/wachtwoord-herstellen', $this->passwords($token, ['password' => 'weer1234', 'password_confirmation' => 'weer1234']))->assertSessionHas('error');
        $this->assertTrue(Hash::check('nieuw123', $user->fresh()->password));

        $this->post('/inloggen', ['email' => 'jan@example.com', 'password' => 'nieuw123'])->assertRedirect('/account');
    }

    public function test_verlopen_link_werkt_niet(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/wachtwoord-herstellen', $this->passwords($token))->assertSessionHas('error');
        $this->assertTrue(Hash::check('oudwachtwoord', $user->fresh()->password));
    }

    public function test_onbekend_adres_en_beheerder_krijgen_geen_mail_maar_dezelfde_melding(): void
    {
        Mail::fake();
        $admin = $this->user('admin');
        $a = $this->post('/wachtwoord-vergeten', ['email' => 'niemand@example.com'])->getSession()->get('success');
        $b = $this->post('/wachtwoord-vergeten', ['email' => $admin->email])->getSession()->get('success');
        $this->assertNotNull($a);
        $this->assertSame($a, $b);
        Mail::assertNothingSent();

        $this->post('/wachtwoord-herstellen', $this->passwords(Password::createToken($admin)))->assertSessionHas('error');
        $this->assertTrue(Hash::check('oudwachtwoord', $admin->fresh()->password));
    }

    public function test_mislukte_mail_geeft_foutmelding(): void
    {
        $this->user();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'logging.default' => 'null']);
        $this->post('/wachtwoord-vergeten', ['email' => 'jan@example.com'])->assertSessionHas('error');
        $this->assertDatabaseEmpty('password_reset_tokens');
    }

    public function test_beheerder_kan_wachtwoord_via_terminal_wijzigen(): void
    {
        $admin = $this->user('admin');
        $this->artisan('user:password', ['email' => $admin->email])
            ->expectsQuestion('Nieuw wachtwoord (minimaal 6 tekens, je ziet niet wat je typt)', 'nieuw123')
            ->assertSuccessful();
        $this->assertTrue(Hash::check('nieuw123', $admin->fresh()->password));
    }
}
