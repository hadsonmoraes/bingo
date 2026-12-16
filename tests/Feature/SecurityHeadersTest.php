<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_csp_nonce_are_returned_for_application_pages(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'organizer']))
            ->get(route('games.create'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $contentSecurityPolicy = $response->headers->get('Content-Security-Policy');
        $this->assertIsString($contentSecurityPolicy);
        $this->assertMatchesRegularExpression(
            "/script-src 'self' 'nonce-([A-Za-z0-9]+)'/",
            $contentSecurityPolicy,
        );

        preg_match("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $contentSecurityPolicy, $matches);

        $this->assertStringContainsString('nonce="'.$matches[1].'"', $response->getContent());
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $contentSecurityPolicy);
    }
}
