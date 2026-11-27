<?php

namespace Tests\Unit;

use App\Http\Requests\UpdateMsuiteSettingsRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateMsuiteSettingsRequestTest extends TestCase
{
    public function test_authorized_loopback_bridge_and_bitel_hosts_pass_validation(): void
    {
        $validator = $this->validator($this->validData());

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_external_bridge_and_nonallowlisted_bitel_host_are_rejected(): void
    {
        $data = $this->validData();
        $data['bridge_host'] = 'https://example.com';
        $data['bitel_base_url'] = 'http://127.0.0.1:9000/';
        $validator = $this->validator($data);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('bridge_host', $validator->errors()->messages());
        $this->assertArrayHasKey('bitel_base_url', $validator->errors()->messages());
    }

    /** @param array<string, mixed> $data */
    private function validator(array $data): \Illuminate\Contracts\Validation\Validator
    {
        $request = new UpdateMsuiteSettingsRequest;
        $request->merge($data);
        $validator = Validator::make($request->all(), $request->rules());
        foreach ($request->after() as $callback) {
            $validator->after($callback);
        }

        return $validator;
    }

    /** @return array<string, mixed> */
    private function validData(): array
    {
        return [
            'connection_name' => 'MSuite principal',
            'container_name' => 'msuite-agent',
            'container_ip' => '172.18.0.2',
            'bridge_host' => 'http://127.0.0.1',
            'bridge_port' => 18080,
            'bridge_token' => 'private-token',
            'bitel_base_url' => 'http://10.121.4.7:9000/',
            'connect_timeout' => 10,
            'request_timeout' => 30,
            'max_retries' => 2,
            'monitor_interval' => 5,
            'enabled' => false,
            'mode' => 'mock',
            'verify_ssl' => true,
        ];
    }
}
