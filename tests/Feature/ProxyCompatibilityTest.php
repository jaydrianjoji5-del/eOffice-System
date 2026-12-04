<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProxyCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_forwarded_https_generates_secure_urls_and_host_only_cookies(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_HOST' => 'office.ngrok-free.app',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_PORT' => '443',
        ]);

        $response = $this->get('http://127.0.0.1:8000/login')
            ->assertOk()
            ->assertSee('action="https://office.ngrok-free.app/login"', false);

        $cookies = collect($response->headers->getCookies())->keyBy(fn ($cookie) => $cookie->getName());
        $sessionCookie = $cookies->get(config('session.cookie'));
        $this->assertNotNull($sessionCookie);
        $this->assertTrue($sessionCookie->isSecure());
        $this->assertNull($sessionCookie->getDomain());
        $this->assertSame('https://office.ngrok-free.app/example.css', asset('example.css'));

        $this->withServerVariables([]);
        $localResponse = $this->get('http://localhost/login')
            ->assertOk()
            ->assertSee('action="http://localhost/login"', false);
        $localCookie = collect($localResponse->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertNotNull($localCookie);
        $this->assertFalse($localCookie->isSecure());
        $this->assertSame('http://localhost/example.css', asset('example.css'));
    }

    public function test_ngrok_hostname_forces_https_links_without_forwarded_proto(): void
    {
        $this->get('http://office.ngrok-free.app/login')
            ->assertOk()
            ->assertSee('action="https://office.ngrok-free.app/login"', false);
    }

    public function test_https_proxy_login_requires_valid_csrf_token(): void
    {
        $user = User::factory()->staff()->create(['Password' => 'password']);
        $token = str_repeat('a', 40);
        $this->app['env'] = 'local';

        try {
            $this->withServerVariables([
                'REMOTE_ADDR' => '127.0.0.1',
                'HTTP_X_FORWARDED_HOST' => 'office.ngrok-free.app',
                'HTTP_X_FORWARDED_PROTO' => 'https',
                'HTTP_X_FORWARDED_PORT' => '443',
            ]);

            $this->withSession(['_token' => $token])
                ->post('http://127.0.0.1:8000/login', [
                    'Email' => $user->Email,
                    'Password' => 'password',
                    '_token' => 'invalid',
                ])->assertStatus(419);

            $this->withSession(['_token' => $token])
                ->post('http://127.0.0.1:8000/login', [
                    'Email' => $user->Email,
                    'Password' => 'password',
                    '_token' => $token,
                ])->assertRedirect('https://office.ngrok-free.app/dashboard');

            $this->assertAuthenticatedAs($user);
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
