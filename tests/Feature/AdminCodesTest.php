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

    public function test_alle_codes_toont_beschikbare_bovenaan(): void
    {
        $this->get('/admin/codes?filter=all')->assertOk()
            ->assertSeeInOrder(['NIEUW333', 'NIEUW222', 'OUDE1111', 'GEBRUIKT4']);
        $this->get('/admin')->assertOk()->assertSeeInOrder(['NIEUW333', 'NIEUW222', 'OUDE1111', 'GEBRUIKT4']);
    }
}
