<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SkillController extends Controller
{
    /**
     * Get list of all master skills.
     */
    public function index()
    {
        $skills = Skill::all();

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Skills retrieved successfully',
            'data' => $skills
        ], 200);
    }

    /**
     * Store a new master skill.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_skill' => 'required|string|max:255|unique:skills,nama_skill',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $skill = Skill::create([
            'nama_skill' => $request->nama_skill
        ]);

        return response()->json([
            'success' => true,
            'status' => 201,
            'message' => 'Skill created successfully',
            'data' => $skill
        ], 201);
    }

    /**
     * Get the authenticated user's skills.
     */
    public function getUserSkills(Request $request)
    {
        $user = $request->user();
        $skills = $user->skills;

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'User skills retrieved successfully',
            'data' => $skills
        ], 200);
    }

    /**
     * Sync user's skills.
     */
    public function setUserSkills(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'skills' => 'required|array',
            'skills.*.id_skill' => 'required|integer|exists:skills,id',
            'skills.*.tipe' => 'required|string|in:bisa,belajar',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        
        $syncData = [];
        foreach ($request->skills as $item) {
            $syncData[$item['id_skill']] = [
                'tipe' => $item['tipe']
            ];
        }

        $user->skills()->sync($syncData);

        // Reload relationships to return clean and fresh data
        $updatedSkills = $user->fresh()->skills;

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'User skills updated successfully',
            'data' => $updatedSkills
        ], 200);
    }
}
