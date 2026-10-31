<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\SwapSession;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DiscoverPageSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure categories exist
        $catWeb = SkillCategory::firstOrCreate(['name' => 'Web Development']);
        $catDesign = SkillCategory::firstOrCreate(['name' => 'UI/UX & Visual Design']);
        $catBusiness = SkillCategory::firstOrCreate(['name' => 'Digital Marketing & Bisnis']);
        $catLanguage = SkillCategory::firstOrCreate(['name' => 'Bahasa Asing']);
        $catDevOps = SkillCategory::firstOrCreate(['name' => 'Cloud & DevOps']);

        // 2. Ensure specific skills from the screenshot exist
        $skillsData = [
            ['name' => 'Laravel Framework', 'category_id' => $catWeb->id],
            ['name' => 'Vue.js', 'category_id' => $catWeb->id],
            ['name' => 'English for Tech Speaking', 'category_id' => $catLanguage->id],
            ['name' => 'Figma UI Design', 'category_id' => $catDesign->id],
            ['name' => 'Graphic Design', 'category_id' => $catDesign->id],
            ['name' => 'UI/UX Design', 'category_id' => $catDesign->id],
            ['name' => 'Figma Mastery', 'category_id' => $catDesign->id],
            ['name' => 'Digital Marketing', 'category_id' => $catBusiness->id],
            ['name' => 'Web Programming', 'category_id' => $catWeb->id],
            ['name' => 'Programming', 'category_id' => $catWeb->id],
            ['name' => 'React & Next.js', 'category_id' => $catWeb->id],
            ['name' => 'Docker & Kubernetes', 'category_id' => $catDevOps->id],
        ];

        $skillsMap = [];
        foreach ($skillsData as $sd) {
            $skillsMap[$sd['name']] = Skill::firstOrCreate(
                ['name' => $sd['name']],
                ['category_id' => $sd['category_id'], 'is_active' => 1]
            );
        }

        // 3. User 1: Admin SkillSwap (@user1)
        $admin = User::updateOrCreate(
            ['email' => 'admin@skillswap.com'],
            [
                'name' => 'Admin SkillSwap',
                'username' => 'user1',
                'password' => Hash::make('password'),
                'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
                'bio' => 'Pengguna antusias dalam bertukar keahlian dan belajar hal baru bersama komunitas SkillSwap.',
                'location' => 'Global Community',
                'role' => 'admin',
                'level' => 1,
                'rating' => 5.00,
                'is_active' => 1,
                'is_online' => 1,
                'email_verified_at' => now(),
            ]
        );
        UserSkill::where('user_id', $admin->id)->delete();
        UserSkill::create([
            'user_id' => $admin->id,
            'skill_id' => $skillsMap['Laravel Framework']->id,
            'type' => 'teach',
            'level' => 'intermediate',
            'is_verified' => 1,
        ]);

        // 4. User 2: Budi Santoso (@user2)
        $budi = User::updateOrCreate(
            ['email' => 'budi.santoso@skillswap.com'],
            [
                'name' => 'Budi Santoso',
                'username' => 'user2',
                'password' => Hash::make('password'),
                'avatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200&auto=format&fit=crop&q=80',
                'bio' => 'Pengguna antusias dalam bertukar keahlian dan belajar hal baru bersama komunitas SkillSwap.',
                'location' => 'Global Community',
                'role' => 'user',
                'level' => 2,
                'rating' => 5.00,
                'is_active' => 1,
                'is_online' => 1,
                'email_verified_at' => now(),
            ]
        );
        UserSkill::where('user_id', $budi->id)->delete();
        UserSkill::create([
            'user_id' => $budi->id,
            'skill_id' => $skillsMap['Laravel Framework']->id,
            'type' => 'teach',
            'level' => 'advanced',
            'is_verified' => 1,
        ]);
        UserSkill::create([
            'user_id' => $budi->id,
            'skill_id' => $skillsMap['Vue.js']->id,
            'type' => 'learn',
            'level' => 'beginner',
        ]);
        UserSkill::create([
            'user_id' => $budi->id,
            'skill_id' => $skillsMap['English for Tech Speaking']->id,
            'type' => 'learn',
            'level' => 'beginner',
        ]);
        UserSkill::create([
            'user_id' => $budi->id,
            'skill_id' => $skillsMap['Figma UI Design']->id,
            'type' => 'learn',
            'level' => 'beginner',
        ]);

        // 5. User 3: Alex Rivers (@alexrivers)
        $alex = User::updateOrCreate(
            ['email' => 'alex.rivers@skillswap.com'],
            [
                'name' => 'Alex Rivers',
                'username' => 'alexrivers',
                'password' => Hash::make('password'),
                'avatar' => 'https://images.unsplash.com/photo-1570295999919-56ceb5ecca61?w=200&auto=format&fit=crop&q=80',
                'bio' => 'Visual designer & UI specialist transitioning into creative coding. Excited to teach Graphic Design in exchange for React & Python.',
                'location' => 'San Francisco, CA (Remote)',
                'role' => 'user',
                'level' => 5,
                'rating' => 5.00,
                'is_active' => 1,
                'is_online' => 1,
                'email_verified_at' => now(),
            ]
        );
        UserSkill::where('user_id', $alex->id)->delete();
        // Alex Teach skills
        $alexTeach = [
            ['skill' => 'Graphic Design', 'level' => 'advanced'],
            ['skill' => 'UI/UX Design', 'level' => 'advanced'],
            ['skill' => 'Figma Mastery', 'level' => 'advanced'],
            ['skill' => 'Digital Marketing', 'level' => 'intermediate'],
            ['skill' => 'Web Programming', 'level' => 'advanced'],
            ['skill' => 'Laravel Framework', 'level' => 'intermediate'],
        ];
        foreach ($alexTeach as $t) {
            UserSkill::create([
                'user_id' => $alex->id,
                'skill_id' => $skillsMap[$t['skill']]->id,
                'type' => 'teach',
                'level' => $t['level'],
                'is_verified' => 1,
            ]);
        }
        // Alex Learn skills
        $alexLearn = [
            ['skill' => 'Programming', 'level' => 'intermediate'],
            ['skill' => 'React & Next.js', 'level' => 'intermediate'],
            ['skill' => 'Docker & Kubernetes', 'level' => 'intermediate'],
        ];
        foreach ($alexLearn as $l) {
            UserSkill::create([
                'user_id' => $alex->id,
                'skill_id' => $skillsMap[$l['skill']]->id,
                'type' => 'learn',
                'level' => $l['level'],
            ]);
        }

        // Add 2 reviews for Alex Rivers to make "(2 ulasan)" exact
        Review::where('reviewee_id', $alex->id)->delete();
        $dummySwap = SwapSession::first();
        if ($dummySwap) {
            Review::create([
                'session_id' => $dummySwap->id,
                'reviewer_id' => $budi->id,
                'reviewee_id' => $alex->id,
                'rating' => 5,
                'comment' => 'Desain mentor yang sangat luar biasa!',
            ]);
            Review::create([
                'session_id' => $dummySwap->id,
                'reviewer_id' => $admin->id,
                'reviewee_id' => $alex->id,
                'rating' => 5,
                'comment' => 'Penjelasan Figma & UI/UX sangat mudah dipahami.',
            ]);
        }

        // 6. Ensure total users reaches 19 to match "19 Pengguna Terdaftar"
        $currentCount = User::where('is_active', 1)->count();
        $targetCount = 19;
        $needed = $targetCount - $currentCount;

        $sampleUsers = [
            ['name' => 'Jessica Taylor', 'username' => 'jtaylor', 'location' => 'London, UK', 'teach' => 'Digital Marketing', 'learn' => 'Vue.js'],
            ['name' => 'Marcus Chen', 'username' => 'marcus_c', 'location' => 'Singapore', 'teach' => 'Docker & Kubernetes', 'learn' => 'UI/UX Design'],
            ['name' => 'Sarah Jenkins', 'username' => 's_jenkins', 'location' => 'Toronto, Canada', 'teach' => 'English for Tech Speaking', 'learn' => 'Programming'],
            ['name' => 'Kenji Sato', 'username' => 'kenji_tokyo', 'location' => 'Tokyo, Japan', 'teach' => 'Web Programming', 'learn' => 'Graphic Design'],
            ['name' => 'Chloe Bennett', 'username' => 'chloe_b', 'location' => 'Melbourne, Australia', 'teach' => 'React & Next.js', 'learn' => 'Laravel Framework'],
            ['name' => 'David Miller', 'username' => 'david_m', 'location' => 'Berlin, Germany', 'teach' => 'Figma Mastery', 'learn' => 'Docker & Kubernetes'],
            ['name' => 'Priya Sharma', 'username' => 'priya_tech', 'location' => 'Bangalore, India', 'teach' => 'Programming', 'learn' => 'React & Next.js'],
            ['name' => 'Lucas Silva', 'username' => 'lucas_sp', 'location' => 'Sao Paulo, Brazil', 'teach' => 'UI/UX Design', 'learn' => 'Figma UI Design'],
            ['name' => 'Mei Lin', 'username' => 'mei_lin', 'location' => 'Taipei, Taiwan', 'teach' => 'Graphic Design', 'learn' => 'Digital Marketing'],
            ['name' => 'Noah Williams', 'username' => 'noah_w', 'location' => 'Austin, TX', 'teach' => 'Docker & Kubernetes', 'learn' => 'English for Tech Speaking'],
            ['name' => 'Aria Montgomery', 'username' => 'aria_m', 'location' => 'Global Community', 'teach' => 'Laravel Framework', 'learn' => 'Programming'],
            ['name' => 'Felix Kjell', 'username' => 'felix_k', 'location' => 'Stockholm, Sweden', 'teach' => 'Web Programming', 'learn' => 'UI/UX Design'],
            ['name' => 'Nadia Putri', 'username' => 'nadiap', 'location' => 'Jakarta, Indonesia', 'teach' => 'Figma UI Design', 'learn' => 'React & Next.js'],
        ];

        for ($i = 0; $i < $needed && $i < count($sampleUsers); $i++) {
            $su = $sampleUsers[$i];
            $u = User::create([
                'name' => $su['name'],
                'username' => $su['username'],
                'email' => $su['username'].'@skillswap.com',
                'password' => Hash::make('password'),
                'avatar' => 'https://ui-avatars.com/api/?name='.urlencode($su['name']).'&background=7c5cff&color=fff',
                'bio' => 'Pengguna antusias dalam bertukar keahlian dan belajar hal baru bersama komunitas SkillSwap.',
                'location' => $su['location'],
                'role' => 'user',
                'level' => rand(1, 4),
                'rating' => 5.00,
                'is_active' => 1,
                'is_online' => rand(0, 1),
                'email_verified_at' => now(),
            ]);

            if (isset($skillsMap[$su['teach']])) {
                UserSkill::create([
                    'user_id' => $u->id,
                    'skill_id' => $skillsMap[$su['teach']]->id,
                    'type' => 'teach',
                    'level' => 'intermediate',
                    'is_verified' => 1,
                ]);
            }
            if (isset($skillsMap[$su['learn']])) {
                UserSkill::create([
                    'user_id' => $u->id,
                    'skill_id' => $skillsMap[$su['learn']]->id,
                    'type' => 'learn',
                    'level' => 'beginner',
                ]);
            }
        }
    }
}
