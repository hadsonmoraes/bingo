<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaTest extends TestCase
{
    public function test_manifest_is_public_and_valid(): void
    {
        $response = $this->get('/manifest.webmanifest')
            ->assertOk();

        $manifest = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('Bingo', $manifest['short_name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/icons/icon.svg', $manifest['icons'][0]['src']);
    }

    public function test_service_worker_is_public(): void
    {
        $this->get('/sw.js')
            ->assertOk()
            ->assertSee('addEventListener');
    }

    public function test_offline_fallback_is_public(): void
    {
        $this->get('/offline.html')
            ->assertOk()
            ->assertSee('Sem conexao');
    }
}
