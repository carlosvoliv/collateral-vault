<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { FacetButton, FacetIconButton, FacetInput, FacetSelect, FacetTable, FacetChip, FacetIcon } from 'facet-ui'
import themeManifest from 'facet-ui/themes.json'
import KpiHeader from './components/KpiHeader.vue'
import ImportDrawer from './components/ImportDrawer.vue'
import DetailsDrawer from './components/DetailsDrawer.vue'
import { listLotes, commitBackoffice, health } from './api'
import { statusMeta, sourceMeta, relativeTime, absoluteTime } from './lib/format'

// ── Theme ───────────────────────────────────────────────────────────────────
const THEMES = [
  { value: 'facet-dark', label: 'Facet Dark' },
  { value: '', label: 'Facet Light' },
  ...themeManifest.map((t) => ({ value: t.name, label: t.label })),
]
const theme = ref('facet-dark')
function applyTheme(value) {
  theme.value = value
  if (value) document.documentElement.dataset.theme = value
  else delete document.documentElement.dataset.theme
}

// ── State ─────────────────────────────────────────────────────────────────
const lotes = ref([])
const summary = ref({ total: 0, needs_action: 0, done: 0, empty: 0 })
const bucket = ref(null)
const search = ref('')
const searchOpen = ref(false)
const loading = ref(false)
const storageMode = ref('')

const importOpen = ref(false)
const detailsOpen = ref(false)
const detailLoteId = ref(null)
const backofficeLoading = ref(false)
const toast = ref(null)

const hasFilters = computed(() => bucket.value !== null || search.value.trim() !== '')

const columns = [
  { key: 'lote', label: 'Lote' },
  { key: 'origem', label: 'Origem' },
  { key: 'situacao', label: 'Situação' },
  { key: 'desfecho', label: 'Desfecho' },
  { key: 'criado', label: 'Criado' },
  { key: 'actions', label: '', align: 'right' },
]

async function load() {
  loading.value = true
  try {
    const data = await listLotes({ bucket: bucket.value, search: search.value.trim() })
    lotes.value = data.data
    summary.value = data.summary
  } finally {
    loading.value = false
  }
}

let searchTimer = null
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(load, 350)
})
watch(bucket, load)

function notify(text) {
  toast.value = text
  setTimeout(() => (toast.value = null), 4000)
}

function openDetails(id) {
  detailLoteId.value = id
  detailsOpen.value = true
}

function onImported(result) {
  const m = statusMeta(result.status)
  notify(`Lote importado — ${result.accepted} aceitos, ${result.rejected} recusados.`)
  load()
  openDetails(result.lote_id)
}

async function importBackoffice() {
  backofficeLoading.value = true
  try {
    const result = await commitBackoffice()
    onImported(result)
  } catch (e) {
    notify(e.message)
  } finally {
    backofficeLoading.value = false
  }
}

function onReupload() {
  detailsOpen.value = false
  importOpen.value = true
}

function clearFilters() {
  bucket.value = null
  search.value = ''
  searchOpen.value = false
}

function recolherBusca() {
  if (!search.value.trim()) searchOpen.value = false
}

onMounted(async () => {
  applyTheme(theme.value)
  try {
    storageMode.value = (await health()).storage
  } catch { /* backend optional for first paint */ }
  load()
})
</script>

