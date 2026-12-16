<?php

namespace Tests\Feature;

use App\Mail\OrderPickedUp;
use App\Mail\OrderReadyForPickup;
use App\Models\Claim;
use App\Models\Code;
use App\Models\MailTemplate;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderMailTest extends TestCase
{
    use RefreshDatabase;

    private array $texts = ['subject' => 'Speciaal', 'body_top' => 'Hoi Jan, aangepast', 'body_bottom' => 'Groetjes'];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        // Een bewerker mag dit ook, niet alleen de admin
        $user = User::create(['name' => 'Test', 'email' => 'b@example.com', 'password' => 'geheim123', 'role' => 'bewerker']);
        $this->actingAs($user);
        $product = Product::forceCreate(['name' => 'Mug', 'name_nl' => 'Mok', 'category' => 'Keuken', 'description' => 'Mok', 'image' => 'https://example.com/mok.jpg']);
        $code = Code::forceCreate(['code' => 'ABCD1234']);
        DB::table('claims')->insert([
            'order_ref' => 'TEST01', 'user_id' => $user->id, 'user_name' => 'Jan', 'user_email' => 'jan@example.com',
            'product_id' => $product->id, 'product_name' => 'Mok', 'code_id' => $code->id, 'code_value' => 'ABCD1234',
            'color' => 'Wit', 'size' => 'M', 'status' => 'claimed', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function orderStatus(): string
    {
        return Claim::first()->status;
    }

    public function test_vinkje_staat_standaard_uit(): void
    {
        $html = $this->get('/admin')->assertOk()->assertSee('Mail eerst bewerken')->getContent();
        preg_match('/<input[^>]*name="edit_mail"[^>]*>/', $html, $m);
        $this->assertStringNotContainsString('checked', $m[0]);
    }

    public function test_zonder_vinkje_gaat_de_mail_direct_weg(): void
    {
        $this->post('/admin/bestelling-status/TEST01', ['status' => 'ready_for_pickup']);
        $this->assertSame('ready_for_pickup', $this->orderStatus());
        Mail::assertSent(OrderReadyForPickup::class, 1);
    }

    public function test_met_vinkje_eerst_bekijken_en_dan_versturen(): void
    {
        $this->post('/admin/bestelling-status/TEST01', ['status' => 'ready_for_pickup', 'edit_mail' => '1', 'note' => 'Vraag naar Lisa'])
            ->assertRedirect(route('admin.orders.mail', ['orderRef' => 'TEST01', 'status' => 'ready_for_pickup', 'note' => 'Vraag naar Lisa']));
        $this->get('/admin/bestelling-mail/TEST01?note=Vraag+naar+Lisa')->assertOk()->assertSee('Beste Jan')->assertSee('Vraag naar Lisa');
        $this->post('/admin/bestelling-mail/TEST01/voorbeeld', $this->texts)->assertOk()->assertSee('aangepast')->assertSee('Mok');
        $this->assertSame('claimed', $this->orderStatus());
        Mail::assertNothingSent();

        $send = ['status' => 'ready_for_pickup', 'note' => 'Vraag naar Lisa'] + $this->texts;
        $this->post('/admin/bestelling-status/TEST01', $send)->assertRedirect('/admin')->assertSessionHas('success');
        $this->assertSame('ready_for_pickup', $this->orderStatus());
        Mail::assertSent(OrderReadyForPickup::class, function ($mail) {
            $mail->assertHasSubject('Speciaal');
            $mail->assertSeeInHtml('aangepast');
            $mail->assertSeeInHtml('Vraag naar Lisa');

            return $mail->hasTo('jan@example.com');
        });
        $this->assertSame(0, MailTemplate::count());

        // Dubbel versturen kan niet
        $this->post('/admin/bestelling-status/TEST01', $send)->assertSessionHas('error');
        Mail::assertSent(OrderReadyForPickup::class, 1);
    }

    public function test_klant_ziet_bestelling_id_in_mail_en_op_de_site(): void
    {
        $claim = Claim::first();
        $mail = new OrderReadyForPickup('Jan', collect([$claim]), 'Utrecht');
        $mail->assertSeeInHtml('TEST01');
        $mail->assertSeeInText('Bestelling-ID: TEST01');
        $this->get('/account')->assertOk()->assertSee('Bestelling-ID')->assertSee('TEST01');
        $this->get(route('cart.success', $claim->id))->assertOk()->assertSee('Bestelling-ID')->assertSee('TEST01');
    }

    public function test_lege_tekst_verandert_niets(): void
    {
        $this->post('/admin/bestelling-status/TEST01', ['status' => 'ready_for_pickup', 'body_top' => ''] + $this->texts)->assertSessionHasErrors('body_top');
        $this->assertSame('claimed', $this->orderStatus());
        Mail::assertNothingSent();
    }

    public function test_opgehaald_stuurt_een_keer_een_bevestiging(): void
    {
        $this->post('/admin/bestelling-status/TEST01', ['status' => 'picked_up'])->assertSessionHas('success');
        $this->assertSame('picked_up', $this->orderStatus());
        $this->post('/admin/bestelling-status/TEST01', ['status' => 'picked_up']);

        Mail::assertSentCount(1);
        Mail::assertSent(OrderPickedUp::class, function (OrderPickedUp $mail) {
            $mail->assertHasSubject('Je bestelling is opgehaald — Het BUREAU');
            foreach (['Beste Jan', 'TEST01', 'Mok'] as $text) {
                $mail->assertSeeInHtml($text);
                $mail->assertSeeInText($text);
            }

            return $mail->hasTo('jan@example.com');
        });
    }

    public function test_opgehaald_met_vinkje_eerst_bekijken_en_dan_versturen(): void
    {
        $url = route('admin.orders.mail', ['orderRef' => 'TEST01', 'status' => 'picked_up']);
        $this->post('/admin/bestelling-status/TEST01', ['status' => 'picked_up', 'edit_mail' => '1'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Je bestelling is opgehaald')->assertSee('value="picked_up"', false)->assertDontSee('Opmerking (optioneel)');
        $send = ['status' => 'picked_up'] + $this->texts;
        $this->post('/admin/bestelling-mail/TEST01/voorbeeld', $send)->assertOk()->assertSee('aangepast')->assertDontSee('Ophaallocatie');
        $this->assertSame('claimed', $this->orderStatus());
        Mail::assertNothingSent();

        $this->post('/admin/bestelling-status/TEST01', $send)->assertRedirect('/admin')->assertSessionHas('success');
        $this->assertSame('picked_up', $this->orderStatus());
        $this->post('/admin/bestelling-status/TEST01', $send)->assertSessionHas('error');
        Mail::assertSentCount(1);
        Mail::assertSent(OrderPickedUp::class, fn ($mail) => $mail->hasSubject('Speciaal') && $mail->hasTo('jan@example.com'));
        $this->get('/admin/bestelling-mail/TEST01?status=claimed')->assertNotFound();
    }

    public function test_terug_naar_nieuw_stuurt_geen_mail(): void
    {
        Claim::query()->update(['status' => 'picked_up']);
        $this->post('/admin/bestelling-status/TEST01', ['status' => 'claimed']);
        $this->assertSame('claimed', $this->orderStatus());
        Mail::assertNothingSent();
    }
}
