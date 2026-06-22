<?php

namespace Asimnet\WbaFilament\Contracts;

use Asimnet\WbaFilament\Licensing\AllowAllLicenseGate;

/**
 * Gates access to the paid plugin's features behind a license check.
 *
 * This is the single seam the plugin consults to decide whether its
 * Filament surfaces (resources/pages) should be accessible. The package
 * binds {@see AllowAllLicenseGate} by default, which ALWAYS allows — so a
 * fresh install, the test suite and demos work out of the box without any
 * license configured.
 *
 * Real fulfillment (Paddle/Cashier or a private Composer registry such as
 * Repman/Packistry issuing per-customer tokens) binds its own implementation
 * via `config('wba.license.gate')`. That implementation is intentionally OUT
 * OF SCOPE here — only the seam and the permissive default ship now.
 */
interface LicenseGate
{
    /**
     * Whether the current install holds a valid license for the plugin.
     *
     * Implementations MUST default to a permissive answer when no license
     * mechanism is configured, so turnkey installs are never blocked.
     */
    public function allows(): bool;

    /**
     * Optional human-readable reason a license check failed.
     *
     * Returns null when {@see allows()} is true.
     */
    public function reason(): ?string;
}
