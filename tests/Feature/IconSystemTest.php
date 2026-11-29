<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class IconSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_403_uses_font_awesome_shield_without_custom_svg(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@mail.com')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin/settings');

        $response->assertForbidden();
        $content = $response->getContent();
        $this->assertStringContainsString('assets/fontawesome/css/all.min.css', $content);
        $this->assertStringContainsString('fa-solid fa-shield-halved', $content);
        $this->assertStringContainsString('aria-hidden="true"', $content);
        $this->assertStringNotContainsString('<svg', $content);
    }

    public function test_staff_action_icons_use_clear_font_awesome_icons(): void
    {
        $active = $this->renderStaffList(isActive: true, inactiveCount: 0);

        $this->assertStringContainsString('fa-solid text-xs', $active);
        $this->assertStringContainsString('aria-hidden="true"', $active);
        $this->assertStringContainsString('fa-ban', $active);
        $this->assertStringContainsString('Nonaktifkan', $active);
        $this->assertStringNotContainsString('fa-circle-check', $active);
        $this->assertStringNotContainsString('class="fas', $active);
        $this->assertStringNotContainsString('fa-exclamation-triangle', $active);

        $inactive = $this->renderStaffList(isActive: false, inactiveCount: 1);

        $this->assertStringContainsString('fa-solid text-xs', $inactive);
        $this->assertStringContainsString('aria-hidden="true"', $inactive);
        $this->assertStringContainsString('fa-circle-check', $inactive);
        $this->assertStringContainsString('Aktifkan', $inactive);
        $this->assertStringNotContainsString('fa-ban', $inactive);
        $this->assertStringContainsString('fa-solid fa-triangle-exclamation', $inactive);
        $this->assertStringNotContainsString('class="fas', $inactive);
        $this->assertStringNotContainsString('fa-exclamation-triangle', $inactive);
    }

    private function renderStaffList(bool $isActive, int $inactiveCount): string
    {
        $user = User::factory()->make([
            'id' => 1,
            'name' => 'Staff Test',
            'email' => 'staff@example.test',
            'is_active' => $isActive,
        ]);
        $user->setRelation('roles', collect([(object) ['name' => 'admin']]));

        $staff = new LengthAwarePaginator(collect([$user]), 1, 10, 1, ['path' => '/admin/staff']);

        return view('admin.partials.staff_list', [
            'staff' => $staff,
            'inactiveCount' => $inactiveCount,
        ])->render();
    }
}
