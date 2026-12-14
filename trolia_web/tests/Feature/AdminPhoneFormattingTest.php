<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminPhoneFormattingTest extends TestCase
{
    public function test_phone_numbers_are_normalized_to_indonesian_local_display_format(): void
    {
        $this->assertSame('08123456789', format_phone_local('628123456789'));
        $this->assertSame('08123456789', format_phone_local('+62 812-3456-789'));
        $this->assertSame('08123456789', format_phone_local('0062 (812) 3456 789'));
        $this->assertSame('08123456789', format_phone_local('0812 3456 789'));
        $this->assertSame('08123456789', format_phone_local('8123456789'));
        $this->assertSame('-', format_phone_local(null));
        $this->assertSame('-', format_phone_local('---'));
    }

    public function test_admin_phone_search_payloads_provide_a_local_display_value(): void
    {
        $userController = file_get_contents(
            app_path('Http/Controllers/Admin/UserController.php'),
        );
        $orderController = file_get_contents(
            app_path('Http/Controllers/Admin/PesananController.php'),
        );

        $this->assertIsString($userController);
        $this->assertIsString($orderController);
        $this->assertStringContainsString("'whatsapp_local' =>", $userController);
        $this->assertStringContainsString("'whatsapp_local' =>", $orderController);
    }
}
