<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminResponsiveLayoutTest extends TestCase
{
    public function test_admin_layout_provides_a_mobile_navigation_drawer(): void
    {
        $layout = file_get_contents(
            resource_path('views/admin/layouts/app.blade.php'),
        );

        $this->assertIsString($layout);
        $this->assertStringContainsString(
            'position: sticky;',
            $layout,
        );
        $this->assertStringContainsString(
            'height: calc(100vh - var(--admin-navbar-height, 58px));',
            $layout,
        );
        $this->assertStringContainsString(
            'aria-controls="admin-sidebar"',
            $layout,
        );
        $this->assertStringContainsString(
            '@media (max-width: 991.98px)',
            $layout,
        );
        $this->assertStringContainsString(
            '.admin-sidebar-open .sidebar',
            $layout,
        );
        $this->assertStringContainsString(
            'backdrop.addEventListener(\'click\', closeSidebar)',
            $layout,
        );
        $this->assertStringContainsString(
            'event.key === \'Escape\'',
            $layout,
        );
    }

    public function test_admin_login_remains_scrollable_on_small_screens(): void
    {
        $login = file_get_contents(
            resource_path('views/admin/auth/login.blade.php'),
        );

        $this->assertIsString($login);
        $this->assertStringContainsString(
            'min-height: 100svh;',
            $login,
        );
        $this->assertStringContainsString(
            'overflow-y: auto;',
            $login,
        );
        $this->assertStringContainsString(
            'width: min(430px, calc(100% - 32px));',
            $login,
        );
    }

    public function test_admin_sidebar_scroll_position_is_restored_after_navigation(): void
    {
        $layout = file_get_contents(
            resource_path('views/admin/layouts/app.blade.php'),
        );

        $this->assertIsString($layout);
        $this->assertStringContainsString(
            'sessionStorage.getItem(sidebarScrollStorageKey)',
            $layout,
        );
        $this->assertStringContainsString(
            "window.addEventListener('pagehide'",
            $layout,
        );
        $this->assertStringContainsString(
            'sessionStorage.setItem(sidebarScrollStorageKey, String(sidebar.scrollTop))',
            $layout,
        );
    }
}
