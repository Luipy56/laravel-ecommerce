<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminLoginPageTest extends TestCase
{
    public function test_spa_shell_injects_admin_auto_login_disabled_by_default(): void
    {
        config(['app.admin_auto_login' => false]);

        $html = $this->get('/admin/login')->assertOk()->getContent();
        $this->assertStringContainsString('window.__LARAVEL_ADMIN_AUTO_LOGIN__ = false', $html);
    }

    public function test_spa_shell_injects_admin_auto_login_when_config_enabled_on_local(): void
    {
        $this->app['env'] = 'local';
        config(['app.admin_auto_login' => true]);

        $html = $this->get('/admin/login')->assertOk()->getContent();
        $this->assertStringContainsString('window.__LARAVEL_ADMIN_AUTO_LOGIN__ = true', $html);
    }

    public function test_spa_shell_does_not_inject_admin_auto_login_on_staging_even_when_config_enabled(): void
    {
        $this->app['env'] = 'staging';
        config(['app.admin_auto_login' => true]);

        $html = $this->get('/admin/login')->assertOk()->getContent();
        $this->assertStringContainsString('window.__LARAVEL_ADMIN_AUTO_LOGIN__ = false', $html);
    }

    public function test_admin_login_frontend_does_not_embed_default_operator_credentials(): void
    {
        $page = file_get_contents(resource_path('js/Pages/admin/AdminLoginPage.jsx'));
        $this->assertIsString($page);
        $this->assertStringNotContainsString("doLogin('admin'", $page);
        $this->assertStringContainsString("api.post('admin/dev-auto-login')", $page);

        foreach (['ca', 'es', 'en'] as $locale) {
            $json = file_get_contents(resource_path("js/locales/{$locale}.json"));
            $this->assertIsString($json);
            $this->assertStringNotContainsString('admin / admin', $json);
        }
    }
}
