<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReportType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class ReportTypeController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => ReportType::all(),
        ], Response::HTTP_OK);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:report_types,name',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $type = ReportType::create($validator->validated());

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_CREATED,
            'message' => 'Report type created',
            'data' => $type,
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'data' => ReportType::findOrFail($id),
        ], Response::HTTP_OK);
    }

    public function update(Request $request, $id)
    {
        $type = ReportType::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:report_types,name,' . $id,
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $type->update($validator->validated());

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Report type updated',
            'data' => $type,
        ], Response::HTTP_OK);
    }

    public function destroy($id)
    {
        ReportType::findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'status' => Response::HTTP_OK,
            'message' => 'Report type deleted',
        ], Response::HTTP_OK);
    }
}
