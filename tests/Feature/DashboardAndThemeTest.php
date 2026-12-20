<?php

namespace Tests\Feature;

use App\Models\Edition;
use App\Models\Reading;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardAndThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_default_grimoire_theme(): void
    {
        $response = $this->getJson('/api/theme');

        $response->assertOk()
            ->assertJsonPath('theme_name', 'grimoire')
            ->assertJsonPath('theme_mode', 'auto');
    }

    public function test_authenticated_user_can_update_theme(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/theme', [
            'theme_mode' => 'fixed',
            'theme_name' => 'dark-academia',
            'fixed_season' => 'hiver',
        ]);

        $response->assertOk()
            ->assertJsonPath('theme_name', 'dark-academia')
            ->assertJsonPath('theme_mode', 'fixed')
            ->assertJsonPath('active_season', 'hiver');
    }

    public function test_dashboard_returns_accurate_reading_statistics(): void
    {
        $user = User::factory()->create([
            'reading_goal_annual' => 10,
            'rating_system' => '20_points',
        ]);
        Sanctum::actingAs($user);

        $work1 = Work::create([
            'title' => 'Dune',
            'author' => 'Frank Herbert',
            'genres' => ['Science-Fiction'],
            'created_by_user_id' => $user->id,
        ]);
        $edition1 = Edition::create([
            'work_id' => $work1->id,
            'format' => 'Relié',
            'publisher' => 'Robert Laffont',
            'language' => 'fr',
            'created_by_user_id' => $user->id,
        ]);

        Reading::create([
            'user_id' => $user->id,
            'work_id' => $work1->id,
            'edition_id' => $edition1->id,
            'status' => 'finished',
            'current_page' => 800,
            'pages_count' => 800,
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-10',
            'rating' => 19,
            'format' => 'Relié',
        ]);

        $work2 = Work::create([
            'title' => 'Circé',
            'author' => 'Madeline Miller',
            'genres' => ['Fantasy'],
            'created_by_user_id' => $user->id,
        ]);
        $edition2 = Edition::create([
            'work_id' => $work2->id,
            'format' => 'Poche',
            'publisher' => 'Pocket',
            'language' => 'fr',
            'created_by_user_id' => $user->id,
        ]);

        Reading::create([
            'user_id' => $user->id,
            'work_id' => $work2->id,
            'edition_id' => $edition2->id,
            'status' => 'reading',
            'current_page' => 200,
            'pages_count' => 400,
            'start_date' => '2026-12-01',
            'format' => 'Poche',
        ]);

        $response = $this->getJson('/api/dashboard?year=2026');

        $response->assertOk()
            ->assertJsonPath('total_finished', 1)
            ->assertJsonPath('total_pages_read', 800)
            ->assertJsonPath('reading_goal', 10)
            ->assertJsonPath('average_rating', 19)
            ->assertJsonPath('shortest_book.title', 'Dune')
            ->assertJsonPath('audio_vs_print.print', 1)
            ->assertJsonPath('genres_distribution.Science-Fiction', 1)
            ->assertJsonPath('formats_distribution.Relié', 1)
            ->assertJsonCount(1, 'current_readings');
    }

    public function test_user_can_save_custom_dashboard_widgets_and_effects_preference(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $widgets = [
            ['id' => 'kpis', 'visible' => true],
            ['id' => 'chart', 'visible' => false],
        ];

        $this->putJson('/api/user/preferences', [
            'dashboard_widgets' => $widgets,
            'enable_theme_effects' => false,
        ])->assertOk()
            ->assertJsonPath('enable_theme_effects', false)
            ->assertJsonPath('dashboard_widgets.0.id', 'kpis')
            ->assertJsonPath('dashboard_widgets.1.visible', false);

        $this->getJson('/api/user/preferences')
            ->assertOk()
            ->assertJsonPath('enable_theme_effects', false)
            ->assertJsonCount(2, 'dashboard_widgets');
    }

    public function test_admin_endpoints_enforce_role_and_return_real_stats(): void
    {
        $regularUser = User::factory()->create(['role' => User::ROLE_USER]);
        Sanctum::actingAs($regularUser);
        $this->getJson('/api/admin/dashboard')->assertForbidden();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['stats' => ['users_count', 'works_count', 'readings_count'], 'recent_users']);
    }

    public function test_custom_taxonomies_and_romance_mood_era_percentages(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // 1. Sauvegarde d'options personnalisées
        $this->putJson('/api/user/preferences', [
            'custom_taxonomies' => [
                'sub_genres' => ['Romantasy gothique'],
                'moods' => ['Feel-good'],
            ],
        ])->assertOk()
            ->assertJsonPath('custom_taxonomies.sub_genres.0', 'Romantasy gothique')
            ->assertJsonPath('custom_taxonomies.moods.0', 'Feel-good');

        // 2. Deux lectures terminées en 2026 dont 1 Romance (50%)
        $w1 = Work::create(['title' => 'A Court', 'author' => 'SJM', 'genres' => ['Fantasy', 'Romance'], 'created_by_user_id' => $user->id]);
        $e1 = Edition::create(['work_id' => $w1->id, 'format' => 'Broché', 'language' => 'fr', 'created_by_user_id' => $user->id]);
        Reading::create([
            'user_id' => $user->id,
            'work_id' => $w1->id,
            'edition_id' => $e1->id,
            'status' => 'finished',
            'pages_count' => 400,
            'current_page' => 400,
            'end_date' => '2026-05-10',
            'story_type' => 'Roman',
            'sub_genres' => ['Romantasy gothique'],
            'era' => 'Monde imaginaire',
            'moods' => ['Émouvant', 'Feel-good'],
            'spice_rating' => 4,
        ]);

        $w2 = Work::create(['title' => 'Fondation', 'author' => 'Asimov', 'genres' => ['Science-Fiction'], 'created_by_user_id' => $user->id]);
        $e2 = Edition::create(['work_id' => $w2->id, 'format' => 'Poche', 'language' => 'fr', 'created_by_user_id' => $user->id]);
        Reading::create([
            'user_id' => $user->id,
            'work_id' => $w2->id,
            'edition_id' => $e2->id,
            'status' => 'finished',
            'pages_count' => 300,
            'current_page' => 300,
            'end_date' => '2026-06-10',
            'story_type' => 'Roman',
            'sub_genres' => ['Space Opera'],
            'era' => 'Futuriste / Spatial',
            'moods' => ['Réflexif'],
        ]);

        $this->getJson('/api/dashboard?year=2026')
            ->assertOk()
            ->assertJsonPath('sub_genres_distribution.Romantasy gothique', 1)
            ->assertJsonPath('moods_distribution.Feel-good', 1)
            ->assertJsonPath('eras_distribution.Monde imaginaire', 1)
            ->assertJsonPath('story_types_distribution.Roman', 2)
            ->assertJsonPath('reading_dna.top_story_type', 'Roman')
            ->assertJsonPath('reading_dna.top_story_type_pct', 100);
    }

    public function test_reread_creates_second_reading_and_doubles_page_stats(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $work = Work::create([
            'title' => 'Le Nom du Vent',
            'author' => 'Patrick Rothfuss',
            'genres' => ['Fantasy'],
            'created_by_user_id' => $user->id,
        ]);
        $edition = Edition::create([
            'work_id' => $work->id,
            'format' => 'Broché',
            'language' => 'fr',
            'default_pages_count' => 300,
            'created_by_user_id' => $user->id,
        ]);

        // Première lecture terminée en mars 2026 (300 pages)
        $this->postJson('/api/readings', [
            'work_id' => $work->id,
            'edition_id' => $edition->id,
            'status' => 'finished',
            'pages_count' => 300,
            'current_page' => 300,
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-10',
            'is_reread' => false,
        ])->assertCreated();

        // Doublon sans is_reread => 409 Conflict
        $this->postJson('/api/readings', [
            'work_id' => $work->id,
            'edition_id' => $edition->id,
            'status' => 'reading',
            'is_reread' => false,
        ])->assertStatus(409);

        // Relecture du même livre dans le même mois => 201 Created
        $this->postJson('/api/readings', [
            'work_id' => $work->id,
            'edition_id' => $edition->id,
            'status' => 'finished',
            'pages_count' => 300,
            'current_page' => 300,
            'start_date' => '2026-03-15',
            'end_date' => '2026-03-25',
            'is_reread' => true,
        ])->assertCreated();

        // Vérifie que les 2 lectures et les 600 pages (300 + 300) sont bien comptées dans le mois de mars
        $this->getJson('/api/dashboard?year=2026')
            ->assertOk()
            ->assertJsonPath('total_finished', 2)
            ->assertJsonPath('total_pages_read', 600)
            ->assertJsonPath('rereads_count', 1)
            ->assertJsonPath('monthly_stats.2', 2)
            ->assertJsonPath('monthly_pages.2', 600);
    }
}
