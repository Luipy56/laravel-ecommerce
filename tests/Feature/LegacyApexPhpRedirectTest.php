<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class LegacyApexPhpRedirectTest extends TestCase
{
    public function test_index_php_redirects_to_home(): void
    {
        $this->get('/index.php')
            ->assertRedirect('/')
            ->assertStatus(301);
    }

    public function test_legacy_marketing_php_redirects_under_web(): void
    {
        $this->get('/blog-parts-d-un-pany.php')
            ->assertRedirect('/web/blog-parts-d-un-pany')
            ->assertStatus(301);
    }

    public function test_legacy_legal_php_redirects_to_shop_routes(): void
    {
        $this->get('/avislegal.php')
            ->assertRedirect('/legal-notice')
            ->assertStatus(301);

        $this->get('/privacitat.php')
            ->assertRedirect('/privacy-policy')
            ->assertStatus(301);

        $this->get('/cookies.php')
            ->assertRedirect('/cookies')
            ->assertStatus(301);
    }

    public function test_static_web_legal_php_files_redirect_to_shop(): void
    {
        $map = [
            'avislegal.php' => '/legal-notice',
            'privacitat.php' => '/privacy-policy',
            'cookies.php' => '/cookies',
        ];

        foreach ($map as $file => $target) {
            $path = base_path('static-site/www/'.$file);
            $this->assertFileExists($path);
            $src = (string) file_get_contents($path);
            $this->assertStringContainsString($target, $src, $file);
            $this->assertStringContainsString('301', $src, $file);
            $this->assertStringNotContainsString('B-67344291302', $src, $file);
            $this->assertStringNotContainsString('continúas navegando', $src, $file);
        }

        $footer = (string) file_get_contents(base_path('static-site/www/php/pie.php'));
        $this->assertStringContainsString('href="/legal-notice"', $footer);
        $this->assertStringContainsString('href="/privacy-policy"', $footer);
        $this->assertStringContainsString('href="/cookies"', $footer);
    }

    public function test_qui_som_php_redirects_to_nosaltres(): void
    {
        $this->get('/qui-som.php')
            ->assertRedirect('/web/nosaltres')
            ->assertStatus(301);
    }
}
