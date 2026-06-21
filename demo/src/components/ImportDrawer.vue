<script setup>
import { ref, computed } from 'vue'
import { FacetDrawer, FacetButton, FacetAlert, FacetChip, FacetSpinner, FacetIcon } from 'facet-ui'
import { previewUpload, commitUpload, sampleUrl } from '../api'
import { maskTaxId, reasonLabel } from '../lib/format'

const props = defineProps({ modelValue: { type: Boolean, default: false } })
const emit = defineEmits(['update:modelValue', 'success', 'notify'])

const file = ref(null)
const dragging = ref(false)
const previewing = ref(false)
const committing = ref(false)
const preview = ref(null)
const error = ref('')
const inputEl = ref(null)

function reset() {
  file.value = null
  preview.value = null
  error.value = ''
  dragging.value = false
}
function close() {
  if (committing.value) return
  emit('update:modelValue', false)
  setTimeout(reset, 200)
}

const isZip = (f) => f && (f.type === 'application/zip' || f.name.toLowerCase().endsWith('.zip'))

async function choose(f) {
  if (!isZip(f)) {
    error.value = 'Envie um arquivo .zip.'
    return
  }
  file.value = f
  error.value = ''
  preview.value = null
  previewing.value = true
  try {
    preview.value = await previewUpload(f)
  } catch (e) {
    error.value = e.message
  } finally {
    previewing.value = false
  }
}

function onDrop(e) {
  dragging.value = false
  const f = e.dataTransfer?.files?.[0]
  if (f) choose(f)
}
function onPick(e) {
  const f = e.target.files?.[0]
  if (f) choose(f)
  e.target.value = ''
}

// Rejections grouped by reason — the operator triages "what to fix" at a glance.
const rejectionGroups = computed(() => {
  if (!preview.value) return []
  const groups = {}
  for (const item of preview.value.items) {
    if (item.accepted) continue
    ;(groups[reasonLabel(item.reason)] ??= []).push(item)
  }
  return Object.entries(groups).map(([label, items]) => ({ label, items }))
})
const accepted = computed(() => preview.value?.items.filter((i) => i.accepted) ?? [])

async function confirm() {
  if (!file.value) return
  committing.value = true
  error.value = ''
  try {
    const result = await commitUpload(file.value)
    emit('success', result)
    close()
  } catch (e) {
    error.value = e.message
  } finally {
    committing.value = false
  }
}
</script>

<template>
  <FacetDrawer
    :model-value="modelValue"
    title="Novo lote"
    subtitle="Suba o ZIP de colateral — confira a leitura antes de importar"
    width="640px"
    @update:model-value="(v) => !v && close()"
  >
    <div class="import">
      <a class="ghost-link" :href="sampleUrl">
        <FacetIcon name="download" :size="15" />
        Baixar ZIP de exemplo
      </a>

      <!-- Dropzone -->
      <div
        v-if="!preview && !previewing"
        class="dz"
        :class="{ 'dz--hot': dragging, 'dz--err': error }"
        role="button"
        tabindex="0"
        @click="inputEl.click()"
        @keydown.enter.space.prevent="inputEl.click()"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="onDrop"
      >
        <input ref="inputEl" type="file" accept=".zip,application/zip" class="hidden" @change="onPick" />
        <div class="dz__ic"><FacetIcon name="file" :size="24" /></div>
        <strong>Arraste o ZIP aqui</strong>
        <span class="dz__hint">ou clique para selecionar · .zip</span>
      </div>

      <div v-if="previewing" class="reading">
        <FacetSpinner :size="22" />
        <span>Lendo o arquivo e classificando os documentos…</span>
      </div>

      <FacetAlert v-if="error" variant="error" class="mt">{{ error }}</FacetAlert>

      <!-- Confirmar a leitura -->
      <div v-if="preview" class="confirm">
        <div class="confirm__file">
          <FacetIcon name="file" :size="15" />
          <b>{{ file?.name }}</b>
          <button type="button" class="confirm__change" @click="reset">trocar</button>
        </div>

        <div class="tally">
          <div class="tally__cell tally__cell--ok">
            <span class="tally__num">{{ preview.accepted }}</span>
            <span class="tally__lbl">aceitos</span>
          </div>
          <div class="tally__cell tally__cell--err">
            <span class="tally__num">{{ preview.rejected }}</span>
            <span class="tally__lbl">recusados</span>
          </div>
          <div class="tally__cell">
            <span class="tally__num">{{ preview.total }}</span>
            <span class="tally__lbl">documentos</span>
          </div>
        </div>

        <FacetAlert
          v-for="g in rejectionGroups"
          :key="g.label"
          variant="warn"
          :title="`${g.label} (${g.items.length})`"
          class="mt-sm"
        >
          <ul class="reasons">
            <li v-for="(it, i) in g.items" :key="i">
              <code>{{ it.filename }}</code>
              <span v-if="it.folder" class="reasons__folder">· pasta {{ maskTaxId(it.folder) }}</span>
            </li>
          </ul>
        </FacetAlert>

        <div v-if="accepted.length" class="detected">
          <div class="detected__head">
            <FacetIcon name="check" :size="14" /> Detectados e prontos para armazenar
          </div>
          <div class="detected__list">
            <div v-for="(it, i) in accepted" :key="i" class="detected__row">
              <FacetChip variant="ok" size="sm">{{ it.type_label }}</FacetChip>
              <code class="detected__name">{{ it.filename }}</code>
            </div>
          </div>
        </div>
      </div>
    </div>

    <template #footer>
      <div class="footer">
        <FacetButton variant="ghost" :disabled="committing" @click="close">Cancelar</FacetButton>
        <FacetButton
          variant="primary"
          :disabled="!preview || preview.accepted === 0"
          :loading="committing"
          @click="confirm"
        >
          Confirmar e importar<template v-if="preview"> · {{ preview.accepted }}</template>
        </FacetButton>
      </div>
    </template>
  </FacetDrawer>
