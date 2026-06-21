// LGPD-on-the-UI: mask the tax id, keeping only the last id digit + check digits
// (canonical `***.***.**9-00`). Folders that aren't CPF-shaped pass through.
export function maskTaxId(value) {
  if (!value) return ''
  const m = String(value).match(/^(\d{3})\.(\d{3})\.(\d)(\d{2})-(\d{2})$/)
  if (!m) return value
  return `***.***.**${m[4].slice(-1)}-${m[5]}`
}

// Translate the technical batch status into the action-oriented "situação".
const STATUS = {
  completed: { label: 'Concluído', variant: 'ok', bucket: 'done' },
  completed_partial: { label: 'Precisa de ação', variant: 'err', bucket: 'needs_action' },
  rejected: { label: 'Precisa de ação', variant: 'err', bucket: 'needs_action' },
  empty: { label: 'Sem documentos', variant: 'grey', bucket: 'empty' },
}
export function statusMeta(status) {
  return STATUS[status] || { label: status, variant: 'grey', bucket: null }
}

// The library's RejectionReason messages are English (it's a generic engine);
// the operation UI localizes them by reason code.
const REASONS = {
  unsupported_media_type: 'Tipo de arquivo não aceito',
  name_not_recognized: 'Nome fora do padrão',
  folder_mismatch: 'Nome diverge da pasta',
  unknown_document_type: 'Tipo de documento não reconhecido',
  storage_failed: 'Falha ao armazenar',
}
export function reasonLabel(code) {
  return REASONS[code] || code
}

const SOURCE = {
  zip: { label: 'Upload ZIP', icon: 'file' },
  backoffice: { label: 'Backoffice', icon: 'layers' },
}
export function sourceMeta(source) {
  return SOURCE[source] || { label: source, icon: 'file' }
}

export function relativeTime(iso) {
  if (!iso) return '—'
  const then = new Date(iso).getTime()
  const diff = Math.round((Date.now() - then) / 1000)
  if (diff < 60) return 'agora há pouco'
  if (diff < 3600) return `há ${Math.floor(diff / 60)} min`
  if (diff < 86400) return `há ${Math.floor(diff / 3600)} h`
  return `há ${Math.floor(diff / 86400)} d`
}

export function absoluteTime(iso) {
  if (!iso) return ''
  return new Date(iso).toLocaleString('pt-BR')
}
