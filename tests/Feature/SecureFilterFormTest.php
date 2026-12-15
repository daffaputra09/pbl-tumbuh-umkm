<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SecureFilterFormTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['petugas.laporan'])]
    #[TestWith(['petugas.rekomendasi'])]
    #[TestWith(['petugas.pengelompokan'])]
    public function test_filter_form_uses_https_when_the_application_forces_https(string $routeName): void
    {
        URL::forceScheme('https');

        try {
            $officer = User::factory()->create(['role' => User::ROLE_OFFICER]);

            $response = $this->actingAs($officer)->get($this->insecureUrl($routeName));

            $response->assertOk();
            $response->assertSee('action="https://', false);
            $response->assertDontSee('action="http://', false);
        } finally {
            URL::forceScheme(null);
        }
    }

    #[TestWith(['petugas.laporan'])]
    #[TestWith(['petugas.rekomendasi'])]
    #[TestWith(['petugas.pengelompokan'])]
    public function test_filter_form_uses_https_when_the_proxy_forwards_https(string $routeName): void
    {
        $officer = User::factory()->create(['role' => User::ROLE_OFFICER]);

        $response = $this->actingAs($officer)
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get($this->insecureUrl($routeName));

        $response->assertOk();
        $response->assertSee('action="https://', false);
        $response->assertDontSee('action="http://', false);
    }

    private function insecureUrl(string $routeName): string
    {
        $path = parse_url(route($routeName), PHP_URL_PATH);

        return 'http://localhost'.$path;
    }
}