</template>

<style scoped>
.import { display: flex; flex-direction: column; gap: 16px; }
.hidden { display: none; }
.mt { margin-top: 4px; }
.mt-sm { margin-top: 8px; }

.ghost-link {
  display: inline-flex; align-items: center; gap: 7px;
  align-self: flex-start;
  font-size: 13px; font-weight: 500;
  color: var(--ft-text-soft); text-decoration: none;
  padding: 6px 10px; border-radius: var(--ft-radius-sm);
}
.ghost-link:hover { color: var(--ft-brand); background: var(--ft-neutral-bg); }

.dz {
  display: flex; flex-direction: column; align-items: center; gap: 6px;
  text-align: center; padding: 40px 20px;
  border: 1.5px dashed var(--ft-border); border-radius: var(--ft-radius);
  background: var(--ft-surface-base); cursor: pointer;
  transition: border-color 0.16s ease, background 0.16s ease, transform 0.16s ease;
}
.dz:hover, .dz--hot { border-color: var(--ft-brand); background: var(--ft-neutral-bg); transform: scale(1.01); }
.dz--err { border-color: var(--ft-chip-err-fg); }
.dz strong { font-size: 14px; color: var(--ft-text); }
.dz__hint { font-size: 12.5px; color: var(--ft-text-soft); }
.dz__ic {
  width: 48px; height: 48px; border-radius: var(--ft-radius-sm);
  display: grid; place-items: center; margin-bottom: 6px;
  background: var(--ft-neutral-bg); color: var(--ft-brand-strong);
}

.reading {
  display: flex; align-items: center; gap: 12px;
  padding: 28px 20px; color: var(--ft-text-soft);
  border: 1px solid var(--ft-border); border-radius: var(--ft-radius);
  background: var(--ft-surface-base);
}

.confirm { display: flex; flex-direction: column; gap: 14px; }
.confirm__file {
  display: flex; align-items: center; gap: 8px;
  font-size: 13px; color: var(--ft-text);
  padding-bottom: 12px; border-bottom: 1px solid var(--ft-border);
}
.confirm__file b { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.confirm__change {
  border: none; background: none; cursor: pointer;
  font-size: 12px; font-weight: 600; color: var(--ft-brand);
}

.tally { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.tally__cell {
  display: flex; flex-direction: column; align-items: center; gap: 2px;
  padding: 14px 8px; border-radius: var(--ft-radius-sm);
  background: var(--ft-surface-1); border: 1px solid var(--ft-border);
}
.tally__cell--ok { background: var(--ft-chip-ok-bg); border-color: var(--ft-chip-ok-line); }
.tally__cell--err { background: var(--ft-chip-err-bg); border-color: var(--ft-chip-err-line); }
.tally__num { font-family: var(--ft-font-display); font-size: 22px; font-weight: 800; }
.tally__cell--ok .tally__num { color: var(--ft-chip-ok-fg); }
.tally__cell--err .tally__num { color: var(--ft-chip-err-fg); }
.tally__lbl { font-size: 11.5px; color: var(--ft-text-soft); text-transform: uppercase; letter-spacing: 0.06em; }

.reasons { margin: 4px 0 0; padding-left: 16px; display: flex; flex-direction: column; gap: 3px; }
.reasons code { font-family: var(--ft-font-mono); font-size: 12px; }
.reasons__folder { color: var(--ft-text-soft); font-size: 11.5px; }

.detected__head {
  display: flex; align-items: center; gap: 6px;
  font-size: 12.5px; font-weight: 600; color: var(--ft-text);
  margin-bottom: 8px;
}
.detected__list { display: flex; flex-direction: column; gap: 6px; }
.detected__row { display: flex; align-items: center; gap: 10px; }
.detected__name { font-family: var(--ft-font-mono); font-size: 12px; color: var(--ft-text-soft); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.footer { display: flex; gap: 10px; justify-content: flex-end; width: 100%; }
</style>
