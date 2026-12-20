<template>
  <div class="dashboard-container">
    <div class="dashboard-header">
      <div>
        <h1 class="page-title"><Icon name="PhGauge" weight="duotone" /> Tableau de Bord</h1>
        <p class="dashboard-subtitle" v-if="data">
          Bilan {{ data.current_year }}
          <span v-if="data.previous_year_finished > 0" class="yoy-badge" :class="data.yoy_delta >= 0 ? 'yoy-up' : 'yoy-down'">
            <Icon :name="data.yoy_delta >= 0 ? 'PhTrendUp' : 'PhTrendDown'" weight="bold" size="14" />
            {{ data.yoy_delta >= 0 ? '+' : '' }}{{ data.yoy_delta }} vs {{ data.current_year - 1 }}
          </span>
        </p>
      </div>

      <div class="header-actions">
        <div class="year-selector">
          <CustomSelect v-model="selectedYear" :options="yearOptions" @change="fetchDashboard" />
        </div>
        <button
          type="button"
          class="btn-customize"
          :class="{ active: showCustomizer }"
          @click="showCustomizer = !showCustomizer"
        >
          <Icon name="PhSlidersHorizontal" weight="duotone" size="18" />
          <span>Personnaliser</span>
        </button>
      </div>
    </div>

    <!-- Barre des 3 onglets du Tableau de Bord -->
    <nav class="dash-tabs" role="tablist" aria-label="Vues du tableau de bord">
      <button
        v-for="tab in dashboardTabs"
        :key="tab.id"
        type="button"
        role="tab"
        :aria-selected="activeDashTab === tab.id"
        class="dash-tab"
        :class="{ active: activeDashTab === tab.id }"
        @click="activeDashTab = tab.id"
      >
        <Icon :name="tab.icon" :weight="activeDashTab === tab.id ? 'fill' : 'duotone'" size="18" />
        <span>{{ tab.label }}</span>
      </button>
    </nav>

    <!-- Panneau de personnalisation du Tableau de Bord -->
    <Transition name="panel-fade">
      <section v-if="showCustomizer" class="customizer-panel" aria-label="Personnalisation du tableau de bord">
        <div class="customizer-header">
          <div>
            <h2><Icon name="PhLayout" weight="duotone" /> Agencer mon Tableau de Bord</h2>
            <p>Activez, masquez ou réordonnez les blocs statistiques selon vos envies.</p>
          </div>
          <div class="customizer-header-actions">
            <button type="button" class="btn-reset-layout" @click="resetWidgets">
              <Icon name="PhArrowCounterClockwise" weight="bold" size="15" /> Réinitialiser
            </button>
            <button type="button" class="btn-close-panel" @click="showCustomizer = false" aria-label="Fermer le panneau">
              <Icon name="PhX" weight="bold" size="16" />
            </button>
          </div>
        </div>

        <div class="widgets-config-grid">
          <div
            v-for="(w, idx) in widgetConfig"
            :key="w.id"
            class="widget-config-row"
            :class="{ disabled: !w.visible }"
          >
            <label class="switch-label">
              <input type="checkbox" class="sr-only" v-model="w.visible" @change="saveWidgetPreferences" />
              <span class="custom-switch" :class="{ checked: w.visible }">
                <span class="switch-thumb"></span>
              </span>
              <span class="widget-name">
                <Icon :name="w.icon" weight="duotone" size="18" />
                {{ w.label }}
              </span>
            </label>

            <div class="order-controls">
              <Tooltip text="Monter ce bloc">
                <button type="button" class="order-btn" :disabled="idx === 0" aria-label="Monter" @click="moveWidget(idx, -1)">
                  <Icon name="PhArrowUp" weight="bold" size="14" />
                </button>
              </Tooltip>
              <Tooltip text="Descendre ce bloc">
                <button type="button" class="order-btn" :disabled="idx === widgetConfig.length - 1" aria-label="Descendre" @click="moveWidget(idx, 1)">
                  <Icon name="PhArrowDown" weight="bold" size="14" />
                </button>
              </Tooltip>
            </div>
          </div>
        </div>
      </section>
    </Transition>

    <div v-if="isLoading" class="loading-state">
      Chargement de vos statistiques...
    </div>

    <div v-else-if="data" class="dashboard-content">
      <template v-for="widget in visibleWidgetsForTab" :key="widget.id">
        <!-- ════════ ONGLET 1 : VUE D'ENSEMBLE ════════ -->

        <!-- Citation du Grimoire -->
        <section v-if="widget.id === 'featured_quote' && data.featured_quote" class="featured-quote-section">
          <blockquote class="featured-quote-card">
            <Icon name="PhQuotes" weight="duotone" size="26" class="quote-ornament" />
            <p class="fq-text">« {{ data.featured_quote.text }} »</p>
            <footer class="fq-source">
              <strong>{{ data.featured_quote.book_title }}</strong>
              <span v-if="data.featured_quote.author"> — {{ data.featured_quote.author }}</span>
            </footer>
          </blockquote>
        </section>

        <!-- Lectures en cours avec raccourcis +10p / +50p / Lu -->
        <section
          v-else-if="widget.id === 'current_readings' && data.current_readings && data.current_readings.length > 0"
          class="current-reading-section"
        >
          <div class="section-header">
            <h2 class="section-title"><Icon name="PhBookOpen" weight="duotone" /> Lectures en cours</h2>
            <router-link to="/reading" class="link-all">Ouvrir dans Ma Bibliothèque →</router-link>
          </div>
          <div class="current-books-grid">
            <div v-for="reading in data.current_readings" :key="reading.id" class="current-book-card">
              <img :src="reading.book.cover_url || placeholder" :alt="reading.book.title" class="book-cover" @click="openDetail(reading)" />
              <div class="book-details">
                <h3 @click="openDetail(reading)" class="clickable-title">{{ reading.book.title }}</h3>
                <p class="author">{{ reading.book.author }}</p>
                <div class="progress-wrapper">
                  <div class="progress-bar-bg">
                    <div class="progress-bar-fill" :style="{ width: getProgressPct(reading) + '%' }"></div>
                  </div>
                  <div class="progress-text">
                    <span>{{ reading.current_page }} / {{ reading.pages_count || reading.book?.pages_count || '?' }} p.</span>
                    <span class="progress-pct">{{ getProgressPct(reading) }}%</span>
                  </div>
                </div>
                <div class="dash-quick-actions">
                  <button type="button" class="quick-btn" @click="quickStep(reading, 10)">+10 p.</button>
                  <button type="button" class="quick-btn" @click="quickStep(reading, 50)">+50 p.</button>
                  <button type="button" class="quick-btn finish" @click="quickFinish(reading)">
                    <Icon name="PhCheckCircle" weight="bold" size="14" /> Lu
                  </button>
                  <button type="button" class="quick-btn subtle" @click="openDetail(reading)">Fiche</button>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- KPIs 3x2 -->
        <section v-else-if="widget.id === 'kpis'" class="stats-grid">
          <div class="stat-card">
            <Icon name="PhBookOpenText" weight="duotone" class="stat-icon" />
            <div class="stat-value">{{ data.total_finished }}</div>
            <div class="stat-label">Livres terminés</div>
          </div>
          <div class="stat-card">
            <Icon name="PhFiles" weight="duotone" class="stat-icon" />
            <div class="stat-value">{{ data.total_pages_read.toLocaleString('fr-FR') }}</div>
            <div class="stat-label">Pages lues</div>
          </div>
          <div class="stat-card">
            <Icon name="PhGauge" weight="duotone" class="stat-icon" />
            <div class="stat-value">{{ data.daily_reading_speed || 0 }} <small>p/j</small></div>
            <div class="stat-label">Rythme quotidien</div>
          </div>
          <div class="stat-card">
            <Icon name="PhHourglass" weight="duotone" class="stat-icon" />
            <div class="stat-value">{{ data.average_days_per_book || '—' }} <small v-if="data.average_days_per_book">j</small></div>
            <div class="stat-label">Temps moyen / livre</div>
          </div>
          <div class="stat-card">
            <Icon name="PhHeadphones" weight="duotone" class="stat-icon" />
            <div class="stat-value">{{ data.heures_ecoutees }}</div>
            <div class="stat-label">Heures écoutées</div>
          </div>
          <div class="stat-card">
            <Icon name="PhStar" weight="duotone" class="stat-icon" />
            <div class="stat-value">{{ data.average_rating != null ? formatRating(data.average_rating) : '—' }}</div>
            <div class="stat-label">Note moyenne</div>
          </div>
        </section>

        <!-- Défi annuel -->
        <section v-else-if="widget.id === 'goal' && data.reading_goal" class="goal-challenge-section">
          <div class="goal-card">
            <div class="goal-header">
              <div class="goal-title-wrap">
                <Icon name="PhTrophy" weight="duotone" class="goal-icon" />
                <div>
                  <h3 class="goal-title">Défi de lecture {{ data.current_year }}</h3>
                  <p class="goal-subtitle">
                    {{ data.total_finished }} sur {{ data.reading_goal }} livres lus
                    <span v-if="data.reading_goal - data.total_finished > 0">
                      — encore {{ data.reading_goal - data.total_finished }} livre(s) pour réussir votre défi !
                    </span>
                    <span v-else class="goal-achieved">
                      — Félicitations ! Votre objectif est brillamment atteint !
                      <Icon name="PhConfetti" weight="duotone" size="18" />
                    </span>
                  </p>
                </div>
              </div>
              <span class="goal-pct">{{ data.reading_goal_progress }}%</span>
            </div>
            <div class="goal-bar-bg">
              <div class="goal-bar-fill" :style="{ width: Math.min(100, data.reading_goal_progress) + '%' }"></div>
            </div>
          </div>
        </section>

        <!-- Graphique annuel -->
        <section v-else-if="widget.id === 'chart'" class="chart-section">
          <h2 class="section-title"><Icon name="PhTrendUp" weight="duotone" /> Bilan Annuel ({{ data.current_year }})</h2>
          <AnnualChart :monthlyStats="data.monthly_stats" :monthlyStarted="data.monthly_started" :monthlyPages="data.monthly_pages" :year="data.current_year" />
        </section>

        <!-- Dernier livre terminé -->
        <section v-else-if="widget.id === 'last_finished' && data.last_finished" class="last-finished-section">
          <h2 class="section-title"><Icon name="PhBookBookmark" weight="duotone" /> Dernier livre terminé</h2>
          <div class="last-finished-card" @click="openDetail(data.last_finished)">
            <img :src="data.last_finished.book.cover_url || placeholder" :alt="data.last_finished.book.title" class="small-cover" />
            <div>
              <h3>{{ data.last_finished.book.title }}</h3>
              <p class="author">{{ data.last_finished.book.author }}</p>
              <p class="meta" v-if="data.last_finished.book.genre">{{ data.last_finished.book.genre }}</p>
              <p class="meta">{{ formatDate(data.last_finished.start_date) }} → {{ formatDate(data.last_finished.end_date) }}</p>
              <p class="rating-display" v-if="data.last_finished.rating != null">
                {{ formatRating(data.last_finished.rating) }}
              </p>
            </div>
          </div>
        </section>

        <!-- ════════ ONGLET 2 : ANALYSES & STATS ════════ -->

        <!-- ADN de Lecture -->
        <section v-else-if="widget.id === 'reading_dna' && data.reading_dna && data.total_finished > 0" class="dna-section">
          <div class="dna-card">
            <div class="dna-header">
              <h2><Icon name="PhSparkle" weight="duotone" /> Mon ADN de Lecture {{ data.current_year }}</h2>
              <span class="dna-tag">{{ data.total_finished }} livres analysés</span>
            </div>
            <div class="dna-grid">
              <div class="dna-pill" v-if="data.reading_dna.top_genre">
                <span>Genre #1</span>
                <strong>{{ data.reading_dna.top_genre }} <em class="dna-pct">({{ data.reading_dna.top_genre_pct }}%)</em></strong>
              </div>
              <div class="dna-pill" v-if="data.reading_dna.top_sub_genre">
                <span>Sous-genre favori</span>
                <strong>{{ data.reading_dna.top_sub_genre }} <em class="dna-pct">({{ data.reading_dna.top_sub_genre_pct }}%)</em></strong>
              </div>
              <div class="dna-pill" v-if="data.reading_dna.top_era">
                <span>Époque favorite</span>
                <strong>{{ data.reading_dna.top_era }} <em class="dna-pct">({{ data.reading_dna.top_era_pct }}%)</em></strong>
              </div>
              <div class="dna-pill" v-if="data.reading_dna.top_mood">
                <span>Mood dominant</span>
                <strong>{{ data.reading_dna.top_mood }} <em class="dna-pct">({{ data.reading_dna.top_mood_pct }}%)</em></strong>
              </div>
              <div class="dna-pill" v-if="data.reading_dna.top_story_type">
                <span>Type favori</span>
                <strong>{{ data.reading_dna.top_story_type }} <em class="dna-pct">({{ data.reading_dna.top_story_type_pct }}%)</em></strong>
              </div>
              <div class="dna-pill" v-if="data.reading_dna.main_format">
                <span>Format favori</span>
                <strong>{{ data.reading_dna.main_format }} <em class="dna-pct">({{ data.reading_dna.main_format_pct }}%)</em></strong>
              </div>
            </div>
          </div>
        </section>

        <!-- Genres principaux (Camembert) & Explorateur interactif "Combien de % de... ?" -->
        <section v-else-if="widget.id === 'romance_explorer' && data.total_finished > 0" class="distributions-section">
          <div class="dist-grid">
            <div class="dist-card" v-if="data.genres_distribution && Object.keys(data.genres_distribution).length">
              <h3 class="dist-title"><Icon name="PhChartPieSlice" weight="duotone" /> Répartition des Genres (%)</h3>
              <StatsDoughnutChart
                :distribution="data.genres_distribution"
                :totalBase="data.total_finished"
                paletteVariant="grimoire"
              />
            </div>

            <!-- Explorateur interactif : Combien de % de [Catégorie] ? -->
            <div class="dist-card explorer-card">
              <h3 class="dist-title"><Icon name="PhMagnifyingGlass" weight="duotone" /> Explorateur : « Combien de % de... ? »</h3>
              <div class="explorer-selects">
                <CustomSelect v-model="explorerCategory" :options="explorerCategoryOptions" />
                <CustomSelect v-model="explorerValue" :options="explorerValueOptions" />
              </div>
              <div class="explorer-result" v-if="explorerResult">
                <div class="explorer-pct">{{ explorerResult.pct }}%</div>
                <div class="explorer-desc">
                  <strong>{{ explorerResult.count }} livre{{ explorerResult.count > 1 ? 's' : '' }} sur {{ data.total_finished }}</strong>
                  <span>en {{ data.current_year }} correspondent à « {{ explorerResult.label }} »</span>
                </div>
              </div>
              <div v-else class="explorer-empty">Sélectionnez une catégorie et une étiquette pour calculer son pourcentage exact.</div>
            </div>
          </div>
        </section>

        <!-- Sous-genres & Ambiances (Moods) en graphiques -->
        <section v-else-if="widget.id === 'subgenres_moods' && data.total_finished > 0" class="distributions-section">
          <div class="dist-grid">
            <div class="dist-card" v-if="data.sub_genres_distribution && Object.keys(data.sub_genres_distribution).length">
              <h3 class="dist-title"><Icon name="PhTag" weight="duotone" /> Sous-genres & Sous-types (%)</h3>
              <StatsDoughnutChart
                :distribution="data.sub_genres_distribution"
                :totalBase="data.total_finished"
                paletteVariant="grimoire"
              />
            </div>

            <div class="dist-card" v-if="data.moods_distribution && Object.keys(data.moods_distribution).length">
              <h3 class="dist-title"><Icon name="PhSmiley" weight="duotone" /> Ambiances / Moods (%)</h3>
              <StatsDoughnutChart
                :distribution="data.moods_distribution"
                :totalBase="data.total_finished"
                paletteVariant="moods"
              />
            </div>
          </div>
        </section>

        <!-- Époques & Types d'ouvrage en graphiques -->
        <section v-else-if="widget.id === 'eras_types' && data.total_finished > 0" class="distributions-section">
          <div class="dist-grid">
            <div class="dist-card" v-if="data.eras_distribution && Object.keys(data.eras_distribution).length">
              <h3 class="dist-title"><Icon name="PhClockCounterClockwise" weight="duotone" /> Époques & Univers (%)</h3>
              <StatsDoughnutChart
                :distribution="data.eras_distribution"
                :totalBase="data.total_finished"
                paletteVariant="eras"
              />
            </div>

            <div class="dist-card" v-if="data.story_types_distribution && Object.keys(data.story_types_distribution).length">
              <h3 class="dist-title"><Icon name="PhBookOpenText" weight="duotone" /> Types d'ouvrage (%)</h3>
              <StatsDoughnutChart
                :distribution="data.story_types_distribution"
                :totalBase="data.total_finished"
                paletteVariant="formats"
              />
            </div>
          </div>
        </section>

        <!-- Records & Temps forts -->
        <section v-else-if="widget.id === 'highlights' && data.total_finished > 0" class="highlights-section">
          <h2 class="section-title"><Icon name="PhSparkle" weight="duotone" /> Records & Temps forts ({{ data.current_year }})</h2>
          <div class="highlights-grid">
            <div class="highlight-card" v-if="data.longest_book">
              <span class="hl-label"><Icon name="PhArrowsOutLineVertical" weight="duotone" /> Plus gros pavé</span>
              <strong class="hl-value">{{ data.longest_book.title }}</strong>
              <span class="hl-meta">{{ data.longest_book.pages_count.toLocaleString('fr-FR') }} pages</span>
            </div>
            <div class="highlight-card" v-if="data.shortest_book">
              <span class="hl-label"><Icon name="PhFeather" weight="duotone" /> Lecture la plus courte</span>
              <strong class="hl-value">{{ data.shortest_book.title }}</strong>
              <span class="hl-meta">{{ data.shortest_book.pages_count }} pages</span>
            </div>
            <div class="highlight-card" v-if="data.best_month">
              <span class="hl-label"><Icon name="PhFire" weight="duotone" /> Meilleur mois</span>
              <strong class="hl-value capitalize">{{ data.best_month }}</strong>
              <span class="hl-meta">{{ data.best_month_count }} livre(s) terminé(s)</span>
            </div>
            <div class="highlight-card">
              <span class="hl-label"><Icon name="PhHeart" weight="duotone" /> Coups de cœur</span>
              <strong class="hl-value">{{ data.favorites_count }} livre(s)</strong>
              <span class="hl-meta">{{ data.favorites_rate }}% de vos lectures</span>
            </div>
            <div class="highlight-card">
              <span class="hl-label"><Icon name="PhBooks" weight="duotone" /> Sagas & Relectures</span>
              <strong class="hl-value">{{ data.series_count }} tome(s) de saga</strong>
              <span class="hl-meta">{{ data.rereads_count }} relecture(s)</span>
            </div>
            <div class="highlight-card" v-if="data.audio_vs_print">
              <span class="hl-label"><Icon name="PhHeadphones" weight="duotone" /> Papier · Numérique · Audio</span>
              <div class="media-split-bar">
                <div class="split-print" :style="{ width: mediaPct('print') + '%' }"></div>
                <div class="split-digital" :style="{ width: mediaPct('digital') + '%' }"></div>
                <div class="split-audio" :style="{ width: mediaPct('audio') + '%' }"></div>
              </div>
              <span class="hl-meta">
                {{ data.audio_vs_print.print }} papier · {{ data.audio_vs_print.digital }} num. · {{ data.audio_vs_print.audio }} audio
              </span>
            </div>
          </div>
        </section>

        <!-- Formats & Statuts en graphiques -->
        <section v-else-if="widget.id === 'distributions' && hasDistributions" class="distributions-section">
          <div class="dist-grid">
            <div class="dist-card" v-if="data.formats_distribution && Object.keys(data.formats_distribution).length > 0">
              <h3 class="dist-title"><Icon name="PhBookBookmark" weight="duotone" /> Formats favoris (%)</h3>
              <StatsDoughnutChart
                :distribution="data.formats_distribution"
                :totalBase="data.total_finished"
                paletteVariant="formats"
              />
            </div>

            <div class="dist-card" v-if="data.status_distribution">
              <h3 class="dist-title"><Icon name="PhBooks" weight="duotone" /> Statuts de ma bibliothèque (%)</h3>
              <StatsDoughnutChart
                :distribution="data.status_distribution"
                :totalBase="0"
                paletteVariant="status"
              />
            </div>
          </div>
        </section>

        <!-- Notes & Top Auteurs -->
        <section v-else-if="widget.id === 'ratings_authors' && data.total_finished > 0" class="distributions-section">
          <div class="dist-grid">
            <div class="dist-card" v-if="data.ratings_distribution">
              <h3 class="dist-title"><Icon name="PhStar" weight="duotone" /> Distribution des notes</h3>
              <div class="dist-bars">
                <div v-for="(count, bucket) in data.ratings_distribution" :key="bucket" class="dist-bar-item">
                  <div class="dist-bar-header">
                    <span class="dist-item-label">{{ bucket }}</span>
                    <span class="dist-item-count">{{ count }} livre(s)</span>
                  </div>
                  <div class="dist-bar-track">
                    <div class="dist-bar-thumb rating-thumb" :style="{ width: pctOfFinished(count) + '%' }"></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="dist-card" v-if="data.top_authors && Object.keys(data.top_authors).length > 0">
              <h3 class="dist-title"><Icon name="PhPenNib" weight="duotone" /> Auteurs les plus lus</h3>
              <div class="authors-leaderboard">
                <div v-for="([author, count], idx) in Object.entries(data.top_authors)" :key="author" class="author-rank-row">
                  <span class="rank-medal" :class="'rank-' + (idx + 1)">{{ idx + 1 }}</span>
                  <span class="rank-name">{{ author }}</span>
                  <span class="rank-count">{{ count }} livre{{ count > 1 ? 's' : '' }}</span>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Tropes, Budget & Spicy -->
        <section v-else-if="widget.id === 'tropes_budget' && data.total_finished > 0" class="distributions-section">
          <div class="dist-grid">
            <div class="dist-card">
              <h3 class="dist-title"><Icon name="PhSparkle" weight="duotone" /> Tropes favoris & Spicy</h3>
              <div class="tropes-cloud" v-if="data.top_tropes && Object.keys(data.top_tropes).length">
                <span v-for="(count, trope) in data.top_tropes" :key="trope" class="trope-chip">
                  #{{ trope }} <strong>{{ count }}</strong>
                </span>
              </div>
              <div class="spicy-summary" v-if="data.spicy_average != null">
                <Icon name="PhFlame" weight="fill" size="18" style="color: #dc2626" />
                <span>Moyenne Spicy : <strong>{{ data.spicy_average }} / 5</strong></span>
              </div>
            </div>

            <div class="dist-card">
              <h3 class="dist-title"><Icon name="PhCoins" weight="duotone" /> Repères & Budget</h3>
              <div class="mini-metrics-grid">
                <div class="mini-metric">
                  <strong>{{ data.unique_authors_count || 0 }}</strong>
                  <span>Auteurs différents</span>
                </div>
                <div class="mini-metric">
                  <strong>{{ data.books_per_month_avg || 0 }}</strong>
                  <span>Livres / mois</span>
                </div>
                <div class="mini-metric" v-if="data.budget_spent > 0">
                  <strong>{{ data.budget_spent.toLocaleString('fr-FR') }} €</strong>
                  <span>Bibliothèque</span>
                </div>
                <div class="mini-metric" v-if="data.wishlist_budget > 0">
                  <strong>{{ data.wishlist_budget.toLocaleString('fr-FR') }} €</strong>
                  <span>Wishlist</span>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Audience & Complétion -->
        <section v-else-if="widget.id === 'status_audience' && data.total_finished > 0" class="distributions-section">
          <div class="dist-grid">
            <div class="dist-card" v-if="data.audience_distribution && Object.keys(data.audience_distribution).length">
              <h3 class="dist-title"><Icon name="PhUsersThree" weight="duotone" /> Public & Audience (%)</h3>
              <StatsDoughnutChart
                :distribution="data.audience_distribution"
                :totalBase="data.total_finished"
                paletteVariant="eras"
              />
            </div>

            <div class="dist-card">
              <h3 class="dist-title"><Icon name="PhCheckCircle" weight="duotone" /> Complétion & Abandons</h3>
              <div class="mini-metrics-grid">
                <div class="mini-metric">
                  <strong>{{ data.completion_rate ?? 100 }}%</strong>
                  <span>Taux de complétion</span>
                </div>
                <div class="mini-metric">
                  <strong>{{ data.dnf_count ?? 0 }}</strong>
                  <span>DNF en {{ data.current_year }}</span>
                </div>
                <div class="mini-metric">
                  <strong>{{ data.favorites_rate ?? 0 }}%</strong>
                  <span>Taux de coups de cœur</span>
                </div>
                <div class="mini-metric">
                  <strong>{{ data.rereads_count ?? 0 }}</strong>
                  <span>Relecture(s)</span>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- ════════ ONGLET 3 : PLANIFICATION & MOIS ════════ -->

        <!-- Aperçus Pile à lire & Wishlist -->
        <section
          v-else-if="widget.id === 'wishlist_tbr' && ((data.wishlist_preview && data.wishlist_preview.length) || (data.tbr_preview && data.tbr_preview.length))"
          class="distributions-section"
        >
          <div class="dist-grid">
            <div class="dist-card" v-if="data.tbr_preview && data.tbr_preview.length">
              <div class="card-head-row">
                <h3 class="dist-title"><Icon name="PhBookmarks" weight="duotone" /> Pile à lire (TBR)</h3>
                <router-link to="/tbr" class="link-all">Voir tout →</router-link>
              </div>
              <div class="preview-covers-row">
                <div v-for="item in data.tbr_preview" :key="item.id" class="preview-mini-book" @click="openDetail(item)">
                  <img :src="item.book?.cover_url || placeholder" :alt="item.book?.title" />
                  <span>{{ item.book?.title }}</span>
                </div>
              </div>
            </div>

            <div class="dist-card" v-if="data.wishlist_preview && data.wishlist_preview.length">
              <div class="card-head-row">
                <h3 class="dist-title"><Icon name="PhShoppingCart" weight="duotone" /> À acheter (Wishlist)</h3>
                <router-link to="/wishlist" class="link-all">Voir tout →</router-link>
              </div>
              <div class="preview-covers-row">
                <div v-for="item in data.wishlist_preview" :key="item.id" class="preview-mini-book" @click="openDetail(item)">
                  <img :src="item.book?.cover_url || placeholder" :alt="item.book?.title" />
                  <span>{{ item.book?.title }}</span>
                  <small v-if="item.price">{{ Number(item.price).toFixed(2) }} €</small>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Livres terminés par mois -->
        <section v-else-if="widget.id === 'monthly_reads' && data.monthly_reads" class="monthly-views-section">
          <div class="section-header">
            <h2 class="section-title"><Icon name="PhCalendarDots" weight="duotone" /> Livres terminés par mois</h2>
            <router-link to="/chronicle" class="link-all">Voir la chronique & exports →</router-link>
          </div>
          <div class="months-grid">
            <div v-for="(reads, month) in data.monthly_reads" :key="month" class="month-card" v-show="reads.length > 0">
              <h3>{{ getMonthName(month) }} <span class="month-count">({{ reads.length }})</span></h3>
              <div class="monthly-books">
                <Tooltip v-for="read in reads" :key="read.id" :text="read.book.title">
                  <div class="monthly-book" @click="openDetail(read)">
                    <img :src="read.book.cover_url || placeholder" :alt="read.book.title" />
                    <Icon v-if="read.is_favorite" name="PhHeart" weight="fill" class="fav-badge" />
                    <div class="book-rating-badge" v-if="read.rating != null">{{ formatRating(read.rating) }}</div>
                  </div>
                </Tooltip>
              </div>
            </div>
          </div>
        </section>
      </template>
    </div>

    <BookDetailModal
      :visible="modalOpen"
      :reading="selectedReading"
      :ratingSystem="ratingSystem"
      @close="modalOpen = false"
      @saved="onSaved"
    />
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import AnnualChart from './AnnualChart.vue';
import StatsDoughnutChart from './StatsDoughnutChart.vue';
import BookDetailModal from '../Shared/BookDetailModal.vue';
import Icon from '../Shared/Icon.vue';
import CustomSelect from '../Shared/CustomSelect.vue';
import { toast } from '../../composables/useFeedback';

