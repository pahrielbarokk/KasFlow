<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Menyediakan bootstrap aplikasi bersama untuk seluruh tes proyek. */
    use CreatesApplication;
}
