interface SavedSubmission {
  id: string
  signature: string
  body?: Record<string, unknown>
  path?: string
  method?: 'POST' | 'PUT' | 'PATCH'
  sent?: boolean
}

export function useIdempotentSave(key: string, options: { persistBody?: boolean, safeRecovery?: boolean } = {}) {
  const { request } = useBrewApi()
  const pending = ref(false)
  const uncertain = ref(false)
  const error = ref('')
  const fieldErrors = ref<Record<string, string>>({})
  const storageKey = `brewcost:${key}:submission`
  let saved: SavedSubmission | null = null
  if (import.meta.client) {
    try { saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null') } catch { /* Ignore an invalid saved draft. */ }
  }
  const pendingBody = saved?.body || null
  if (options.safeRecovery && saved && saved.sent !== false) uncertain.value = true

  function clear() {
    saved = null
    uncertain.value = false
    if (import.meta.client) sessionStorage.removeItem(storageKey)
  }

  function markUncertain(message = 'Status penyimpanan belum dapat dipastikan. Periksa status atau coba kembali dengan data yang sama.') {
    uncertain.value = true
    error.value = message
  }

  async function reconcile<T>(): Promise<T | null> {
    if (!saved) return null
    pending.value = true
    try {
      const status = await request<{ state: string, status_code?: number, response?: T }>(`/idempotency-requests/${saved.id}`)
      if (status.state === 'confirmed' && status.response && (!status.status_code || status.status_code < 400)) {
        clear()
        error.value = ''
        return status.response
      }
      markUncertain(status.state === 'confirmed' ? 'Permintaan selesai, tetapi hasilnya perlu diperiksa. Coba kembali dengan data yang sama.' : undefined)
    } catch {
      markUncertain()
    } finally {
      pending.value = false
    }
    return null
  }

  async function retry<T>(path?: string, method?: 'POST' | 'PUT' | 'PATCH'): Promise<T | null> {
    if (!saved?.body) return null
    if (!saved.path && path) saved.path = path
    if (!saved.method && method) saved.method = method
    if (!saved.path || !saved.method) return null
    const confirmed = await reconcile<T>()
    if (confirmed) return confirmed
    return send<T>(saved.path, saved.method, saved.body)
  }

  async function send<T>(path: string, method: 'POST' | 'PUT' | 'PATCH', body: Record<string, unknown>): Promise<T | null> {
    if (!saved) return null
    if (options.safeRecovery && import.meta.client && !navigator.onLine && saved.sent === false) {
      error.value = 'Tidak ada koneksi. Menu belum dikirim; data tetap ada di formulir dan dapat disimpan saat terhubung.'
      return null
    }
    pending.value = true
    error.value = ''
    fieldErrors.value = {}
    if (options.safeRecovery) {
      saved.sent = true
      if (import.meta.client) sessionStorage.setItem(storageKey, JSON.stringify(saved))
    }
    try {
      const result = await request<T>(path, { method, body, headers: { 'Idempotency-Key': saved.id } })
      if ((result as { message?: string }).message === 'Permintaan masih diproses.') {
        markUncertain('Permintaan masih diproses. Periksa status sebelum mencoba kembali.')
        return null
      }
      clear()
      return result
    } catch (cause) {
      const response = cause as { status?: number, statusCode?: number, data?: { errors?: Record<string, string[]> } }
      const status = response.status || response.statusCode
      if (status === 422) {
        fieldErrors.value = Object.fromEntries(Object.entries(response.data?.errors || {}).map(([field, values]) => [field, values[0] || 'Periksa nilai ini.']))
        error.value = apiMessage(cause)
        clear()
        return null
      }
      if (!options.safeRecovery && status) {
        error.value = apiMessage(cause)
        clear()
        return null
      }
      if (status === 409) {
        markUncertain('ID permintaan mengalami konflik. Periksa status penyimpanan; data dan ID permintaan tetap dipertahankan.')
        return null
      }
      if (!status) {
        const confirmed = await reconcile<T>()
        if (confirmed) return confirmed
      }
      markUncertain()
      return null
    } finally {
      pending.value = false
    }
  }

  async function submit<T>(path: string, method: 'POST' | 'PUT' | 'PATCH', body: Record<string, unknown>): Promise<T | null> {
    if (pending.value) return null
    pending.value = true
    try {
      const payload = new TextEncoder().encode(`${method}|${path}|${JSON.stringify(body)}`)
      const digest = await crypto.subtle.digest('SHA-256', payload)
      const signature = Array.from(new Uint8Array(digest), byte => byte.toString(16).padStart(2, '0')).join('')
      if (options.safeRecovery && saved && saved.sent !== false && saved.signature !== signature) {
        markUncertain('Selesaikan status penyimpanan sebelumnya sebelum mengubah data.')
        return null
      }
      if (!saved || saved.signature !== signature) saved = { id: crypto.randomUUID(), signature, sent: false }
      if (options.persistBody !== false) saved.body = body
      if (options.safeRecovery) { saved.path = path; saved.method = method }
      sessionStorage.setItem(storageKey, JSON.stringify(saved))
      return await send<T>(path, method, body)
    } finally {
      pending.value = false
    }
  }

  return { submit, reconcile, retry, pending, uncertain, error, fieldErrors, pendingBody }
}