const router = useRouter();
const placeholder = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='128' height='192' viewBox='0 0 128 192'><rect width='128' height='192' rx='6' fill='%232c1e16'/><rect x='8' y='8' width='112' height='176' rx='4' fill='none' stroke='%23b8860b' stroke-opacity='0.5'/><text x='64' y='100' text-anchor='middle' fill='%23faf6ee' font-family='Georgia,serif' font-size='12'>Couverture</text></svg>";

const dashboardTabs = [
  { id: 'overview', label: "Vue d'ensemble", icon: 'PhHouse' },
  { id: 'analytics', label: 'Analyses & Stats', icon: 'PhChartBar' },
  { id: 'planning', label: 'Planification & Mois', icon: 'PhCalendarDots' },
];

const DEFAULT_WIDGETS = [
  // Onglet 1 : Vue d'ensemble
  { id: 'featured_quote', tab: 'overview', label: 'Citation du Grimoire', icon: 'PhQuotes', visible: true },
  { id: 'current_readings', tab: 'overview', label: 'Lectures en cours', icon: 'PhBookOpen', visible: true },
  { id: 'kpis', tab: 'overview', label: 'Indicateurs clés (KPI)', icon: 'PhGauge', visible: true },
  { id: 'goal', tab: 'overview', label: 'Défi de lecture annuel', icon: 'PhTrophy', visible: true },
  { id: 'chart', tab: 'overview', label: 'Graphique annuel', icon: 'PhTrendUp', visible: true },
  { id: 'last_finished', tab: 'overview', label: 'Dernier livre terminé', icon: 'PhBookBookmark', visible: true },
  // Onglet 2 : Analyses & Stats
  { id: 'reading_dna', tab: 'analytics', label: 'ADN de Lecture (%)', icon: 'PhSparkle', visible: true },
  { id: 'romance_explorer', tab: 'analytics', label: 'Genres & Explorateur %', icon: 'PhChartPieSlice', visible: true },
  { id: 'subgenres_moods', tab: 'analytics', label: 'Sous-genres & Moods (%)', icon: 'PhSmiley', visible: true },
  { id: 'eras_types', tab: 'analytics', label: "Époques & Types d'ouvrage (%)", icon: 'PhClockCounterClockwise', visible: true },
  { id: 'distributions', tab: 'analytics', label: 'Formats & Statuts (%)', icon: 'PhBookBookmark', visible: true },
  { id: 'ratings_authors', tab: 'analytics', label: 'Notes & Top Auteurs', icon: 'PhStar', visible: true },
  { id: 'highlights', tab: 'analytics', label: 'Records & Temps forts', icon: 'PhFire', visible: true },
  { id: 'tropes_budget', tab: 'analytics', label: 'Tropes, Spicy & Budget', icon: 'PhCoins', visible: true },
  { id: 'status_audience', tab: 'analytics', label: 'Audience & Complétion', icon: 'PhUsersThree', visible: true },
  // Onglet 3 : Planification & Mois
  { id: 'wishlist_tbr', tab: 'planning', label: 'Aperçus Pile à lire & Wishlist', icon: 'PhBookmarks', visible: true },
  { id: 'monthly_reads', tab: 'planning', label: 'Livres terminés par mois', icon: 'PhCalendarDots', visible: true },
];

