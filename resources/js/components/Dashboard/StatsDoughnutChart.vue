<template>
  <div class="doughnut-layout" v-if="entries.length > 0">
    <div class="doughnut-canvas-wrap">
      <Doughnut :data="chartData" :options="chartOptions" />
      <div class="doughnut-center" v-if="topEntry">
        <strong class="center-pct">{{ topEntry.pct }}%</strong>
        <span class="center-label">{{ topEntry.label }}</span>
      </div>
    </div>

    <ul class="doughnut-legend">
      <li v-for="(item, idx) in entries" :key="item.label" class="legend-row">
        <span class="legend-swatch" :style="{ backgroundColor: palette[idx % palette.length] }"></span>
        <span class="legend-label">{{ item.label }}</span>
        <span class="legend-value">
          <strong>{{ item.pct }}%</strong>
          <small>({{ item.count }})</small>
        </span>
      </li>
    </ul>
  </div>
  <p v-else class="doughnut-empty">Aucune donnée disponible pour cette année.</p>
</template>

<script setup>
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { Chart as ChartJS, ArcElement, Tooltip as ChartTooltip, Legend } from 'chart.js';

ChartJS.register(ArcElement, ChartTooltip, Legend);

const props = defineProps({
  distribution: {
    type: Object,
    default: () => ({}),
  },
  /**
   * Optional base total for percentage calculation (e.g. total_finished).
   * If null/0, falls back to the sum of distribution counts.
   */
  totalBase: {
    type: Number,
    default: 0,
  },
  maxItems: {
    type: Number,
    default: 7,
  },
  unitLabel: {
    type: String,
    default: 'livre(s)',
  },
  paletteVariant: {
    type: String,
    default: 'grimoire',
  },
});

const PALETTES = {
  grimoire: ['#721c24', '#b8860b', '#2b5876', '#15803d', '#6d28d9', '#c2410c', '#0f766e', '#be185d'],
  moods: ['#6d28d9', '#be185d', '#0f766e', '#d97706', '#2563eb', '#721c24', '#15803d', '#475569'],
  eras: ['#0f766e', '#b8860b', '#721c24', '#3b82f6', '#7c3aed', '#b45309', '#15803d', '#64748b'],
  formats: ['#2b5876', '#d97706', '#721c24', '#15803d', '#6d28d9', '#0f766e', '#be185d', '#475569'],
  status: ['#15803d', '#2563eb', '#b8860b', '#7c3aed', '#dc2626', '#64748b'],
};

const palette = computed(() => PALETTES[props.paletteVariant] || PALETTES.grimoire);

const entries = computed(() => {
  const raw = Object.entries(props.distribution || {})
    .map(([label, count]) => ({ label, count: Number(count || 0) }))
    .filter((item) => item.count > 0);

  if (raw.length === 0) return [];

  const sum = raw.reduce((acc, item) => acc + item.count, 0);
  const base = props.totalBase > 0 ? props.totalBase : sum;

  let items = raw;
  if (raw.length > props.maxItems) {
    const head = raw.slice(0, props.maxItems - 1);
    const othersCount = raw.slice(props.maxItems - 1).reduce((acc, i) => acc + i.count, 0);
    items = [...head, { label: 'Autres', count: othersCount }];
  }

  return items.map((item) => ({
    ...item,
    pct: base > 0 ? Math.min(100, Math.round((item.count / base) * 100)) : 0,
  }));
});

const topEntry = computed(() => entries.value[0] || null);

const chartData = computed(() => ({
  labels: entries.value.map((e) => e.label),
  datasets: [
    {
      data: entries.value.map((e) => e.count),
      backgroundColor: entries.value.map((_, i) => palette.value[i % palette.value.length]),
      borderColor: 'rgba(255, 255, 255, 0.7)',
      borderWidth: 2,
      hoverOffset: 6,
    },
  ],
}));

const chartOptions = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  cutout: '64%',
  plugins: {
    legend: { display: false },
    tooltip: {
      backgroundColor: 'rgba(26, 18, 14, 0.94)',
      titleColor: '#e0c9a6',
      bodyColor: '#ffffff',
      borderColor: 'rgba(218, 165, 32, 0.45)',
      borderWidth: 1,
      padding: 10,
      callbacks: {
        label: (ctx) => {
          const item = entries.value[ctx.dataIndex];
          if (!item) return '';
          return ` ${item.label} : ${item.count} ${props.unitLabel} (${item.pct}%)`;
        },
      },
    },
  },
}));
</script>

<style scoped>
.doughnut-layout {
  display: grid;
  grid-template-columns: 168px 1fr;
  gap: 1.15rem;
  align-items: center;
}

.doughnut-canvas-wrap {
  position: relative;
  width: 168px;
  height: 168px;
  margin: 0 auto;
}

.doughnut-center {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  pointer-events: none;
  text-align: center;
  padding: 0 18px;
}

.center-pct {
  font-size: 1.35rem;
  font-weight: 800;
  color: var(--color-primary);
  line-height: 1.05;
}

.center-label {
  font-size: 0.7rem;
  font-weight: 600;
  color: var(--color-text-muted);
  max-width: 92px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-top: 0.12rem;
}

.doughnut-legend {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.48rem;
}

.legend-row {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  font-size: 0.86rem;
}

.legend-swatch {
  width: 11px;
  height: 11px;
  border-radius: 3px;
  flex-shrink: 0;
}

.legend-label {
  flex: 1;
  color: var(--color-text);
  font-weight: 600;
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.legend-value {
  display: inline-flex;
  align-items: baseline;
  gap: 0.25rem;
  color: var(--color-text);
  white-space: nowrap;
}

.legend-value strong {
  color: var(--color-primary);
  font-weight: 700;
}

.legend-value small {
  color: var(--color-text-muted);
  font-size: 0.78rem;
}

.doughnut-empty {
  margin: 0.5rem 0;
  font-size: 0.88rem;
  color: var(--color-text-muted);
  font-style: italic;
}

@media (max-width: 520px) {
  .doughnut-layout {
    grid-template-columns: 1fr;
    gap: 1rem;
  }
}
</style>
