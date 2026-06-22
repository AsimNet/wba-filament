<?php

namespace Asimnet\WbaFilament\Tests\Unit\Licensing;

use Asimnet\WbaFilament\Contracts\LicenseGate;
use Asimnet\WbaFilament\Licensing\AllowAllLicenseGate;
use Asimnet\WbaFilament\Tests\Fixtures\DenyingLicenseGate;
use Asimnet\WbaFilament\Tests\TestCase;
use Asimnet\WbaFilament\WbaPlugin;

class LicenseGateTest extends TestCase
{
    public function test_default_gate_allows(): void
    {
        $gate = $this->app->make(LicenseGate::class);

        $this->assertInstanceOf(AllowAllLicenseGate::class, $gate);
        $this->assertTrue($gate->allows());
        $this->assertNull($gate->reason());
    }

    public function test_plugin_license_allows_by_default(): void
    {
        $this->assertTrue(WbaPlugin::licenseAllows());
        $this->assertInstanceOf(AllowAllLicenseGate::class, WbaPlugin::licenseGate());
    }

    public function test_binding_falls_back_to_allow_when_config_is_null(): void
    {
        config()->set('wba.license.gate', null);

        $gate = $this->app->make(LicenseGate::class);

        $this->assertInstanceOf(AllowAllLicenseGate::class, $gate);
        $this->assertTrue($gate->allows());
    }

    public function test_custom_denying_gate_is_resolved_from_config(): void
    {
        config()->set('wba.license.gate', DenyingLicenseGate::class);

        $gate = $this->app->make(LicenseGate::class);

        $this->assertInstanceOf(DenyingLicenseGate::class, $gate);
        $this->assertFalse($gate->allows());
        $this->assertSame('License invalid (test).', $gate->reason());
        $this->assertFalse(WbaPlugin::licenseAllows());
    }
}
