<template>
  <div class="annual-chart-wrapper">
    <div class="chart-controls">
      <div class="chart-toggle-group">
        <button
          type="button"
          class="btn-chart-mode"
          :class="{ active: mode === 'books' }"
          @click="mode = 'books'"
        >
          <Icon name="PhBookOpen" weight="bold" /> Livres terminés
        </button>
        <button
          type="button"
          class="btn-chart-mode"
          :class="{ active: mode === 'pages' }"
          @click="mode = 'pages'"
        >
          <Icon name="PhFiles" weight="bold" /> Pages lues
        </button>
      </div>
      <div class="total-badge">
        <span class="total-label">{{ mode === 'books' ? 'Total annuel :' : 'Volume total :' }}</span>
        <strong class="total-val">{{ currentTotal.toLocaleString() }} {{ mode === 'books' ? 'livres' : 'pages' }}</strong>
      </div>
    </div>

    <div class="chart-container">
      <Bar v-if="chartData" :data="chartData" :options="chartOptions" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Bar } from 'vue-chartjs'
import { Chart as ChartJS, Title, Tooltip as ChartTooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js'
import Icon from '../Shared/Icon.vue'

ChartJS.register(Title, ChartTooltip, Legend, BarElement, CategoryScale, LinearScale)

const props = defineProps({
  monthlyStats: {
    type: Array,
    required: true
  },
  monthlyStarted: {
    type: Array,
    default: () => [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  },
  monthlyPages: {
    type: Array,
    default: () => [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  },
  year: {
    type: [Number, String],
    required: true
  }
})

const mode = ref('books')

const currentTotal = computed(() => {
  const arr = mode.value === 'books' ? props.monthlyStats : (props.monthlyPages || [])
  return arr.reduce((acc, val) => acc + (Number(val) || 0), 0)
})

const chartData = computed(() => {
  const isBooks = mode.value === 'books'
  if (isBooks) {
    return {
      labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'],
      datasets: [
        {
          label: 'Commencés',
          backgroundColor: 'rgba(184, 134, 11, 0.55)',
          hoverBackgroundColor: '#b8860b',
          borderRadius: 6,
          data: props.monthlyStarted || []
        },
        {
          label: 'Terminés',
          backgroundColor: '#721c24',
          hoverBackgroundColor: '#922b37',
          borderRadius: 6,
          data: props.monthlyStats
        }
      ]
    }
  }
  return {
    labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'],
    datasets: [
      {
        label: 'Pages lues',
        backgroundColor: '#2b5876',
        hoverBackgroundColor: '#4e4376',
        borderRadius: 6,
        data: props.monthlyPages || []
      }
    ]
  }
})

const chartOptions = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  backgroundColor: 'transparent',
  plugins: {
    legend: {
      display: mode.value === 'books',
      position: 'top',
      labels: {
        usePointStyle: true,
        boxWidth: 10
      }
    },
    tooltip: {
      backgroundColor: 'rgba(26, 18, 14, 0.95)',
      titleColor: '#e0c9a6',
      bodyColor: '#fff',
      borderColor: 'rgba(218, 165, 32, 0.4)',
      borderWidth: 1,
      padding: 10,
      callbacks: {
        label: (context) => {
          const val = context.parsed.y || 0
          return mode.value === 'books'
            ? ` ${context.dataset.label} : ${val} livre(s)`
            : ` ${val.toLocaleString()} pages lues`
        }
      }
    }
  },
  scales: {
    x: {
      grid: {
        display: false,
        drawBorder: false
      },
      ticks: {
        color: '#2c1e16',
        font: { family: 'Cormorant Garamond', size: 14 }
      }
    },
    y: {
      beginAtZero: true,
      grid: {
        color: 'rgba(44, 30, 22, 0.15)',
        drawBorder: false
      },
      ticks: {
        stepSize: mode.value === 'books' ? 1 : undefined,
        color: '#2c1e16',
        font: { family: 'Cormorant Garamond', size: 14 }
      }
    }
  }
}))
</script>

<style scoped>
.annual-chart-wrapper {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  width: 100%;
}

.chart-controls {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.chart-toggle-group {
  display: inline-flex;
  background: var(--color-surface, #fff);
  border: 1px solid var(--color-border, #e2e8f0);
  border-radius: 10px;
  padding: 3px;
  gap: 2px;
}

.btn-chart-mode {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.35rem 0.75rem;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: var(--color-text-muted, #64748b);
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-chart-mode:hover {
  color: var(--color-text, #0f172a);
}

.btn-chart-mode.active {
  background: var(--color-primary, #721c24);
  color: #fff;
  box-shadow: 0 1px 3px rgba(0,0,0,0.15);
}

.total-badge {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.85rem;
  color: var(--color-text-muted);
}

.total-val {
  color: var(--color-primary);
  font-weight: 700;
}

.chart-container {
  height: 310px;
  width: 100%;
}
</style>
