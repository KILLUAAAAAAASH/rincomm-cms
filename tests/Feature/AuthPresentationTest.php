<?php
namespace Tests\Feature;
use Tests\TestCase;
class AuthPresentationTest extends TestCase
{
    public function test_registration_and_recovery_share_login_artwork_and_preserve_forms(): void
    {
        foreach (['register', 'password.request'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('rc-login-layout', false)->assertSee('rc-tower-art', false)->assertSee('name="_token"', false);
        }
        $this->get(route('register'))->assertSee('name="verification_channel"', false)->assertSee('value="email"', false)->assertSee('value="sms"', false)->assertSee('rc-channel-option', false);
    }
}
