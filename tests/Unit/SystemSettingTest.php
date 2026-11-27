<?php

namespace Tests\Unit;

use App\Models\SystemSetting;
use Tests\TestCase;

class SystemSettingTest extends TestCase
{
    public function test_setting_value_is_encrypted_at_rest(): void
    {
        $setting = new SystemSetting(['key' => 'bridge_token', 'value' => 'private-token', 'encrypted' => true]);

        $this->assertNotSame('private-token', $setting->getAttributes()['value']);
        $this->assertSame('private-token', $setting->value);
    }
}