const activeDashTab = ref('overview');
const isLoading = ref(true);
const data = ref(null);
const selectedYear = ref(new Date().getFullYear());
const availableYears = ref([new Date().getFullYear()]);
const modalOpen = ref(false);
const selectedReading = ref(null);
const ratingSystem = ref('20_points');
const showCustomizer = ref(false);
const widgetConfig = ref(DEFAULT_WIDGETS.map((w) => ({ ...w })));

// Explorateur interactif "Combien de % de... ?"
const explorerCategory = ref('genres_distribution');
const explorerValue = ref('');

const explorerCategoryOptions = [
  { value: 'genres_distribution', label: 'Genre principal' },
  { value: 'sub_genres_distribution', label: 'Sous-genre' },
  { value: 'moods_distribution', label: 'Mood / Ambiance' },
  { value: 'eras_distribution', label: 'Époque / Univers' },
  { value: 'story_types_distribution', label: "Type d'ouvrage" },
  { value: 'formats_distribution', label: 'Format' },
  { value: 'top_tropes', label: 'Trope' },
];

const explorerValueOptions = computed(() => {
  const dist = data.value?.[explorerCategory.value] || {};
  return Object.keys(dist).map((k) => ({ value: k, label: k }));
});

watch([explorerCategory, data], () => {
  const opts = explorerValueOptions.value;
  if (opts.length > 0 && !opts.some((o) => o.value === explorerValue.value)) {
    explorerValue.value = opts[0].value;
  } else if (opts.length === 0) {
    explorerValue.value = '';
  }
});

