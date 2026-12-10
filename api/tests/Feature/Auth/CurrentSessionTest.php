<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrentSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_session_reports_the_request_client_without_a_location(): void
    {
        $this->actingAsSuperAdmin();

        $this->withSession(['_token' => 'current'])
            ->withHeader('origin', 'http://localhost:3000')
            ->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36')
            ->getJson('/api/v1/security/session')
            ->assertOk()
            ->assertJsonPath('data.session.platform', 'macOS')
            ->assertJsonPath('data.session.browser', 'Chrome')
            ->assertJsonPath('data.session.last_activity', null)
            ->assertJsonPath('data.session.current', true)
            ->assertJsonMissingPath('data.session.location');
    }

    public function test_current_session_is_omitted_when_the_client_cannot_be_recognized(): void
    {
        $this->actingAsSuperAdmin();

        $this->withSession(['_token' => 'current'])
            ->withHeader('origin', 'http://localhost:3000')
            ->withHeader('User-Agent', 'hanab-test')
            ->getJson('/api/v1/security/session')
            ->assertOk()
            ->assertJsonPath('data.session', null);
    }
}
