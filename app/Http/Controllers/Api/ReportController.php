<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\ReportType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $reports = Report::where('user_id', $user->id)
            ->with(['reportType', 'admin'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $reports,
        ], Response::HTTP_OK);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'report_type_id' => 'required|integer|exists:report_types,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $report = Report::create([
            'user_id' => $user->id,
            'report_type_id' => $request->report_type_id,
            'title' => $request->title,
            'description' => $request->description,
            'status' => 'old',
        ]);

        $report->load(['reportType']);

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_CREATED,
            'message' => 'Report created successfully',
            'data' => $report,
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $report = Report::with(['user', 'reportType', 'admin'])->findOrFail($id);

        if ($report->user_id !== $user->id && !in_array($user->role, ['admin', 'superadmin'])) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Access denied',
            ], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $report,
        ], Response::HTTP_OK);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        $report = Report::findOrFail($id);

        if ($report->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Only the reporter can update this report',
            ], Response::HTTP_FORBIDDEN);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $report->update($validator->validated());

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Report updated successfully',
            'data' => $report,
        ], Response::HTTP_OK);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $report = Report::findOrFail($id);

        if ($report->user_id !== $user->id && !in_array($user->role, ['admin', 'superadmin'])) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_FORBIDDEN,
                'message' => 'Access denied',
            ], Response::HTTP_FORBIDDEN);
        }

        $report->delete();

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Report deleted successfully',
        ], Response::HTTP_OK);
    }

    public function reportTypes()
    {
        $types = ReportType::all();

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $types,
        ], Response::HTTP_OK);
    }

    // ---- Admin endpoints ----

    public function adminIndex(Request $request)
    {
        $query = Report::with(['user', 'reportType', 'admin'])->latest();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('report_type_id')) {
            $query->where('report_type_id', $request->report_type_id);
        }

        $reports = $query->get();

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => $reports,
        ], Response::HTTP_OK);
    }

    public function updateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:old,needs_action,in_process,resolved',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $report = Report::findOrFail($id);
        $report->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Report status updated successfully',
            'data' => $report,
        ], Response::HTTP_OK);
    }

    public function assignAdmin(Request $request, $id)
    {
        $user = $request->user();

        $report = Report::findOrFail($id);
        $report->update(['admin_id' => $user->id]);

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Report assigned successfully',
            'data' => $report,
        ], Response::HTTP_OK);
    }
}
