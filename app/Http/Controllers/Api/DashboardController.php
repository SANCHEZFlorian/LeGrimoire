<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $year = $request->query('year', date('Y'));

        // 1. Tous les livres en cours de lecture
        $currentReadings = $user->readings()
            ->where('status', 'reading')
            ->with(['work', 'edition'])
            ->orderBy('updated_at', 'desc')
            ->get();

        // 2. Livres terminés (cette année)
        $finishedThisYear = $user->readings()
            ->where('status', 'finished')
            ->whereYear('end_date', $year)
            ->with(['work', 'edition'])
            ->get();

        $totalFinished = $finishedThisYear->count();

        // 3. Total pages lues (livres terminés cette année)
        $totalPagesRead = $finishedThisYear->sum(function ($r) {
            return $r->pages_count ?? $r->edition?->default_pages_count ?? 0;
        });

        // 4. Progression totale de lecture (tous les livres en cours ou lus)
        $allReadings = $user->readings()->with(['work', 'edition'])->get();
        $allCurrentPages = $allReadings->sum('current_page');
        $allTotalPages = $allReadings->sum(function ($r) {
            return $r->pages_count ?? $r->edition?->default_pages_count ?? 0;
        });
        $progressionTotale = $allTotalPages > 0 ? round(($allCurrentPages / $allTotalPages) * 100) : 0;

        // 5. Bilan annuel — livres terminés & pages par mois
        $monthlyStats = array_fill(0, 12, 0);
        $monthlyPages = array_fill(0, 12, 0);
        $totalDaysSum = 0;
        $booksWithDurationCount = 0;

        foreach ($finishedThisYear as $r) {
            $pages = (int) ($r->pages_count ?? $r->edition?->default_pages_count ?? 0);
            if ($r->end_date) {
                $month = (int) Carbon::parse($r->end_date)->format('n');
                if ($month >= 1 && $month <= 12) {
                    $monthlyStats[$month - 1]++;
                    $monthlyPages[$month - 1] += $pages;
                }
            }

            if ($r->start_date && $r->end_date) {
                $start = Carbon::parse($r->start_date);
                $end = Carbon::parse($r->end_date);
                if ($end->greaterThanOrEqualTo($start)) {
                    $days = max(1, $start->diffInDays($end) + 1);
                    $totalDaysSum += $days;
                    $booksWithDurationCount++;
                }
            }
        }

        $averageDaysPerBook = $booksWithDurationCount > 0 ? round($totalDaysSum / $booksWithDurationCount, 1) : null;
        $daysInYearPassed = Carbon::now()->year == $year ? max(1, Carbon::now()->dayOfYear) : 365;
        $dailyReadingSpeed = round($totalPagesRead / $daysInYearPassed, 1);

        // 6. Genre principal (cette année, livres terminés)
        $genreCounts = [];
        foreach ($finishedThisYear as $r) {
            $genres = $r->work?->genres ?? [];
            if (is_array($genres)) {
                foreach ($genres as $g) {
                    if ($g) $genreCounts[$g] = ($genreCounts[$g] ?? 0) + 1;
                }
            } elseif (!empty($r->work?->genre)) {
                $genreCounts[$r->work->genre] = ($genreCounts[$r->work->genre] ?? 0) + 1;
            }
        }
        arsort($genreCounts);
        $favoriteGenre = !empty($genreCounts) ? array_key_first($genreCounts) : null;

        // 7. Livre le plus long (terminé cette année)
        $longestReading = $finishedThisYear->sortByDesc(function ($r) {
            return $r->pages_count ?? $r->edition?->default_pages_count ?? 0;
        })->first();

        $longestBook = $longestReading ? [
            'title' => $longestReading->work?->title ?? 'Titre inconnu',
            'pages_count' => $longestReading->pages_count ?? $longestReading->edition?->default_pages_count ?? 0,
        ] : null;

        // 8. Formats et répartition
        $formatsDistribution = [];
        foreach ($finishedThisYear as $r) {
            $fmt = $r->format ?? $r->edition?->format ?? 'Autre';
            $formatsDistribution[$fmt] = ($formatsDistribution[$fmt] ?? 0) + 1;
        }
        arsort($formatsDistribution);

        $mainFormat = !empty($formatsDistribution) ? array_key_first($formatsDistribution) : null;

        // 9. Auteur principal (cette année)
        $authorCounts = [];
        foreach ($finishedThisYear as $r) {
            $author = $r->work?->author;
            if ($author) {
                $authorCounts[$author] = ($authorCounts[$author] ?? 0) + 1;
            }
        }
        arsort($authorCounts);
        $mainAuthor = !empty($authorCounts) ? array_key_first($authorCounts) : null;

        // 10. Meilleur mois
        $bestMonth = null;
        $bestMonthCount = 0;
        foreach ($monthlyStats as $idx => $count) {
            if ($count > $bestMonthCount) {
                $bestMonthCount = $count;
                $bestMonth = $idx + 1;
            }
        }
        $bestMonthName = $bestMonth ? Carbon::create()->month($bestMonth)->locale('fr')->monthName : null;

        // 11. Heures écoutées (audiobooks terminés cette année)
        $listeningEntries = $user->readings()
            ->where('status', 'finished')
            ->whereYear('end_date', $year)
            ->whereNotNull('listening_hours')
            ->pluck('listening_hours');

        $totalListeningSeconds = 0;
        foreach ($listeningEntries as $entry) {
            $parts = explode(':', $entry);
            if (count($parts) === 3) {
                $totalListeningSeconds += ($parts[0] * 3600) + ($parts[1] * 60) + $parts[2];
            }
        }
        $totalListeningFormatted = sprintf(
            '%d:%02d:%02d',
            floor($totalListeningSeconds / 3600),
            floor(($totalListeningSeconds % 3600) / 60),
            $totalListeningSeconds % 60
        );

        // 12. Dernier livre terminé
        $lastFinished = $user->readings()
            ->where('status', 'finished')
            ->with(['work', 'edition'])
            ->orderBy('end_date', 'desc')
            ->first();

        // 13. Vues par mois
        $monthlyReads = $finishedThisYear->groupBy(function ($val) {
            return (int) Carbon::parse($val->end_date)->format('n');
        });

        $monthlyReadsFormatted = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyReadsFormatted[$i] = $monthlyReads->has($i) ? $monthlyReads[$i]->values() : [];
        }

        // 14. Objectif annuel
        $readingGoal = $user->reading_goal_annual;
        $goalProgress = $readingGoal && $readingGoal > 0
            ? min(100, round(($totalFinished / $readingGoal) * 100))
            : null;

        // 15. Années disponibles
        $availableYears = $user->readings()
            ->whereNotNull('end_date')
            ->pluck('end_date')
            ->map(fn($d) => (int) Carbon::parse($d)->format('Y'))
            ->unique()
            ->sort()
            ->values()
            ->toArray();

        if (!in_array((int) date('Y'), $availableYears)) {
            $availableYears[] = (int) date('Y');
            sort($availableYears);
        }

        // 16. Statistiques avancées (note moyenne, livre le plus court, favoris, sagas, relectures, audio vs écrit, tranches de notes, delta N-1)
        $ratedBooks = $finishedThisYear->whereNotNull('rating');
        $averageRating = $ratedBooks->count() > 0 ? round($ratedBooks->avg('rating'), 1) : null;

        $shortestReading = $finishedThisYear
            ->filter(fn($r) => ($r->pages_count ?? 0) > 0)
            ->sortBy('pages_count')
            ->first();
        $shortestBook = $shortestReading ? [
            'title' => $shortestReading->work?->title ?? 'Titre inconnu',
            'pages_count' => (int) $shortestReading->pages_count,
        ] : null;

        $favoritesCount = $finishedThisYear->where('is_favorite', true)->count();
        $favoritesRate = $totalFinished > 0 ? round(($favoritesCount / $totalFinished) * 100) : 0;
        $rereadsCount = $finishedThisYear->where('is_reread', true)->count();
        $seriesCount = $finishedThisYear->filter(fn($r) => !empty($r->work?->series_name))->count();

        $audioCount = 0;
        $digitalCount = 0;
        $printCount = 0;
        foreach ($finishedThisYear as $r) {
            $fmt = mb_strtolower($r->format ?? $r->edition?->format ?? '');
            if (str_contains($fmt, 'audio')) {
                $audioCount++;
            } elseif (str_contains($fmt, 'num') || str_contains($fmt, 'ebook')) {
                $digitalCount++;
            } else {
                $printCount++;
            }
        }

        $ratingsDistribution = [
            '18 – 20 (Coups de cœur)' => 0,
            '15 – 17,5 (Très bons)' => 0,
            '12 – 14,5 (Bons)' => 0,
            'Moins de 12' => 0,
        ];
        foreach ($ratedBooks as $r) {
            $score = (float) $r->rating;
            if ($score >= 18) {
                $ratingsDistribution['18 – 20 (Coups de cœur)']++;
            } elseif ($score >= 15) {
                $ratingsDistribution['15 – 17,5 (Très bons)']++;
            } elseif ($score >= 12) {
                $ratingsDistribution['12 – 14,5 (Bons)']++;
            } else {
                $ratingsDistribution['Moins de 12']++;
            }
        }

        $previousYearFinished = $user->readings()
            ->where('status', 'finished')
            ->whereYear('end_date', ((int) $year) - 1)
            ->count();
        $yoyDelta = $totalFinished - $previousYearFinished;

        // 17. Top Tropes, Citation mise en avant, Auteurs uniques & Budget
        $tropeCounts = [];
        $allQuotesPool = [];
        foreach ($finishedThisYear as $r) {
            if (is_array($r->tropes)) {
                foreach ($r->tropes as $t) {
                    if ($t) {
                        $tropeCounts[$t] = ($tropeCounts[$t] ?? 0) + 1;
                    }
                }
            }
        }
        arsort($tropeCounts);

        foreach ($allReadings as $r) {
            if (is_array($r->quotes)) {
                foreach ($r->quotes as $q) {
                    $text = is_string($q) ? trim($q) : trim((string) ($q['text'] ?? ''));
                    if ($text !== '') {
                        $allQuotesPool[] = [
                            'text' => $text,
                            'book_title' => $r->work?->title ?? 'Ouvrage',
                            'author' => $r->work?->author ?? '',
                        ];
                    }
                }
            } elseif (!empty($r->favorite_quote)) {
                $allQuotesPool[] = [
                    'text' => trim($r->favorite_quote),
                    'book_title' => $r->work?->title ?? 'Ouvrage',
                    'author' => $r->work?->author ?? '',
                ];
            }
        }
        $featuredQuote = !empty($allQuotesPool)
            ? $allQuotesPool[(int) date('z') % count($allQuotesPool)]
            : null;

        $uniqueAuthorsCount = count($authorCounts);
        $monthsElapsed = ((int) date('Y') === (int) $year) ? max(1, (int) date('n')) : 12;
        $booksPerMonthAvg = round($totalFinished / $monthsElapsed, 1);

        $budgetSpent = round((float) $allReadings->where('status', '!=', 'wishlist')->sum('price'), 2);
        $wishlistBudget = round((float) $allReadings->where('status', 'wishlist')->sum('price'), 2);

        // 18. Stats Google Sheet complémentaires : Commencés par mois, Statuts globaux, Audience, DNF, Aperçus Wishlist & TBR
        $monthlyStarted = array_fill(0, 12, 0);
        foreach ($allReadings as $r) {
            if ($r->start_date && (int) Carbon::parse($r->start_date)->format('Y') === (int) $year) {
                $m = (int) Carbon::parse($r->start_date)->format('n');
                if ($m >= 1 && $m <= 12) {
                    $monthlyStarted[$m - 1]++;
                }
            }
        }

        $statusDistribution = [
            'Terminés' => $allReadings->whereIn('status', ['finished', 'past_read'])->count(),
            'En cours' => $allReadings->where('status', 'reading')->count(),
            'Pile à lire' => $allReadings->where('status', 'to_read')->count(),
            'Wishlist' => $allReadings->where('status', 'wishlist')->count(),
            'Abandonnés (DNF)' => $allReadings->where('status', 'dnf')->count(),
        ];

        $audienceCounts = [];
        foreach ($finishedThisYear as $r) {
            $aud = $r->work?->audience ?: 'Non renseignée';
            $audienceCounts[$aud] = ($audienceCounts[$aud] ?? 0) + 1;
        }
        arsort($audienceCounts);

        $dnfThisYear = $user->readings()
            ->where('status', 'dnf')
            ->whereYear('end_date', $year)
            ->count();
        $completionRate = ($totalFinished + $dnfThisYear) > 0
            ? round(($totalFinished / ($totalFinished + $dnfThisYear)) * 100)
            : 100;

        $wishlistPreview = $allReadings->where('status', 'wishlist')->take(4)->values();
        $tbrPreview = $allReadings->where('status', 'to_read')->take(4)->values();

        // 19. Stats avancées personnalisables : % Romance, Sous-genres, Époques, Types d'ouvrage, Moods, Spicy, ADN de lecture
        $subGenreCounts = [];
        $eraCounts = [];
        $storyTypeCounts = [];
        $moodCounts = [];
        $spicyCounts = ['0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0];
        $spicySum = 0;
        $spicyRatedCount = 0;
        $romanceCount = 0;
        $romanceSubGenres = [];

        foreach ($finishedThisYear as $r) {
            $genresList = is_array($r->work?->genres) ? $r->work->genres : [];
            $subList = is_array($r->sub_genres) ? $r->sub_genres : [];
            if (!empty($r->work?->sub_genre) && !in_array($r->work->sub_genre, $subList, true)) {
                $subList[] = $r->work->sub_genre;
            }

            $isRomance = false;
            foreach (array_merge($genresList, $subList) as $label) {
                if (str_contains(mb_strtolower((string) $label), 'roman')) {
                    $isRomance = true;
                    break;
                }
            }
            if ($isRomance) {
                $romanceCount++;
                foreach ($subList as $sg) {
                    if ($sg) {
                        $romanceSubGenres[$sg] = ($romanceSubGenres[$sg] ?? 0) + 1;
                    }
                }
            }

            foreach ($subList as $sg) {
                if ($sg) {
                    $subGenreCounts[$sg] = ($subGenreCounts[$sg] ?? 0) + 1;
                }
            }

            if (!empty($r->era)) {
                $eraCounts[$r->era] = ($eraCounts[$r->era] ?? 0) + 1;
            }

            $st = $r->story_type ?: 'Roman';
            $storyTypeCounts[$st] = ($storyTypeCounts[$st] ?? 0) + 1;

            if (is_array($r->moods)) {
                foreach ($r->moods as $m) {
                    if ($m) {
                        $moodCounts[$m] = ($moodCounts[$m] ?? 0) + 1;
                    }
                }
            }

            if ($r->spice_rating !== null) {
                $spKey = (string) min(5, max(0, (int) $r->spice_rating));
                $spicyCounts[$spKey]++;
                if ((int) $r->spice_rating > 0) {
                    $spicySum += (int) $r->spice_rating;
                    $spicyRatedCount++;
                }
            }
        }

        arsort($subGenreCounts);
        arsort($romanceSubGenres);
        arsort($eraCounts);
        arsort($storyTypeCounts);
        arsort($moodCounts);

        $romancePct = $totalFinished > 0 ? round(($romanceCount / $totalFinished) * 100) : 0;
        $spicyAvg = $spicyRatedCount > 0 ? round($spicySum / $spicyRatedCount, 1) : null;

        $pctOf = fn($cnt) => $totalFinished > 0 ? min(100, (int) round(($cnt / $totalFinished) * 100)) : 0;

        $topGenreKey = $favoriteGenre;
        $topSubGenreKey = !empty($subGenreCounts) ? array_key_first($subGenreCounts) : null;
        $topEraKey = !empty($eraCounts) ? array_key_first($eraCounts) : null;
        $topMoodKey = !empty($moodCounts) ? array_key_first($moodCounts) : null;
        $topStoryTypeKey = !empty($storyTypeCounts) ? array_key_first($storyTypeCounts) : null;
        $mainFormatKey = $mainFormat;

        $readingDna = [
            'top_genre' => $topGenreKey,
            'top_genre_pct' => $topGenreKey ? $pctOf($genreCounts[$topGenreKey] ?? 0) : 0,
            'top_sub_genre' => $topSubGenreKey,
            'top_sub_genre_pct' => $topSubGenreKey ? $pctOf($subGenreCounts[$topSubGenreKey] ?? 0) : 0,
            'top_era' => $topEraKey,
            'top_era_pct' => $topEraKey ? $pctOf($eraCounts[$topEraKey] ?? 0) : 0,
            'top_mood' => $topMoodKey,
            'top_mood_pct' => $topMoodKey ? $pctOf($moodCounts[$topMoodKey] ?? 0) : 0,
            'top_story_type' => $topStoryTypeKey,
            'top_story_type_pct' => $topStoryTypeKey ? $pctOf($storyTypeCounts[$topStoryTypeKey] ?? 0) : 0,
            'main_format' => $mainFormatKey,
            'main_format_pct' => $mainFormatKey ? $pctOf($formatsDistribution[$mainFormatKey] ?? 0) : 0,
            'daily_speed' => $dailyReadingSpeed,
            'spicy_avg' => $spicyAvg,
        ];

        return response()->json([
            'current_readings' => $currentReadings,
            'total_finished' => $totalFinished,
            'total_pages_read' => (int) $totalPagesRead,
            'progression_totale' => $progressionTotale,
            'monthly_stats' => $monthlyStats,
            'monthly_started' => $monthlyStarted,
            'monthly_pages' => $monthlyPages,
            'status_distribution' => $statusDistribution,
            'audience_distribution' => $audienceCounts,
            'dnf_count' => $dnfThisYear,
            'completion_rate' => $completionRate,
            'wishlist_preview' => $wishlistPreview,
            'tbr_preview' => $tbrPreview,
            'romance_stats' => [
                'count' => $romanceCount,
                'percentage' => $romancePct,
                'sub_genres' => $romanceSubGenres,
            ],
            'sub_genres_distribution' => $subGenreCounts,
            'eras_distribution' => $eraCounts,
            'story_types_distribution' => $storyTypeCounts,
            'moods_distribution' => $moodCounts,
            'spicy_distribution' => $spicyCounts,
            'spicy_average' => $spicyAvg,
            'reading_dna' => $readingDna,
            'current_year' => (int) $year,
            'available_years' => $availableYears,
            'favorite_genre' => $favoriteGenre,
            'genres_distribution' => array_slice($genreCounts, 0, 10, true),
            'formats_distribution' => $formatsDistribution,
            'longest_book' => $longestBook,
            'shortest_book' => $shortestBook,
            'main_format' => $mainFormat,
            'main_author' => $mainAuthor,
            'top_authors' => array_slice($authorCounts, 0, 5, true),
            'unique_authors_count' => $uniqueAuthorsCount,
            'books_per_month_avg' => $booksPerMonthAvg,
            'top_tropes' => array_slice($tropeCounts, 0, 6, true),
            'featured_quote' => $featuredQuote,
            'budget_spent' => $budgetSpent,
            'wishlist_budget' => $wishlistBudget,
            'best_month' => $bestMonthName,
            'best_month_count' => $bestMonthCount,
            'average_days_per_book' => $averageDaysPerBook,
            'daily_reading_speed' => $dailyReadingSpeed,
            'average_rating' => $averageRating,
            'favorites_count' => $favoritesCount,
            'favorites_rate' => $favoritesRate,
            'rereads_count' => $rereadsCount,
            'series_count' => $seriesCount,
            'audio_vs_print' => [
                'audio' => $audioCount,
                'print' => $printCount,
                'digital' => $digitalCount,
            ],
            'ratings_distribution' => $ratingsDistribution,
            'previous_year_finished' => $previousYearFinished,
            'yoy_delta' => $yoyDelta,
            'heures_ecoutees' => $totalListeningFormatted,
            'last_finished' => $lastFinished,
            'monthly_reads' => $monthlyReadsFormatted,
            'reading_goal' => $readingGoal,
            'reading_goal_progress' => $goalProgress,
            'rating_system' => $user->rating_system ?? '20_points',
            'dashboard_widgets' => $user->dashboard_widgets,
        ]);
    }
}
