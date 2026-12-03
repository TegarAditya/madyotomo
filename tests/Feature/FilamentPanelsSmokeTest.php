<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Tests\TestCase;

class FilamentPanelsSmokeTest extends TestCase
{
    public function test_admin_and_operator_panels_are_registered(): void
    {
        $panels = Filament::getPanels();

        $this->assertArrayHasKey('admin', $panels);
        $this->assertArrayHasKey('operator', $panels);
        $this->assertSame('', $panels['admin']->getPath());
        $this->assertSame('operator', $panels['operator']->getPath());
        $this->assertTrue($panels['admin']->hasPlugin('awcodes/light-switch'));
        $this->assertTrue($panels['operator']->hasPlugin('awcodes/light-switch'));
    }

    public function test_guest_is_redirected_to_admin_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_guest_is_redirected_to_operator_login_page(): void
    {
        $this->get('/operator')->assertRedirect('/operator/login');
    }

    public function test_admin_login_page_returns_successful_response(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_operator_login_page_returns_successful_response(): void
    {
        $this->get('/operator/login')->assertStatus(200);
    }
}
