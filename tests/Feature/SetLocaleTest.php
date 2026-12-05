<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SetLocaleTest extends TestCase
{
    public function test_switch_url_rejects_an_external_referer(): void
    {
        $request = Request::create('https://tenant.test/livewire/update', 'POST');
        $request->headers->set('Referer', 'https://evil.test/phish?token=secret');

        $this->assertSame(
            'https://tenant.test/?lang=id',
            SetLocale::switchUrl('id', $request),
        );
    }

    public function test_switch_url_preserves_a_same_origin_referer(): void
    {
        $request = Request::create('https://tenant.test/livewire/update', 'POST');
        $request->headers->set('Referer', 'https://tenant.test/cek-status?token=abc');

        $this->assertSame(
            'https://tenant.test/cek-status?token=abc&lang=id',
            SetLocale::switchUrl('id', $request),
        );
    }

    public function test_same_origin_referer_uses_panel_fallback_when_missing_or_external(): void
    {
        $noReferer = Request::create('https://tenant.test/livewire/update', 'POST');
        $this->assertSame(
            'https://tenant.test/admin',
            SetLocale::sameOriginReferer($noReferer, 'https://tenant.test/admin'),
        );

        $externalReferer = Request::create('https://tenant.test/livewire/update', 'POST');
        $externalReferer->headers->set('Referer', 'https://evil.test/admin');
        $this->assertSame(
            'https://tenant.test/admin',
            SetLocale::sameOriginReferer($externalReferer, 'https://tenant.test/admin'),
        );

        $sameOrigin = Request::create('https://tenant.test/livewire/update', 'POST');
        $sameOrigin->headers->set('Referer', 'https://tenant.test/admin/products');
        $this->assertSame(
            'https://tenant.test/admin/products',
            SetLocale::sameOriginReferer($sameOrigin, 'https://tenant.test/admin'),
        );
    }

    public function test_get_lang_switch_updates_authenticated_user_locale(): void
    {
        $user = new class(['name' => 'Test User', 'email' => 'test@example.test', 'locale' => 'en']) extends User
        {
            public bool $saved = false;

            public function save(array $options = []): bool
            {
                $this->saved = true;

                return true;
            }
        };

        Auth::guard('web')->setUser($user);

        try {
            $middleware = new SetLocale;
            $response = $middleware->handle(
                Request::create('https://schienetren.test/?lang=id', 'GET'),
                fn () => response('ok', 200),
            );

            $this->assertSame(302, $response->getStatusCode());
            $this->assertTrue($user->saved);
            $this->assertSame('id', $user->locale);
            $this->assertSame('id', SetLocale::resolveForRequest(Request::create('https://schienetren.test/', 'GET')));
        } finally {
            Auth::guard('web')->logout();
        }
    }
}
