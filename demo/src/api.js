// Thin client over the demo PHP backend (see server/index.php).
const BASE = '/api'

async function asJson(res) {
  const data = await res.json().catch(() => ({}))
  if (!res.ok) throw new Error(data.error || `HTTP ${res.status}`)
  return data
}

export async function health() {
  return asJson(await fetch(`${BASE}/health`))
}

export async function listLotes({ bucket = null, search = '', page = 1 } = {}) {
  const params = new URLSearchParams({ page: String(page) })
  if (bucket) params.set('bucket', bucket)
  if (search) params.set('search', search)
  return asJson(await fetch(`${BASE}/lotes?${params}`))
}

export async function getLote(id) {
  return asJson(await fetch(`${BASE}/lotes/${id}`))
}

export async function previewUpload(file) {
  const fd = new FormData()
  fd.append('arquivo', file)
  return asJson(await fetch(`${BASE}/lotes/preview`, { method: 'POST', body: fd }))
}

export async function commitUpload(file) {
  const fd = new FormData()
  fd.append('arquivo', file)
  return asJson(await fetch(`${BASE}/lotes`, { method: 'POST', body: fd }))
}

export async function commitBackoffice() {
  return asJson(await fetch(`${BASE}/lotes/backoffice`, { method: 'POST' }))
}

export function fileUrl(id, path) {
  return `${BASE}/lotes/${id}/file?path=${encodeURIComponent(path)}`
}

export async function deleteFile(id, path) {
  return asJson(await fetch(fileUrl(id, path), { method: 'DELETE' }))
}

export const sampleUrl = `${BASE}/sample`
