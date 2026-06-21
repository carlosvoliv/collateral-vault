<script setup>
import { ref, computed, watch } from 'vue'
import { FacetDrawer, FacetChip, FacetStepper, FacetSpinner, FacetIcon, FacetButton, FacetIconButton } from 'facet-ui'
import { getLote, fileUrl, deleteFile } from '../api'
import { statusMeta, sourceMeta, maskTaxId, relativeTime, reasonLabel } from '../lib/format'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  loteId: { type: Number, default: null },
})
const emit = defineEmits(['update:modelValue', 'reupload', 'changed'])

const lote = ref(null)
const loading = ref(false)
const deletingPath = ref(null)

async function load() {
  if (!props.loteId) return
  loading.value = true
  try {
    lote.value = await getLote(props.loteId)
  } finally {
    loading.value = false
  }
}

watch(() => [props.modelValue, props.loteId], ([open]) => {
  if (open && props.loteId) load()
})

const meta = computed(() => statusMeta(lote.value?.status))
const needsAction = computed(() => meta.value.bucket === 'needs_action')

// Pipeline lifecycle stepper — honest about where the batch landed.
const steps = computed(() => {
  if (!lote.value) return []
  const stored = (lote.value.accepted ?? 0) > 0
  return [
    { label: 'Recebido', state: 'done' },
    { label: 'Classificado', state: 'done' },
    { label: 'Armazenado', state: stored ? 'done' : 'error' },
  ]
})

const rejected = computed(() => lote.value?.items.filter((i) => !i.accepted) ?? [])
const accepted = computed(() => lote.value?.items.filter((i) => i.accepted) ?? [])

async function remover(item) {
  deletingPath.value = item.stored_path
  try {
    lote.value = await deleteFile(lote.value.id, item.stored_path)
    emit('changed')
  } finally {
    deletingPath.value = null
  }
}

// Document type code → label.
const TYPES = {
  ccb: 'CCB',
  averbacao: 'Averbação',
  identidade: 'Documento de identidade',
  antifraude: 'Antifraude',
  comprovante_residencia: 'Comprovante de residência',
  holerite: 'Holerite',
}
function typeLabel(code) {
  return TYPES[code] || code
}

function close() {
  emit('update:modelValue', false)
}
</script>

<template>
  <FacetDrawer
    :model-value="modelValue"
    :title="lote ? lote.ref : 'Lote'"
    :subtitle="lote ? `${sourceMeta(lote.source).label} · ${relativeTime(lote.created_at)}` : ''"
    width="660px"
    @update:model-value="(v) => !v && close()"
  >
    <template #header-actions>
      <FacetIconButton name="refresh" title="Atualizar" @click="load" />
    </template>

    <template v-if="lote" #header-extra>
      <div class="head-extra">
        <FacetChip :variant="meta.variant">{{ meta.label }}</FacetChip>
        <div class="metrics">
          <span><b>{{ lote.total }}</b> docs</span>
          <span class="metrics__ok"><b>{{ lote.accepted }}</b> aceitos</span>
          <span class="metrics__err"><b>{{ lote.rejected }}</b> recusados</span>
        </div>
      </div>
    </template>

    <div v-if="loading" class="loading"><FacetSpinner :size="24" /></div>

    <div v-else-if="lote" class="detail">
      <div class="stepper"><FacetStepper :steps="steps" /></div>

      <section v-if="rejected.length" class="block">
        <h4 class="block__title block__title--err">
          <FacetIcon name="alert" :size="15" /> Precisa de ação — {{ rejected.length }} recusado(s)
        </h4>
        <div class="rows">
          <div v-for="(it, i) in rejected" :key="i" class="row row--err">
            <span class="row__badge row__badge--err"><FacetIcon name="x" :size="13" /></span>
            <div class="row__body">
              <code class="row__name">{{ it.filename }}</code>
              <span class="row__meta">
                <template v-if="it.folder">pasta {{ maskTaxId(it.folder) }} · </template>{{ reasonLabel(it.reason) }}
              </span>
            </div>
            <FacetChip variant="err" size="sm">Recusado</FacetChip>
            <div class="row__actions">
              <FacetButton variant="ghost" @click="emit('reupload')">Reenviar</FacetButton>
            </div>
          </div>
        </div>
      </section>

      <section v-if="accepted.length" class="block">
        <h4 class="block__title">
          <FacetIcon name="check" :size="15" /> Armazenados — {{ accepted.length }}
        </h4>
        <div class="rows">
          <div v-for="(it, i) in accepted" :key="i" class="row">
            <span class="row__badge row__badge--ok"><FacetIcon name="check" :size="13" /></span>
            <div class="row__body">
              <code class="row__name">{{ it.filename }}</code>
              <span class="row__meta">
                <template v-if="it.tax_id">CPF {{ maskTaxId(it.tax_id) }}</template>
                <template v-else-if="it.contract">contrato {{ it.contract }}</template>
                · <span class="row__path">{{ it.stored_path }}</span>
              </span>
              <span class="row__chip">
                <FacetChip variant="ok" size="sm">{{ it.type ? typeLabel(it.type) : '—' }}</FacetChip>
              </span>
            </div>
            <div class="row__actions">
              <a
                :href="fileUrl(lote.id, it.stored_path)"
                class="icon-link"
                title="Baixar"
                aria-label="Baixar"
                download
              >
                <FacetIcon name="download" :size="16" />
              </a>
              <FacetIconButton
                name="trash"
                variant="danger"
                title="Excluir"
                :disabled="deletingPath === it.stored_path"
                @click="remover(it)"
              />
            </div>
          </div>
        </div>
      </section>
    </div>

    <template #footer>
      <div class="footer">
        <FacetButton variant="ghost" @click="close">Fechar</FacetButton>
        <FacetButton v-if="needsAction" variant="primary" @click="emit('reupload')">
          Reenviar lote corrigido
        </FacetButton>
      </div>
    </template>
  </FacetDrawer>
