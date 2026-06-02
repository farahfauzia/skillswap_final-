<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    /**
     * Search and filter partners.
     */
    public function searchPartners(Request $request)
    {
        $currentUser = $request->user();

        // Start user query, exclude current user and only search for 'user' role
        $query = User::query()
            ->where('id', '!=', $currentUser->id)
            ->where('role', 'user');

        // Filter by skill the partner can teach ('bisa')
        if ($request->filled('bisa_skill')) {
            $bisaSkills = is_array($request->bisa_skill)
                ? $request->bisa_skill
                : array_filter(explode(',', $request->bisa_skill));

            if (!empty($bisaSkills)) {
                $query->whereHas('skills', function ($q) use ($bisaSkills) {
                    $q->whereIn('skills.id', $bisaSkills)
                      ->where('user_skills.tipe', 'bisa');
                });
            }
        }

        // Filter by skill the partner wants to learn ('belajar')
        if ($request->filled('belajar_skill')) {
            $belajarSkills = is_array($request->belajar_skill)
                ? $request->belajar_skill
                : array_filter(explode(',', $request->belajar_skill));

            if (!empty($belajarSkills)) {
                $query->whereHas('skills', function ($q) use ($belajarSkills) {
                    $q->whereIn('skills.id', $belajarSkills)
                      ->where('user_skills.tipe', 'belajar');
                });
            }
        }

        // Search by partner's name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', '%' . $search . '%');
        }

        // Eager load the skills relation
        $partners = $query->with('skills')->get();

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Partners retrieved successfully',
            'data' => $partners
        ], 200);
    }
}
