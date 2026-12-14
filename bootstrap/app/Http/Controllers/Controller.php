<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    /** Menyediakan otorisasi, dispatch job, dan validasi untuk semua controller. */
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
}
