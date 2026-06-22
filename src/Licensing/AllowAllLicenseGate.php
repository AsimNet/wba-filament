<?php

namespace Asimnet\WbaFilament\Licensing;

use Asimnet\WbaFilament\Contracts\LicenseGate;

/**
 * Default, permissive {@see LicenseGate}: always allows.
 *
 * Ships as the turnkey default so install, tests and demos are never blocked
 * by licensing. Replace via `config('wba.license.gate')` with a real gate
 * once Paddle/Repman fulfillment exists (a later effort).
 */
class AllowAllLicenseGate implements LicenseGate
{
    public function allows(): bool
    {
        return true;
    }

    public function reason(): ?string
    {
        return null;
    }
}
