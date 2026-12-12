export function useIdempotentSave(key: string, options: { persistBody?: boolean } = {}) {
  const { request } = useBrewApi()
  const pending = ref(false)
  const uncertain = ref(false)
  const error = ref('')
  const fieldErrors = ref<Record<string, string>>({})
  const storageKey = `brewcost:${key}:submission`
  let saved: { id: string, signature: string, body?: Record<string, unknown> } | null = null
  if (import.meta.client) {
    try { saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null') } catch { /* Ignore an invalid saved draft. */ }
  }
  const pendingBody = saved?.body || null

  function clear() {
    saved = null
    if (import.meta.client) sessionStorage.removeItem(storageKey)
  }

  async function submit<T>(path: string, method: 'POST' | 'PUT' | 'PATCH', body: Record<string, unknown>): Promise<T | null> {
    pending.value = true
    uncertain.value = false
    error.value = ''
    fieldErrors.value = {}
    const payload = new TextEncoder().encode(`${method}|${path}|${JSON.stringify(body)}`)
    const digest = await crypto.subtle.digest('SHA-256', payload)
    const signature = Array.from(new Uint8Array(digest), byte => byte.toString(16).padStart(2, '0')).join('')
    if (!saved || saved.signature !== signature) saved = { id: crypto.randomUUID(), signature }
    if (options.persistBody !== false) saved.body = body
    sessionStorage.setItem(storageKey, JSON.stringify(saved))
    try {
      const result = await request<T>(path, { method, body, headers: { 'Idempotency-Key': saved.id } })
      if ((result as { message?: string }).message === 'Permintaan masih diproses.') {
        uncertain.value = true
        error.value = 'Permintaan masih diproses. Tunggu sebentar, lalu coba lagi dengan data yang sama.'
        return null
      }
      clear()
      return result
    } catch (cause) {
      const response = cause as { status?: number, statusCode?: number, data?: { errors?: Record<string, string[]> } }
      if (response.status || response.statusCode) {
        fieldErrors.value = Object.fromEntries(Object.entries(response.data?.errors || {}).map(([field, values]) => [field, values[0] || 'Periksa nilai ini.']))
        error.value = apiMessage(cause)
        clear()
        return null
      }
      try {
        const status = await request<{ state: string, response?: T }>(`/idempotency-requests/${saved.id}`)
        if (status.state === 'confirmed' && status.response) {
          clear()
          return status.response
        }
      } catch { /* Status may also be unavailable while offline. */ }
      uncertain.value = true
      error.value = 'Status penyimpanan belum dapat dipastikan. Periksa koneksi, lalu coba lagi dengan data yang sama.'
      return null
    } finally {
      pending.value = false
    }
  }

  return { submit, pending, uncertain, error, fieldErrors, pendingBody }
}
