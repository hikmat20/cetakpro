<?php

namespace Tests\Feature;

use Tests\TestCase;

class MockupTest extends TestCase
{
    public function test_beranda_mengarah_ke_pratinjau_mockup(): void
    {
        $this->get('/')->assertRedirect('/mockup');
    }

    public function test_pratinjau_mockup_tampil_dengan_font_poppins(): void
    {
        $response = $this->get('/mockup');

        $response->assertOk();
        $response->assertSee('CetakPro', false);
        $response->assertSee("font-family:'Poppins'", false);
    }
}
