<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_elke_pagina_heeft_de_beveiligingsheaders(): void
    {
        foreach (['/' => 200, '/bestaat-niet' => 404] as $url => $status) {
            $response = $this->get('https://localhost' . $url)->assertStatus($status);
            foreach (['Strict-Transport-Security', 'Content-Security-Policy', 'X-Frame-Options', 'X-Content-Type-Options', 'Referrer-Policy', 'Permissions-Policy'] as $header) {
                $response->assertHeader($header);
            }
        }
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_scripts_hebben_de_nonce_uit_de_header(): void
    {
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'geheim123', 'role' => 'admin']));
        $response = $this->get('/admin/codes')->assertOk();
        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $m);
        $response->assertSee('<script nonce="' . $m[1] . '">', false);
        $this->assertStringNotContainsString($m[1], $this->get('/admin/codes')->getContent());
    }

    public function test_views_hebben_geen_code_die_de_browser_blokkeert(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $html = file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression('/<script>|\son[a-z]+="/', $html, $file->getFilename());
        }
    }
}
