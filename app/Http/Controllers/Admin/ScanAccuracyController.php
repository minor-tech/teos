<?php

// app/Http/Controllers/Admin/ScanAccuracyController.php

namespace App\Http\Controllers\Admin;

use App\Enums\ScanStatus;
use App\Http\Controllers\Controller;
use App\Models\Scan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The accuracy log for the super admin: per kind of scan and per model, how many values were read
 * and how many teachers changed before saving (last 90 days). Used to improve prompts and choose models.
 */
class ScanAccuracyController extends Controller
{
    public function __invoke(): View
    {
        $rows = Scan::acrossSchools()
            ->where('status', ScanStatus::Saved->value)
            ->whereNotNull('fields_read')
            ->where('created_at', '>=', now()->subDays(90))
            ->select([
                'kind',
                'provider',
                'model',
                DB::raw('count(*) as scans'),
                DB::raw('sum(fields_read) as fields_read'),
                DB::raw('sum(fields_corrected) as fields_corrected'),
            ])
            ->groupBy('kind', 'provider', 'model')
            ->orderBy('kind')
            ->get();

        return view('admin.scan-accuracy', ['rows' => $rows]);
    }
}