const explorerResult = computed(() => {
  if (!data.value || !explorerValue.value) return null;
  const dist = data.value[explorerCategory.value] || {};
  const count = Number(dist[explorerValue.value] || 0);
  const total = Number(data.value.total_finished || 0);
  const pct = total > 0 ? Math.round((count / total) * 100) : 0;
  return { label: explorerValue.value, count, pct };
});

const visibleWidgetsForTab = computed(() =>
  widgetConfig.value.filter((w) => w.visible && w.tab === activeDashTab.value)
);

const yearOptions = computed(() => availableYears.value.map((y) => ({ value: y, label: y.toString() })));

const hasDistributions = computed(() => {
  if (!data.value) return false;
  const hasGenres = data.value.genres_distribution && Object.keys(data.value.genres_distribution).length > 0;
  const hasFormats = data.value.formats_distribution && Object.keys(data.value.formats_distribution).length > 0;
  return hasGenres || hasFormats;
});

const hydrateWidgets = (saved) => {
  if (!Array.isArray(saved) || saved.length === 0) {
    widgetConfig.value = DEFAULT_WIDGETS.map((w) => ({ ...w }));
    return;
  }
  const byId = new Map(DEFAULT_WIDGETS.map((w) => [w.id, w]));
  const merged = [];
  for (const item of saved) {
    const def = byId.get(item.id);
    if (def) {
      merged.push({ ...def, visible: Boolean(item.visible) });
      byId.delete(item.id);
    }
  }
  for (const remaining of byId.values()) {
    merged.push({ ...remaining });
  }
  widgetConfig.value = merged;
};

