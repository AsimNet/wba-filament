<?php

namespace Asimnet\WbaFilament\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * Throwaway model used to exercise the Send WhatsApp row/bulk actions against an
 * arbitrary host table (proving the actions are attachable to any Filament
 * table, not just the package's own resources).
 *
 * @property string|null $phone
 * @property string|null $name
 */
class TestRecipient extends Model
{
    protected $table = 'test_recipients';

    protected $guarded = [];

    public $timestamps = false;
}
