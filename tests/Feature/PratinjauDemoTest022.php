<?php

namespace Tests\Feature;

use Tests\TestCase;

class PratinjauDemoTest022 extends TestCase
{
    public function test_beranda_menampilkan_titik_pintasan_pratinjau_dan_halaman_pratinjau_dapat_dibuka(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertSee('lp-titik-pintasan', false)
            ->assertSee(route('demo.presentasi'), false);

        $this->get('/pratinjau-demo')
            ->assertOk()
            ->assertSee('CARBONTRACE')
            ->assertSee('Moderasi Balasan')
            ->assertSee('Edukasi');
    }

    public function test_pratinjau_tidak_membuka_akses_rute_admin_atau_dashboard_asli(): void
    {
        $this->get('/pratinjau-demo')->assertOk();
        $this->get('/dashboard')->assertRedirect('/masuk');
        $this->get('/admin/pengguna')->assertRedirect('/masuk');
    }
}