const saveWidgetPreferences = async () => {
  const payload = widgetConfig.value.map((w) => ({ id: w.id, visible: w.visible }));
  try {
    await axios.put('/api/user/preferences', { dashboard_widgets: payload });
  } catch (e) {
    console.error('Erreur sauvegarde widgets', e);
    toast.error('Impossible de sauvegarder votre agencement.');
  }
};

const moveWidget = (index, direction) => {
  const target = index + direction;
  if (target < 0 || target >= widgetConfig.value.length) return;
  const arr = [...widgetConfig.value];
  const [item] = arr.splice(index, 1);
  arr.splice(target, 0, item);
  widgetConfig.value = arr;
  saveWidgetPreferences();
};

const resetWidgets = async () => {
  widgetConfig.value = DEFAULT_WIDGETS.map((w) => ({ ...w }));
  await saveWidgetPreferences();
  toast.info('Disposition par défaut restaurée.');
};

const fetchDashboard = async () => {
  isLoading.value = true;
  try {
    const response = await axios.get('/api/dashboard', { params: { year: selectedYear.value } });
    data.value = response.data;
    availableYears.value = response.data.available_years || [new Date().getFullYear()];
    ratingSystem.value = response.data.rating_system || '20_points';
    if (response.data.dashboard_widgets) {
      hydrateWidgets(response.data.dashboard_widgets);
    }
  } catch (error) {
    if (error.response && error.response.status === 401) {
      router.push('/login');
    } else {
      console.error('Erreur dashboard', error);
      toast.error('Erreur lors du chargement du tableau de bord.');
    }
  } finally {
    isLoading.value = false;
  }
};

onMounted(fetchDashboard);

