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

    public function test_admin_detail_back_buttons_precede_the_page_headings(): void
    {
        $viewHeadings = [
            'users/show.blade.php' => '<h4',
            'income/show.blade.php' => '<h4',
            'reviews/show.blade.php' => '<h1',
            'kurir/show.blade.php' => '<h4',
            'pesanan/show.blade.php' => '<h4',
            'pesanan/edit.blade.php' => '<h4',
            'expense/show.blade.php' => '<h4',
            'chat/show.blade.php' => '<div style="font-weight:700;font-size:15px;color:#1a1a1a;">',
        ];

        foreach ($viewHeadings as $view => $headingMarker) {
            $content = file_get_contents(
                resource_path('views/admin/' . $view),
            );

            $this->assertIsString($content);
            $backPosition = strpos($content, 'Kembali');
            $headingPosition = strpos($content, $headingMarker);

            $this->assertNotFalse($backPosition, "Missing back button in {$view}.");
            $this->assertNotFalse($headingPosition, "Missing page heading in {$view}.");
            $backLinkStart = strrpos(
                substr($content, 0, $backPosition),
                '<a ',
            );
            $backLinkEnd = strpos($content, '">', $backLinkStart);
            $this->assertNotFalse($backLinkStart, "Missing back link in {$view}.");
            $this->assertNotFalse($backLinkEnd, "Incomplete back link in {$view}.");

            $backLink = substr(
                $content,
                $backLinkStart,
                $backLinkEnd - $backLinkStart + 2,
            );
            $this->assertStringContainsString('btn-outline-secondary', $backLink);
            $this->assertStringContainsString('admin-detail-back', $backLink);
            $this->assertTrue(
                $backPosition < $headingPosition,
                "The back button should appear before the page heading in {$view}.",
            );
        }
    }
}
