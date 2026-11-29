<?php

namespace App\Http\Controllers;

/**
 * The old wellness packages (and their admin screens) were retired in
 * November 2026; their public URLs redirect to /coaching in routes/web.php.
 * Only the Healthy Living page remains here.
 */
class PackageController extends Controller
{
    public function healthyliving()
    {
        return view('frontendviews.healthyliving.index');
    }
}
