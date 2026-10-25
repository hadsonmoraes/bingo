<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Autentica um usuário de teste (o painel exige login).
     */
    protected function signIn(): User
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        return $user;
    }
}
