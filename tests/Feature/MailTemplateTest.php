<?php

namespace Tests\Feature;

use App\Mail\CodeAssigned;
use App\Mail\OrderReadyForPickup;
use App\Mail\Welcome;
use App\Models\Claim;
use App\Models\MailTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailTemplateTest extends TestCase
{
    use RefreshDatabase;

    private array $texts = [
        'subject' => 'Hoi {naam}',
        'body_top' => "Dag {naam},\n\n**Let op** <script>alert(1)</script>",
        'body_bottom' => 'Groetjes',
    ];

    private function user(string $role): User
    {
        return User::create(['name' => 'Test', 'email' => "$role@example.com", 'password' => 'geheim123', 'role' => $role]);
    }

    public function test_admin_kan_tekst_bewerken_en_mail_gebruikt_die(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin/mails')->assertOk()->assertSee('Persoonlijke code');
        $this->get('/admin/mails/code-assigned')->assertOk()->assertSee('{naam}');
        $this->post('/admin/mails/code-assigned', $this->texts)->assertSessionHasNoErrors()->assertRedirect();

        $mail = new CodeAssigned('Jan <b>', ['ABCD1234'], 1);
        $mail->assertHasSubject('Hoi Jan <b>');
        $mail->assertSeeInHtml('<strong>Let op</strong>', false);
        $mail->assertSeeInHtml('Jan &lt;b&gt;', false);
        $mail->assertSeeInHtml('ABCD1234');
        $mail->assertDontSeeInHtml('<script>', false);
        $mail->assertSeeInText('ABCD1234');

        $this->post('/admin/mails/code-assigned/herstellen');
        (new CodeAssigned('Jan', ['ABCD1234'], 1))->assertHasSubject('Je persoonlijke code — Het BUREAU');
    }

    public function test_standaardtekst_van_ophaalmail(): void
    {
        $claims = collect([new Claim(['product_name' => 'Mok', 'color' => 'Wit'])]);
        $mail = new OrderReadyForPickup('Jan', $claims, 'Utrecht', 'Ma-vr', 'Vraag naar Lisa');
        foreach (['Beste Jan', 'Mok', 'Utrecht', 'Ma-vr', 'Vraag naar Lisa'] as $text) {
            $mail->assertSeeInHtml($text);
            $mail->assertSeeInText($text);
        }
    }

    public function test_voorbeeld_slaat_niets_op(): void
    {
        $this->actingAs($this->user('admin'));
        foreach (array_keys(MailTemplate::TEMPLATES) as $key) {
            $this->post("/admin/mails/$key/voorbeeld", $this->texts)->assertOk()->assertSee('Dag Jan de Vries');
        }
        $this->assertSame(0, MailTemplate::count());
    }

    public function test_typefout_in_variabele_wordt_geweigerd(): void
    {
        $this->actingAs($this->user('admin'));
        $this->post('/admin/mails/order-ready', ['subject' => 'Hoi {nam}'] + $this->texts)->assertSessionHasErrors('subject');
        $this->post('/admin/mails/order-ready', ['body_bottom' => ''] + $this->texts)->assertSessionHasErrors('body_bottom');
        $this->assertSame(0, MailTemplate::count());
    }

    public function test_alleen_admin_en_alleen_vaste_mails(): void
    {
        $this->actingAs($this->user('bewerker'));
        $this->assertNotSame(200, $this->get('/admin/mails')->status());
        $this->post('/admin/mails/code-assigned', $this->texts);
        $this->assertSame(0, MailTemplate::count());

        $this->actingAs($this->user('admin'));
        $this->get('/admin/mails/bestaat-niet')->assertNotFound();
        $this->post('/admin/mails/bestaat-niet', $this->texts)->assertNotFound();
    }

    public function test_aanmelden_stuurt_bewerkbare_welkomstmail(): void
    {
        MailTemplate::create(['key' => 'welcome'] + $this->texts);
        Mail::fake();
        $this->post('/aanmelden', ['name' => 'Lisa', 'email' => 'lisa@example.com', 'password' => 'geheim123'])->assertRedirect('/account');

        Mail::assertSentCount(1);
        Mail::assertSent(Welcome::class, function (Welcome $mail) {
            $mail->assertHasSubject('Hoi Lisa');
            $mail->assertSeeInHtml('lisa@example.com');
            $mail->assertSeeInText('lisa@example.com');

            return $mail->hasTo('lisa@example.com');
        });
    }

    public function test_aanmelden_werkt_ook_als_de_mail_mislukt(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'logging.default' => 'null']);
        $this->post('/aanmelden', ['name' => 'Lisa', 'email' => 'lisa@example.com', 'password' => 'geheim123'])->assertRedirect('/account');
        $this->assertAuthenticated();
    }
}
