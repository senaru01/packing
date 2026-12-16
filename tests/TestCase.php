<?php

namespace Tests;

use App\Enums\Workstation;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Operator memilih menu kerja seperti setelah login.
     */
    protected function atWorkstation(Workstation $workstation): static
    {
        return $this->withSession([Workstation::SESSION_KEY => $workstation->value]);
    }
}