</template>

<style scoped>
.head-extra { display: flex; flex-direction: column; gap: 10px; }
.metrics { display: flex; gap: 14px; font-size: 12.5px; color: rgba(255,255,255,0.85); }
.metrics b { font-weight: 800; }
.metrics__ok b { color: #fff; }
.metrics__err b { color: #fff; }

.loading { display: grid; place-items: center; padding: 48px; }
.detail { display: flex; flex-direction: column; gap: 20px; }
.stepper { padding: 14px 16px; border-radius: var(--ft-radius); background: var(--ft-header-grad); }

.block { display: flex; flex-direction: column; gap: 10px; }
.block__title {
  display: flex; align-items: center; gap: 7px; margin: 0;
  font-family: var(--ft-font-display); font-size: 13.5px; font-weight: 700; color: var(--ft-text);
}
.block__title--err { color: var(--ft-chip-err-fg); }

.rows { display: flex; flex-direction: column; gap: 8px; }
.row {
  display: flex; align-items: center; gap: 12px;
  padding: 10px 12px; border-radius: var(--ft-radius-sm);
  border: 1px solid var(--ft-border); background: var(--ft-surface-base);
}
.row--err { border-color: var(--ft-chip-err-line); }
.row__badge {
  flex: 0 0 26px; width: 26px; height: 26px; border-radius: 50%;
  display: grid; place-items: center;
}
.row__badge--ok { background: var(--ft-chip-ok-bg); color: var(--ft-chip-ok-fg); }
.row__badge--err { background: var(--ft-chip-err-bg); color: var(--ft-chip-err-fg); }
.row__body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.row__chip { margin-top: 4px; }
.row__name { font-family: var(--ft-font-mono); font-size: 12.5px; font-weight: 600; }
.row__meta { font-size: 11.5px; color: var(--ft-text-soft); }
.row__path { font-family: var(--ft-font-mono); }
.row__actions { display: flex; align-items: center; gap: 4px; }
.icon-link {
  display: grid; place-items: center; width: 30px; height: 30px;
  border-radius: var(--ft-radius-sm); color: var(--ft-text-soft); text-decoration: none;
}
.icon-link:hover { color: var(--ft-brand); background: var(--ft-neutral-bg); }

.footer { display: flex; gap: 10px; justify-content: flex-end; width: 100%; }
</style>