<template>
  <div class="shell">
    <aside class="rail">
      <div class="rail__logo"><FacetIcon name="layers" :size="20" /></div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <h1 class="title">Central de Colateral</h1>
          <p class="subtitle">Ingestão e triagem do lastro documental — por fundo, data e contrato</p>
        </div>
        <div class="topbar__tools">
          <FacetChip :variant="storageMode === 'minio' ? 'blue' : 'grey'" size="sm">
            {{ storageMode === 'minio' ? 'MinIO (S3)' : 'Storage local' }}
          </FacetChip>
          <div class="theme-pick">
            <FacetSelect :model-value="theme" :options="THEMES" @update:model-value="applyTheme" />
          </div>
        </div>
      </header>

      <KpiHeader :summary="summary" :bucket="bucket" @update:bucket="bucket = $event" />

      <!-- Toolbar -->
      <div class="toolbar">
        <div class="toolbar__left">
          <FacetButton v-if="!searchOpen" variant="ghost" @click="searchOpen = true">Buscar</FacetButton>
          <div v-else class="search">
            <FacetInput
              v-model="search"
              placeholder="Buscar por lote ou origem…"
              autofocus
              @blur="recolherBusca"
            />
          </div>
        </div>
        <div class="toolbar__right">
          <FacetButton variant="ghost" @click="load">
            <FacetIcon name="refresh" :size="14" /> Atualizar
          </FacetButton>
          <FacetButton variant="ghost" :loading="backofficeLoading" @click="importBackoffice">
            <FacetIcon name="layers" :size="14" /> Importar do backoffice
          </FacetButton>
          <FacetButton variant="primary" @click="importOpen = true">
            <FacetIcon name="file" :size="14" /> Novo lote
          </FacetButton>
        </div>
      </div>

      <!-- Table -->
      <div class="table-card">
        <FacetTable v-if="lotes.length" :columns="columns" :rows="lotes" clickable @row-click="openDetails($event.id)">
          <template #cell-lote="{ row }">
            <div class="c-lote">
              <span class="c-lote__ref">{{ row.ref }}</span>
              <span class="c-lote__sub">{{ row.total }} documento{{ row.total === 1 ? '' : 's' }}</span>
            </div>
          </template>

          <template #cell-origem="{ row }">
            <FacetChip variant="grey" size="sm" :icon="sourceMeta(row.source).icon">
              {{ sourceMeta(row.source).label }}
            </FacetChip>
          </template>

          <template #cell-situacao="{ row }">
            <FacetChip :variant="statusMeta(row.status).variant" size="sm">
              {{ statusMeta(row.status).label }}
            </FacetChip>
          </template>

          <template #cell-desfecho="{ row }">
            <div class="c-outcome">
              <span class="c-outcome__ok">{{ row.accepted }} aceitos</span>
              <span v-if="row.rejected" class="c-outcome__err">{{ row.rejected }} recusados</span>
            </div>
          </template>

          <template #cell-criado="{ row }">
            <span class="c-time" :title="absoluteTime(row.created_at)">{{ relativeTime(row.created_at) }}</span>
          </template>

          <template #cell-actions="{ row }">
            <span class="ft-row-actions" @click.stop>
              <FacetIconButton name="eye" title="Ver detalhes" @click="openDetails(row.id)" />
            </span>
          </template>
        </FacetTable>

        <!-- Empty states -->
        <div v-else-if="!loading" class="empty">
          <template v-if="hasFilters">
            <div class="empty__ic"><FacetIcon name="list" :size="30" /></div>
            <h3>Nenhum lote para esses filtros</h3>
            <p>Ajuste a busca ou desmarque o KPI selecionado.</p>
            <FacetButton variant="ghost" @click="clearFilters">Limpar filtros</FacetButton>
          </template>
          <template v-else>
            <div class="empty__ic"><FacetIcon name="file" :size="30" /></div>
            <h3>Nenhum lote ainda</h3>
            <p>Suba um ZIP de colateral ou puxe contratos já aprovados do backoffice.</p>
            <FacetButton variant="primary" @click="importOpen = true">Criar primeiro lote</FacetButton>
          </template>
        </div>

        <div v-if="loading" class="loading-row">Carregando lotes…</div>
      </div>
    </main>

    <ImportDrawer v-model="importOpen" @success="onImported" @notify="notify" />
    <DetailsDrawer v-model="detailsOpen" :lote-id="detailLoteId" @reupload="onReupload" @changed="load" />

    <Transition name="toast">
      <div v-if="toast" class="toast">{{ toast }}</div>
    </Transition>
  </div>
</template>

<style scoped>
.search { min-width: 280px; }
.theme-pick { width: 168px; }

.toolbar {
  display: flex; align-items: center; justify-content: space-between; gap: 16px;
  flex-wrap: wrap; margin-top: 24px;
  padding: 12px 16px; border-radius: var(--ft-radius);
  background: var(--ft-surface-1); border: 1px solid var(--ft-border);
}
.toolbar__left { display: flex; align-items: center; gap: 10px; }
.toolbar__right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

.table-card {
  margin-top: 16px;
  border-radius: var(--ft-radius);
  background: var(--ft-surface-1); border: 1px solid var(--ft-border);
  overflow: hidden;
}

.c-lote { display: flex; flex-direction: column; gap: 2px; padding: 4px 0; }
.c-lote__ref { font-family: var(--ft-font-mono); font-weight: 700; font-size: 13px; }
.c-lote__sub { font-size: 11.5px; color: var(--ft-text-soft); }

.c-outcome { display: flex; flex-direction: column; gap: 1px; font-size: 12px; }
.c-outcome__ok { color: var(--ft-chip-ok-fg); }
.c-outcome__err { color: var(--ft-chip-err-fg); font-weight: 600; }

.c-time { font-size: 12px; color: var(--ft-text-soft); }

.empty {
  display: flex; flex-direction: column; align-items: center; gap: 10px;
  padding: 64px 24px; text-align: center;
}
.empty__ic {
  width: 56px; height: 56px; border-radius: 50%;
  display: grid; place-items: center; margin-bottom: 4px;
  background: var(--ft-neutral-bg); color: var(--ft-text-soft);
}
.empty h3 { margin: 0; font-family: var(--ft-font-display); font-size: 16px; }
.empty p { margin: 0 0 8px; color: var(--ft-text-soft); font-size: 13.5px; max-width: 380px; }

.loading-row { padding: 40px; text-align: center; color: var(--ft-text-soft); }

.toast {
  position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
  z-index: 100; padding: 12px 20px; border-radius: var(--ft-radius-sm);
  background: var(--ft-header-grad); color: #fff;
  box-shadow: var(--ft-card-shadow); font-size: 13.5px; font-weight: 500;
}
.toast-enter-active, .toast-leave-active { transition: opacity 0.25s ease, transform 0.25s ease; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translate(-50%, -12px); }
</style>