const quickStep = async (reading, delta) => {
  const total = Number(reading.pages_count || reading.book?.pages_count || 0);
  const nextPage = total > 0 ? Math.min(total, Number(reading.current_page || 0) + delta) : Number(reading.current_page || 0) + delta;
  try {
    await axios.put(`/api/readings/${reading.id}`, { current_page: nextPage });
    reading.current_page = nextPage;
    toast.success(`+${delta} pages ajoutées (${nextPage} p.).`);
  } catch {
    toast.error('Impossible de mettre à jour les pages.');
  }
};

const quickFinish = async (reading) => {
  const total = Number(reading.pages_count || reading.book?.pages_count || reading.current_page || 0);
  const today = new Date().toISOString().slice(0, 10);
  try {
    await axios.put(`/api/readings/${reading.id}`, {
      status: 'finished',
      current_page: total,
      end_date: today,
    });
    toast.success(`« ${reading.book.title} » marqué comme terminé !`);
    fetchDashboard();
  } catch {
    toast.error('Impossible de terminer la lecture.');
  }
};

const pctOfFinished = (count) => {
  const total = Number(data.value?.total_finished || 0);
  if (total === 0) return 0;
  return Math.min(100, Math.round((Number(count || 0) / total) * 100));
};

const sliceObj = (obj, max) => {
  if (!obj) return {};
  return Object.fromEntries(Object.entries(obj).slice(0, max));
};

const mediaPct = (key) => {
  const s = data.value?.audio_vs_print;
  if (!s) return 0;
  const total = (s.print || 0) + (s.digital || 0) + (s.audio || 0);
  if (total === 0) return 0;
  return Math.round(((s[key] || 0) / total) * 100);
};

const statusPct = (count) => {
  const dist = data.value?.status_distribution;
  if (!dist) return 0;
  const total = Object.values(dist).reduce((a, b) => a + (Number(b) || 0), 0);
  if (total === 0) return 0;
  return Math.round(((Number(count) || 0) / total) * 100);
};

const getProgressPct = (reading) => {
  const total = reading.pages_count || reading.book?.pages_count || 0;
  if (!total) return 0;
  return Math.min(100, Math.round(((reading.current_page || 0) / total) * 100));
};

const formatRating = (val) => {
  if (val == null) return '';
  if (ratingSystem.value === '5_stars') return `${val}/5`;
  if (ratingSystem.value === '10_points') return `${val}/10`;
  return `${val}/20`;
};

const formatDate = (dateStr) => {
  if (!dateStr) return '—';
  const d = new Date(dateStr);
  return isNaN(d.getTime()) ? dateStr : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
};

const getMonthName = (monthNum) => {
  const d = new Date(2026, Number(monthNum) - 1, 1);
  return d.toLocaleDateString('fr-FR', { month: 'long' });
};

const openDetail = (reading) => {
  selectedReading.value = reading;
  modalOpen.value = true;
};

const onSaved = () => fetchDashboard();
</script>

<style scoped>
.dashboard-container { max-width: 1240px; margin: 0 auto; }

.dashboard-header {
  display: flex; justify-content: space-between; align-items: flex-start;
  gap: 1rem; margin-bottom: 1.25rem; flex-wrap: wrap;
}
.dashboard-header .page-title { margin-bottom: 0.2rem; display: inline-flex; align-items: center; gap: 0.6rem; }
.dashboard-subtitle { margin: 0; color: var(--color-text-muted); display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; }

.yoy-badge {
  display: inline-flex; align-items: center; gap: 0.25rem;
  padding: 0.15rem 0.6rem; border-radius: 9999px; font-size: 0.82rem; font-weight: 700;
}
.yoy-up { background: rgba(22, 163, 74, 0.14); color: #15803d; }
.yoy-down { background: rgba(220, 38, 38, 0.12); color: #b91c1c; }

.header-actions { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.year-selector { min-width: 120px; }

.btn-customize {
  display: inline-flex; align-items: center; gap: 0.5rem;
  padding: 0.55rem 1.05rem; border-radius: 10px;
  border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text);
  font-weight: 600; font-size: 0.95rem; transition: all 0.2s ease;
}
.btn-customize:hover,
.btn-customize.active { border-color: var(--color-primary); color: var(--color-primary); background: var(--color-primary-light); }

/* Onglets Dashboard */
.dash-tabs {
  display: inline-flex; flex-wrap: wrap; gap: 0.4rem;
  padding: 0.42rem; margin-bottom: 1.75rem; border-radius: 14px;
  background: var(--color-surface); border: 1px solid var(--color-border); box-shadow: var(--shadow-card);
}
.dash-tab {
  display: inline-flex; align-items: center; gap: 0.48rem;
  padding: 0.52rem 1.05rem; border-radius: 10px; border: none;
  background: transparent; color: var(--color-text); font-weight: 600; font-size: 0.94rem;
  transition: all 0.18s ease;
}
.dash-tab:hover { background: var(--color-primary-light); color: var(--color-primary); }
.dash-tab.active { background: var(--color-primary); color: #ffffff; }
.dash-tab.active span { color: #ffffff; }

/* Panneau Personnaliser */
.customizer-panel {
  margin-bottom: 1.75rem; padding: 1.35rem 1.5rem; border-radius: 14px;
  border: 1px solid var(--color-border); background: var(--color-surface); box-shadow: var(--shadow-card);
}
.customizer-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; margin-bottom: 1.15rem; flex-wrap: wrap; }
.customizer-header h2 { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 1.25rem; margin: 0 0 0.2rem 0; }
.customizer-header p { margin: 0; font-size: 0.92rem; color: var(--color-text-muted); }
.customizer-header-actions { display: flex; align-items: center; gap: 0.5rem; }
.btn-reset-layout { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.4rem 0.8rem; border-radius: 8px; border: 1px solid var(--color-border); background: transparent; color: var(--color-text-muted); font-size: 0.85rem; font-weight: 600; }
.btn-reset-layout:hover { color: var(--color-primary); border-color: var(--color-primary); }
.btn-close-panel { padding: 0.4rem; border-radius: 8px; border: 1px solid var(--color-border); background: transparent; color: var(--color-text-muted); display: inline-flex; align-items: center; }
.widgets-config-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(265px, 1fr)); gap: 0.65rem; }
.widget-config-row { display: flex; justify-content: space-between; align-items: center; padding: 0.55rem 0.8rem; border-radius: 10px; border: 1px solid var(--color-border); background: var(--color-bg); }
.widget-config-row.disabled { opacity: 0.55; }
.switch-label { display: inline-flex; align-items: center; gap: 0.6rem; cursor: pointer; flex: 1; }
.custom-switch { width: 38px; height: 22px; border-radius: 9999px; background: var(--color-border); position: relative; transition: background-color 0.2s ease; flex-shrink: 0; }
.custom-switch.checked { background: var(--color-primary); }
.switch-thumb { position: absolute; top: 2px; left: 2px; width: 18px; height: 18px; border-radius: 50%; background: #ffffff; transition: transform 0.2s ease; }
.custom-switch.checked .switch-thumb { transform: translateX(16px); }
.widget-name { display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.9rem; font-weight: 600; color: var(--color-text); }
.order-controls { display: inline-flex; gap: 0.25rem; }
.order-btn { width: 26px; height: 26px; border-radius: 6px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); display: inline-flex; align-items: center; justify-content: center; }
.order-btn:disabled { opacity: 0.35; cursor: not-allowed; }

/* Citation */
.featured-quote-section { margin-bottom: 1.75rem; }
.featured-quote-card {
  margin: 0; padding: 1.25rem 1.75rem; border-radius: 16px;
  border: 1px solid var(--color-border); border-left: 4px solid var(--color-primary);
  background: var(--color-surface); box-shadow: var(--shadow-card); text-align: center;
}
.quote-ornament { color: var(--color-primary); opacity: 0.7; margin-bottom: 0.25rem; }
.fq-text { margin: 0 0 0.45rem; font-size: 1.16rem; font-style: italic; color: var(--color-text); line-height: 1.5; }
.fq-source { font-size: 0.88rem; color: var(--color-text-muted); }

/* Sections & Lectures en cours */
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; gap: 0.75rem; flex-wrap: wrap; }
.section-title { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 1.32rem; margin: 0; }
.link-all { font-size: 0.92rem; font-weight: 600; color: var(--color-primary); }
.link-all:hover { text-decoration: underline; }

