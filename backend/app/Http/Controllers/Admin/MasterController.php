<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\BattleQuestion;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MasterController extends Controller
{
    // ================= USERS =================
    public function users(Request $request): View
    {
        $query = User::withCount(['userSkills', 'badges']);

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"));
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.master.users', compact('users'));
    }

    public function toggleUserStatus(int $id): JsonResponse|RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->is_active = ! $user->is_active;
        $user->save();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Status pengguna '.$user->name.' berhasil diubah menjadi '.($user->is_active ? 'Aktif' : 'Nonaktif'),
                'is_active' => $user->is_active,
            ]);
        }

        return back()->with('success', 'Status user berhasil diperbarui.');
    }

    // ================= CATEGORIES =================
    public function categories(): View
    {
        $categories = SkillCategory::withCount('skills')->orderBy('name')->get();

        return view('admin.master.categories', compact('categories'));
    }

    public function storeCategory(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:skill_categories,name',
        ]);

        $category = SkillCategory::create($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Kategori '.$category->name.' berhasil ditambahkan',
                'category' => $category,
            ]);
        }

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $category = SkillCategory::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:skill_categories,name,'.$id,
        ]);

        $category->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Kategori berhasil diperbarui',
                'category' => $category,
            ]);
        }

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function deleteCategory(int $id): JsonResponse|RedirectResponse
    {
        $category = SkillCategory::findOrFail($id);
        $name = $category->name;
        $category->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Kategori '.$name.' berhasil dihapus',
            ]);
        }

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    // ================= SKILLS =================
    public function skills(Request $request): View
    {
        $categories = SkillCategory::orderBy('name')->get();
        $query = Skill::with('category')->withCount(['userSkills', 'questions']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $skills = $query->orderBy('name')->paginate(15);

        return view('admin.master.skills', compact('skills', 'categories'));
    }

    public function storeSkill(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:skill_categories,id',
            'name' => 'required|string|max:100|unique:skills,name',
            'description' => 'nullable|string',
        ]);

        $skill = Skill::create(array_merge($validated, ['is_active' => 1]));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Skill '.$skill->name.' berhasil ditambahkan',
                'skill' => $skill->load('category'),
            ]);
        }

        return back()->with('success', 'Skill berhasil ditambahkan.');
    }

    public function toggleSkillStatus(int $id): JsonResponse|RedirectResponse
    {
        $skill = Skill::findOrFail($id);
        $skill->is_active = ! $skill->is_active;
        $skill->save();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Status skill '.$skill->name.' diperbarui',
                'is_active' => $skill->is_active,
            ]);
        }

        return back()->with('success', 'Status skill berhasil diperbarui.');
    }

    // ================= BADGES =================
    public function badges(): View
    {
        $badges = Badge::withCount('users')->get();

        return view('admin.master.badges', compact('badges'));
    }

    public function storeBadge(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'icon' => 'required|string|max:50',
            'criteria_key' => 'required|string|max:50|unique:badges,criteria_key',
        ]);

        $badge = Badge::create($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Badge '.$badge->name.' berhasil ditambahkan',
                'badge' => $badge,
            ]);
        }

        return back()->with('success', 'Badge berhasil ditambahkan.');
    }

    // ================= QUESTIONS =================
    public function questions(Request $request): View
    {
        $skills = Skill::where('is_active', 1)->orderBy('name')->get();
        $query = BattleQuestion::with(['skill', 'creator']);

        if ($request->filled('skill_id')) {
            $query->where('skill_id', $request->skill_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $questions = $query->latest('created_at')->paginate(12);

        return view('admin.master.questions', compact('questions', 'skills'));
    }

    public function storeQuestion(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'question' => 'required|string',
            'options' => 'required|array|min:2',
            'options.*' => 'required|string',
            'correct_option' => 'required|integer|min:0',
            'difficulty' => 'required|in:easy,medium,hard',
            'points' => 'required|integer|min:5|max:100',
            'explanation' => 'nullable|string',
        ]);

        $question = BattleQuestion::create([
            'skill_id' => $validated['skill_id'],
            'question' => $validated['question'],
            'options' => array_values($validated['options']),
            'correct_option' => $validated['correct_option'],
            'difficulty' => $validated['difficulty'],
            'points' => $validated['points'],
            'explanation' => $validated['explanation'] ?? null,
            'source' => 'manual',
            'status' => 'approved',
            'created_by' => auth()->id() ?? 1,
            'reviewed_by' => auth()->id() ?? 1,
            'reviewed_at' => now(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Soal battle berhasil ditambahkan ke bank soal',
                'question' => $question->load('skill'),
            ]);
        }

        return back()->with('success', 'Soal battle berhasil ditambahkan.');
    }

    public function approveQuestion(int $id): JsonResponse|RedirectResponse
    {
        $question = BattleQuestion::findOrFail($id);
        $question->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id() ?? 1,
            'reviewed_at' => now(),
        ]);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Soal telah disetujui (Approved)',
            ]);
        }

        return back()->with('success', 'Soal telah disetujui.');
    }
}
