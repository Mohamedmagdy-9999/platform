<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Log;

trait WritesAdminLog
{
    private function log($details)
    {
        $log = new Log();
        $log->username = auth()->guard('admin')->user()->name;
        $log->details = $details;
        $log->save();
    }
}