.current-reading-section { margin-bottom: 2rem; }
.current-books-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1rem; }
.current-book-card {
  display: flex; align-items: center; gap: 1rem; padding: 1rem;
  border: 1px solid var(--color-border); border-radius: 14px;
  background: var(--color-surface); box-shadow: var(--shadow-card);
}
.book-cover { width: 68px; height: 102px; object-fit: cover; border-radius: 6px; flex-shrink: 0; cursor: pointer; }
.book-details { flex: 1; min-width: 0; }
.clickable-title { margin: 0 0 0.15rem; font-size: 1.06rem; color: var(--color-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; cursor: pointer; }
.clickable-title:hover { color: var(--color-primary); }
.author { margin: 0 0 0.55rem; font-size: 0.88rem; color: var(--color-text-muted); }
.progress-bar-bg { width: 100%; height: 7px; background: var(--color-border); border-radius: 9999px; overflow: hidden; }
.progress-bar-fill { height: 100%; background: var(--color-primary); border-radius: 9999px; transition: width 0.35s ease; }
.progress-text { display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--color-text-muted); margin-top: 0.3rem; }
.progress-pct { font-weight: 700; color: var(--color-primary); }

.dash-quick-actions { display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.65rem; }
.quick-btn {
  display: inline-flex; align-items: center; gap: 0.25rem;
  padding: 0.24rem 0.6rem; border-radius: 7px;
  border: 1px solid var(--color-border); background: var(--color-bg); color: var(--color-text);
  font-size: 0.78rem; font-weight: 700; transition: all 0.15s ease;
}
.quick-btn:hover { border-color: var(--color-primary); color: var(--color-primary); }
.quick-btn.finish { border-color: rgba(22, 163, 74, 0.4); color: #15803d; }
.quick-btn.finish:hover { background: #16a34a; color: #ffffff; border-color: #16a34a; }
.quick-btn.subtle { margin-left: auto; color: var(--color-text-muted); }

/* KPIs */
.stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 2rem; }
.stat-card { text-align: center; padding: 1.3rem 1rem; border: 1px solid var(--color-border); border-radius: 14px; background: var(--color-surface); box-shadow: var(--shadow-card); }
.stat-icon { font-size: 1.85rem; margin-bottom: 0.4rem; color: var(--color-primary); }
.stat-value { font-size: 1.7rem; font-weight: 700; color: var(--color-text); }
.stat-value small { font-size: 0.9rem; color: var(--color-text-muted); }
.stat-label { font-size: 0.86rem; color: var(--color-text-muted); margin-top: 0.2rem; }

/* Défi annuel */
.goal-challenge-section { margin-bottom: 2rem; }
.goal-card { padding: 1.25rem 1.5rem; border: 1px solid var(--color-border); border-radius: 14px; background: var(--color-surface); box-shadow: var(--shadow-card); }
.goal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; gap: 1rem; flex-wrap: wrap; }
.goal-title-wrap { display: flex; align-items: center; gap: 0.85rem; }
.goal-icon { font-size: 2rem; color: #d97706; }
.goal-title { margin: 0 0 0.2rem; font-size: 1.15rem; font-weight: 700; color: var(--color-text); }
.goal-subtitle { margin: 0; font-size: 0.9rem; color: var(--color-text-muted); }
.goal-achieved { color: #15803d; font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem; }
.goal-pct { font-size: 1.5rem; font-weight: 800; color: var(--color-primary); }
.goal-bar-bg { width: 100%; height: 10px; background: var(--color-border); border-radius: 9999px; overflow: hidden; }
.goal-bar-fill { height: 100%; background: linear-gradient(90deg, #d97706, var(--color-primary)); border-radius: 9999px; transition: width 0.5s ease; }

/* ADN de Lecture */
.dna-section { margin-bottom: 1.75rem; }
.dna-card {
  padding: 1.4rem 1.6rem; border-radius: 16px;
  border: 1px solid var(--color-border); border-top: 4px solid var(--color-primary);
  background: var(--color-surface); box-shadow: var(--shadow-card);
}
.dna-header { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1.1rem; }
.dna-header h2 { margin: 0; font-size: 1.35rem; display: inline-flex; align-items: center; gap: 0.5rem; }
.dna-tag { font-size: 0.8rem; font-weight: 700; padding: 0.2rem 0.7rem; border-radius: 9999px; background: var(--color-primary-light); color: var(--color-primary); }
.dna-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem; }
.dna-pill {
  padding: 0.8rem 1rem; border-radius: 12px;
  background: var(--color-bg); border: 1px solid var(--color-border);
  display: flex; flex-direction: column; gap: 0.2rem;
}
.dna-pill span { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.4px; color: var(--color-text-muted); font-weight: 600; }
.dna-pill strong { font-size: 1.05rem; color: var(--color-text); }
.dna-pct { font-style: normal; font-size: 0.9rem; font-weight: 700; color: var(--color-primary); margin-left: 0.15rem; }

/* Focus Romance & Explorateur % */
.romance-hero { display: flex; align-items: center; gap: 1rem; margin-bottom: 0.85rem; }
.romance-big-pct { font-size: 2.5rem; font-weight: 800; color: #e11d48; line-height: 1; }
.romance-big-meta { display: flex; flex-direction: column; gap: 0.1rem; }
.romance-big-meta strong { font-size: 1rem; color: var(--color-text); }
.romance-big-meta span { font-size: 0.84rem; color: var(--color-text-muted); }
.romance-thumb { background: linear-gradient(90deg, #e11d48, #f43f5e); }

.explorer-selects { display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem; margin-bottom: 1.1rem; }
.explorer-result {
  display: flex; align-items: center; gap: 1.1rem; padding: 1rem 1.15rem;
  border-radius: 12px; background: var(--color-bg); border: 1px solid var(--color-border);
}
.explorer-pct { font-size: 2.3rem; font-weight: 800; color: var(--color-primary); line-height: 1; }
.explorer-desc { display: flex; flex-direction: column; gap: 0.15rem; }
.explorer-desc strong { font-size: 1rem; color: var(--color-text); }
.explorer-desc span { font-size: 0.86rem; color: var(--color-text-muted); }
.explorer-empty { font-size: 0.9rem; color: var(--color-text-muted); font-style: italic; }

/* Distributions & Barres */
.distributions-section { margin-bottom: 1.75rem; }
.dist-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap: 1.25rem; }
.dist-card { padding: 1.25rem 1.5rem; border: 1px solid var(--color-border); border-radius: 14px; background: var(--color-surface); box-shadow: var(--shadow-card); }
.dist-title { display: flex; align-items: center; gap: 0.5rem; font-size: 1.1rem; margin: 0 0 1.05rem; color: var(--color-primary); }
.dist-bars { display: flex; flex-direction: column; gap: 0.78rem; }
.dist-bar-item { display: flex; flex-direction: column; gap: 0.28rem; }
.dist-bar-header { display: flex; justify-content: space-between; font-size: 0.88rem; }
.dist-item-label { font-weight: 600; color: var(--color-text); }
.dist-item-count { color: var(--color-text-muted); }
.dist-bar-track { width: 100%; height: 8px; background: var(--color-border); border-radius: 9999px; overflow: hidden; }
.dist-bar-thumb { height: 100%; border-radius: 9999px; transition: width 0.5s ease; }
.genre-thumb { background: var(--color-primary); }
.format-thumb { background: #2b5876; }
.rating-thumb { background: #b8860b; }
.mood-thumb { background: #7c3aed; }
.era-thumb { background: #0f766e; }

/* Highlights / Records */
.highlights-section { margin-bottom: 1.75rem; }
.highlights-section .section-title { margin-bottom: 1rem; }
.highlights-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
.highlight-card { display: flex; flex-direction: column; gap: 0.3rem; padding: 1.1rem 1.2rem; border: 1px solid var(--color-border); border-radius: 14px; background: var(--color-surface); box-shadow: var(--shadow-card); }
.hl-label { display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.4px; color: var(--color-text-muted); font-weight: 600; }
.hl-value { font-size: 1.12rem; color: var(--color-text); }
.hl-meta { font-size: 0.86rem; color: var(--color-text-muted); }
.capitalize { text-transform: capitalize; }

.media-split-bar { display: flex; height: 10px; border-radius: 9999px; overflow: hidden; background: var(--color-border); margin: 0.3rem 0; }
.split-print { background: var(--color-primary); }
.split-digital { background: #2563eb; }
.split-audio { background: #d97706; }

/* Auteurs, Tropes, Mini-metrics */
.authors-leaderboard { display: flex; flex-direction: column; gap: 0.6rem; }
.author-rank-row { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0.75rem; border-radius: 10px; background: var(--color-bg); border: 1px solid var(--color-border); }
.rank-medal { width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.82rem; font-weight: 800; color: #ffffff; background: var(--color-text-muted); }
.rank-1 { background: #d97706; }
.rank-2 { background: #64748b; }
.rank-3 { background: #b45309; }
.rank-name { flex: 1; font-weight: 600; color: var(--color-text); }
.rank-count { font-size: 0.86rem; color: var(--color-primary); font-weight: 700; }

.tropes-cloud { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.85rem; }
.trope-chip { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.32rem 0.7rem; border-radius: 9999px; background: var(--color-primary-light); color: var(--color-primary); font-size: 0.86rem; font-weight: 600; }
.trope-chip strong { background: var(--color-primary); color: #ffffff; font-size: 0.74rem; padding: 0.05rem 0.4rem; border-radius: 9999px; }
.spicy-summary { display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.92rem; color: var(--color-text); padding: 0.45rem 0.8rem; border-radius: 10px; background: var(--color-bg); border: 1px solid var(--color-border); }

.mini-metrics-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.75rem; }
.mini-metric { padding: 0.85rem; border-radius: 10px; background: var(--color-bg); border: 1px solid var(--color-border); display: flex; flex-direction: column; align-items: center; text-align: center; }
.mini-metric strong { font-size: 1.28rem; color: var(--color-primary); }
.mini-metric span { font-size: 0.82rem; color: var(--color-text-muted); }

/* Chart, Dernier livre, Aperçus & Mois */
.chart-section { margin-bottom: 2rem; }
.chart-section .section-title { margin-bottom: 1rem; }

.last-finished-section { margin-bottom: 2rem; }
.last-finished-section .section-title { margin-bottom: 1rem; }
.last-finished-card { display: flex; gap: 1.5rem; padding: 1.2rem; cursor: pointer; border: 1px solid var(--color-border); border-radius: 14px; background: var(--color-surface); transition: box-shadow 0.2s ease, transform 0.15s ease; }
.last-finished-card:hover { box-shadow: var(--shadow-card); transform: translateY(-2px); }
.small-cover { width: 80px; height: 120px; object-fit: cover; border-radius: 6px; }
.last-finished-card h3 { margin: 0 0 0.2rem; font-size: 1.2rem; color: var(--color-text); }
.meta { color: var(--color-text-muted); font-size: 0.9rem; margin: 0.2rem 0; }
.rating-display { font-weight: 700; font-size: 1.1rem; margin-top: 0.3rem; color: var(--color-primary); }

.card-head-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
.card-head-row .dist-title { margin: 0; }
.preview-covers-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.75rem; }
.preview-mini-book { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 0.35rem; cursor: pointer; transition: transform 0.16s ease; }
.preview-mini-book:hover { transform: translateY(-3px); }
.preview-mini-book img { width: 100%; aspect-ratio: 2/3; object-fit: cover; border-radius: 6px; border: 1px solid var(--color-border); }
.preview-mini-book span { font-size: 0.76rem; font-weight: 600; color: var(--color-text); line-height: 1.2; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.preview-mini-book small { font-size: 0.72rem; color: var(--color-primary); font-weight: 700; }

.monthly-views-section { margin-top: 1.5rem; }
.months-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.25rem; }
.month-card { border: 1px solid var(--color-border); border-radius: 12px; padding: 1rem; background: var(--color-surface); }
.month-card h3 { text-transform: capitalize; margin: 0 0 0.75rem; font-size: 1.1rem; color: var(--color-primary); }
.month-count { font-weight: 400; color: var(--color-text-muted); }
.monthly-books { display: flex; flex-wrap: wrap; gap: 0.55rem; }
.monthly-book { position: relative; width: 56px; height: 84px; cursor: pointer; transition: transform 0.15s; }
.monthly-book:hover { transform: translateY(-4px); }
.monthly-book img { width: 100%; height: 100%; object-fit: cover; border-radius: 4px; border: 1px solid var(--color-border); }
.fav-badge { position: absolute; top: -5px; right: -5px; font-size: 1.15rem; color: #e11d48; filter: drop-shadow(0 2px 2px rgba(0,0,0,0.25)); }
.book-rating-badge { position: absolute; bottom: -4px; left: 50%; transform: translateX(-50%); background: rgba(0,0,0,0.75); color: #ffffff; font-size: 0.68rem; padding: 1px 5px; border-radius: 8px; font-weight: 600; white-space: nowrap; }

.loading-state { text-align: center; padding: 4rem; color: var(--color-text-muted); }
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
.panel-fade-enter-active, .panel-fade-leave-active { transition: opacity 0.2s ease, transform 0.2s ease; }
.panel-fade-enter-from, .panel-fade-leave-to { opacity: 0; transform: translateY(-6px); }

@media (max-width: 900px) {
  .stats-grid, .highlights-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
  .current-books-grid { grid-template-columns: 1fr; }
  .explorer-selects { grid-template-columns: 1fr; }
  .preview-covers-row { grid-template-columns: repeat(2, 1fr); }
  .highlights-grid { grid-template-columns: 1fr; }
  .last-finished-card { flex-direction: column; align-items: center; text-align: center; }
}
</style>
