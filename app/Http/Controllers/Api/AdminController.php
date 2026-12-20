<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Edition;
use App\Models\FeatureSuggestion;
use App\Models\ModificationSuggestion;
use App\Models\Reading;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Work;

class AdminController extends Controller
{
    public function dashboard()
    {
        return response()->json([
            'stats' => [
                'users_count' => User::count(),
                'works_count' => Work::count(),
                'editions_count' => Edition::count(),
                'readings_count' => Reading::count(),
                'finished_readings_count' => Reading::where('status', 'finished')->count(),
                'open_tickets_count' => SupportTicket::where('status', 'open')->count(),
                'pending_suggestions_count' => FeatureSuggestion::where('status', 'pending')->count(),
                'modification_suggestions_count' => ModificationSuggestion::where('status', 'pending')->count(),
            ],
            'recent_users' => User::query()
                ->select('id', 'name', 'email', 'role', 'created_at')
                ->withCount('readings')
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function users()
    {
        $users = User::query()
            ->select('id', 'name', 'email', 'role', 'theme_name', 'reading_goal_annual', 'created_at')
            ->withCount('readings')
            ->latest()
            ->paginate(25);

        return response()->json($users);
    }

    public function moderation()
    {
        $reviews = Reading::query()
            ->whereNotNull('review')
            ->where('review', '!=', '')
            ->with(['user:id,name', 'work:id,title,author'])
            ->latest('updated_at')
            ->limit(30)
            ->get();

        $tickets = SupportTicket::query()
            ->with('user:id,name,email')
            ->latest()
            ->limit(30)
            ->get();

        return response()->json([
            'reviews' => $reviews,
            'tickets' => $tickets,
        ]);
    }

    public function catalog()
    {
        $works = Work::query()
            ->withCount('editions')
            ->latest()
            ->limit(50)
            ->get();

        $suggestions = ModificationSuggestion::query()
            ->latest()
            ->limit(30)
            ->get();

        return response()->json([
            'works' => $works,
            'modification_suggestions' => $suggestions,
        ]);
    }
}
