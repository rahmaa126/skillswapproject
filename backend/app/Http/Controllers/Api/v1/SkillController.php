<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\UserSkill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = SkillCategory::withCount('skills')->get();

        return response()->json([
            'status' => 'success',
            'data' => $categories,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Skill::with('category')->where('is_active', 1);

        if ($request->has('category_id')) {
            $query->where('category_id', $request->query('category_id'));
        }

        if ($request->has('search')) {
            $search = $request->query('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $skills = $query->orderBy('name')->get();

        return response()->json([
            'status' => 'success',
            'data' => $skills,
        ]);
    }

    public function userSkills(Request $request): JsonResponse
    {
        $user = $request->user();
        $teach = $user->teachSkills()->get();
        $learn = $user->learnSkills()->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'teach' => $teach,
                'learn' => $learn,
            ],
        ]);
    }

    public function storeUserSkill(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'type' => 'required|in:teach,learn',
            'level' => 'nullable|in:beginner,intermediate,advanced',
        ]);

        $user = $request->user();

        $userSkill = UserSkill::updateOrCreate(
            [
                'user_id' => $user->id,
                'skill_id' => $validated['skill_id'],
                'type' => $validated['type'],
            ],
            [
                'level' => $validated['level'] ?? 'beginner',
                'is_active' => true,
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Skill pengguna berhasil disimpan',
            'data' => $userSkill->load('skill'),
        ]);
    }

    public function destroyUserSkill(Request $request, int $skillId, string $type): JsonResponse
    {
        UserSkill::where('user_id', $request->user()->id)
            ->where('skill_id', $skillId)
            ->where('type', $type)
            ->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Skill berhasil dihapus dari profil',
        ]);
    }
}
