<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Asimnet\WbaFilament\Contracts\LicenseGate;

/**
 * Test gate that denies access — stands in for a real (Paddle/Repman) gate
 * reporting an invalid or missing license.
 */
class DenyingLicenseGate implements LicenseGate
{
    public function allows(): bool
    {
        return false;
    }

    public function reason(): ?string
    {
        return 'License invalid (test).';
    }
}
