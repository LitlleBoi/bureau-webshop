<?php

namespace Tests\Feature;

use App\Mail\OrderPlaced;
use App\Models\Claim;
use App\Models\Code;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderPlacedMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::create(['name' => 'Jan', 'email' => 'jan@example.com', 'password' => 'geheim123']));
        Code::forceCreate(['code' => 'ABCD1234', 'max_uses' => 2]);

        $items = [];
        foreach (['Mok', 'Pet'] as $name) {
            $product = Product::forceCreate(['name' => $name, 'name_nl' => $name, 'category' => 'Overig', 'description' => $name, 'image' => 'https://example.com/x.jpg', 'colors' => ['Wit']]);
            ProductVariant::where('product_id', $product->id)->delete();
            ProductVariant::forceCreate(['product_id' => $product->id, 'color' => 'Wit', 'size' => null, 'stock' => 5]);
            $items[] = ['product_id' => $product->id, 'color' => 'Wit', 'size' => null];
        }
        $this->withSession(['cart_items' => $items]);
    }

    private function claimUrl(): string
    {
        return action([\App\Http\Controllers\CartController::class, 'claim']);
    }

    public function test_klant_krijgt_een_mail_met_alle_producten(): void
    {
        Mail::fake();
        $this->post($this->claimUrl(), ['code' => 'ABCD1234'])->assertRedirect(route('cart.success', Claim::first()->id));

        Mail::assertSentCount(1);
        Mail::assertSent(OrderPlaced::class, function (OrderPlaced $mail) {
            foreach (['Beste Jan', 'Mok', 'Pet', Claim::first()->order_ref] as $text) {
                $mail->assertSeeInHtml($text);
                $mail->assertSeeInText($text);
            }

            return $mail->hasTo('jan@example.com');
        });
    }

    public function test_geen_mail_bij_ongeldige_code(): void
    {
        Mail::fake();
        $this->post($this->claimUrl(), ['code' => 'FOUT'])->assertSessionHas('error');
        $this->assertSame(0, Claim::count());
        Mail::assertNothingSent();
    }

    public function test_bestellen_werkt_ook_als_de_mail_mislukt(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'logging.default' => 'null']);
        $this->post($this->claimUrl(), ['code' => 'ABCD1234'])->assertRedirect(route('cart.success', Claim::first()->id));
        $this->assertSame(2, Claim::count());
    }
}
