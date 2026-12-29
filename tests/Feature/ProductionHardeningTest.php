<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_applied_to_web_and_api_responses(): void
    {
        $web = $this->get('/');
        $web->assertOk();
        $web->assertHeader('X-Content-Type-Options', 'nosniff');
        $web->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $web->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $web->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $web->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $this->assertNotEmpty($web->headers->get('Content-Security-Policy'));

        $api = $this->getJson('/api/v1/health');
        $api->assertOk();
        $api->assertHeader('X-Content-Type-Options', 'nosniff');
        $api->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_seo_sitemap_and_robots_protect_private_panels(): void
    {
        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $this->assertStringContainsString('application/xml', (string) $sitemap->headers->get('Content-Type'));
        $sitemap->assertSee(route('home'));
        $sitemap->assertDontSee('/super-admin');
        $sitemap->assertDontSee('/finance');

        $robots = File::get(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /super-admin/', $robots);
        $this->assertStringContainsString('Disallow: /finance/', $robots);
        $this->assertStringContainsString('Disallow: /accounting/', $robots);
        $this->assertStringContainsString('Disallow: /api/', $robots);
    }

    public function test_root_and_public_htaccess_block_directory_listing_and_internal_files(): void
    {
        $rootHtaccess = File::get(base_path('.htaccess'));
        $this->assertStringContainsString('Options -Indexes', $rootHtaccess);
        $this->assertStringContainsString('env', $rootHtaccess);
        $this->assertStringContainsString('vendor', $rootHtaccess);
        $this->assertStringContainsString('storage', $rootHtaccess);
        $this->assertStringContainsString('public/$1', $rootHtaccess);

        $publicHtaccess = File::get(public_path('.htaccess'));
        $this->assertStringContainsString('-Indexes', $publicHtaccess);
        $this->assertStringContainsString('php[0-9]?', $publicHtaccess);
    }

    public function test_branded_error_views_exist_and_404_renders_cleanly(): void
    {
        foreach (['403', '404', '419', '429', '500', '503'] as $code) {
            $this->assertFileExists(resource_path("views/errors/{$code}.blade.php"));
        }

        $res = $this->get('/definitely-does-not-exist-fastmedi-check');
        $res->assertNotFound();
        $res->assertSee('Page Not Found');
        $res->assertDontSee('Stack trace');
    }

    public function test_deployment_artifacts_and_production_env_example_are_safe(): void
    {
        $this->assertFileExists(base_path('deployment/apache-vhost.conf'));
        $this->assertFileExists(base_path('deployment/nginx.conf'));
        $this->assertFileExists(base_path('deployment/DEPLOYMENT.md'));
        $envProd = File::get(base_path('deployment/.env.production.example'));
        $this->assertStringContainsString('APP_ENV=production', $envProd);
        $this->assertStringContainsString('APP_DEBUG=false', $envProd);
        $this->assertStringContainsString('SESSION_ENCRYPT=true', $envProd);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $envProd);
        $this->assertStringContainsString('FASTMEDI_OTP_DEBUG_HINT=false', $envProd);
    }

    public function test_landing_page_has_seo_metadata_and_no_stale_phase_labels(): void
    {
        $res = $this->get('/');
        $res->assertOk();
        $res->assertSee('meta name="description"', false);
        $res->assertSee('rel="canonical"', false);
        $res->assertDontSee('Phase 1 Core Foundation');
        $res->assertDontSee('Phase 2 Active');
    }
}
