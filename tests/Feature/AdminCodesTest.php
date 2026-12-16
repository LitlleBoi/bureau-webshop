<?php

namespace Tests\Feature;

use App\Models\Code;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCodesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'geheim123', 'role' => 'admin']));
        foreach (['OUDE1111' => [3, false], 'NIEUW222' => [1, false], 'NIEUW333' => [1, false], 'GEBRUIKT4' => [0, true]] as $code => [$days, $used]) {
            Code::forceCreate(['code' => $code, 'used' => $used, 'created_at' => now()->startOfDay()->subDays($days)]);
        }
    }

    public function test_standaard_alleen_beschikbare_codes_nieuwste_eerst(): void
    {
        $this->get('/admin/codes')->assertOk()
            ->assertSeeInOrder(['NIEUW333', 'NIEUW222', 'OUDE1111'])
            ->assertDontSee('GEBRUIKT4');
    }

    public function test_op_telefoon_is_alleen_codes_aanmaken_zichtbaar_voor_admin(): void
    {
        $this->get('/admin/codes')->assertOk()->assertSee('class="admin-body admin-limited"', false)->assertDontSee('class="mobile-notice"', false);
        foreach (['/admin', '/admin/producten', '/admin/mails'] as $url) {
            $this->get($url)->assertOk()->assertSee('class="mobile-notice"', false);
        }

        // Bewerkers houden hun bestellingen, ook op een telefoon
        $this->actingAs(User::create(['name' => 'Bewerker', 'email' => 'b@example.com', 'password' => 'geheim123', 'role' => 'bewerker']));
        $this->get('/admin')->assertOk()->assertDontSee('class="admin-body admin-limited"', false)->assertDontSee('location.replace', false);
    }

    public function test_alle_codes_toont_beschikbare_bovenaan(): void
    {
        $this->get('/admin/codes?filter=all')->assertOk()
            ->assertSeeInOrder(['NIEUW333', 'NIEUW222', 'OUDE1111', 'GEBRUIKT4']);
        $this->get('/admin')->assertOk()->assertSeeInOrder(['NIEUW333', 'NIEUW222', 'OUDE1111', 'GEBRUIKT4']);
    }
}
