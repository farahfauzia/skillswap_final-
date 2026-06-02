<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SuperadminReportController extends Controller
{
    /**
     * Assign the authenticated superadmin as the handler of a report and set status to in_process.
     */
    public function handle($id)
    {
        $report = Report::findOrFail($id);
        $admin = Auth::guard('api')->user();
        $report->admin_id = $admin->id;
        $report->status = 'in_process'; // default when handling
        $report->save();
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Report assigned to superadmin and set to in_process',
            'data' => $report,
        ], Response::HTTP_OK);
    }
}
?>
