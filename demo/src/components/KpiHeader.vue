<script setup>
import { FacetKpiCard } from 'facet-ui'

const props = defineProps({
  summary: { type: Object, required: true },
  bucket: { type: String, default: null },
})
const emit = defineEmits(['update:bucket'])

// Triage buckets, "precisa de ação" first as the hero. Clicking a card filters
// the table; clicking the active one clears the filter.
const CARDS = [
  { key: null, label: 'Total', accent: 'total', field: 'total' },
  { key: 'needs_action', label: 'Precisa de ação', accent: 'error', field: 'needs_action' },
  { key: 'done', label: 'Concluído', accent: 'accent', field: 'done' },
  { key: 'empty', label: 'Sem documentos', accent: 'pending', field: 'empty' },
]

function pick(card) {
  emit('update:bucket', props.bucket === card.key ? null : card.key)
}
</script>

<template>
  <div class="kpis">
    <button
      v-for="card in CARDS"
      :key="card.field"
      type="button"
      class="kpi-btn"
      :class="{ 'kpi-btn--active': bucket === card.key && card.key, 'kpi-btn--hero': card.key === 'needs_action' }"
      @click="pick(card)"
    >
      <FacetKpiCard
        :label="card.label"
        :value="summary[card.field] ?? 0"
        :accent="card.accent"
        :sub="bucket === card.key && card.key ? 'filtrando' : ' '"
      />
    </button>
  </div>
</template>

<style scoped>
.kpis {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
  gap: 16px;
}
.kpi-btn {
  display: block;
  text-align: left;
  padding: 0;
  border: none;
  background: none;
  cursor: pointer;
  border-radius: var(--ft-radius);
  /* a transparent ring slot so the active border doesn't shift layout */
  outline: 2px solid transparent;
  outline-offset: 2px;
  transition: outline-color 0.18s ease;
}
.kpi-btn--active {
  outline-color: var(--ft-kpi-total);
}
.kpi-btn--hero.kpi-btn--active {
  outline-color: var(--ft-danger, #ef4444);
}
.kpi-btn:focus-visible {
  outline-color: var(--ft-brand);
}
</style>
