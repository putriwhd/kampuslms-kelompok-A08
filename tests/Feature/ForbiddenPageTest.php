<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForbiddenPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_forbidden_page_explains_denied_access_and_links_to_dashboard(): void
    {
        $lecturer = User::factory()->dosen()->create();

        $this->actingAs($lecturer)
            ->get('/admin/users')
            ->assertForbidden()
            ->assertSee('Anda Tidak Memiliki Akses')
            ->assertSee('hubungi')
            ->assertSee(route('dashboard'), false);
    }

    public function test_custom_not_found_and_error_pages_render(): void
    {
        $this->get('/missing-page-for-error-view-test')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan');

        $sessionExpiredPage = view('errors.419')->render();
        $serverErrorPage = view('errors.500')->render();

        $this->assertStringContainsString('Sesi Anda Telah Berakhir', $sessionExpiredPage);
        $this->assertStringContainsString('Terjadi Kesalahan', $serverErrorPage);
    }
}
