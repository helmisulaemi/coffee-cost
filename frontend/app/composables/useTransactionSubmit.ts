type SubmissionResult = { data: { id: number } }

export function useTransactionSubmit(kind: 'purchase' | 'processing') {
  const { request } = useBrewApi()
  const pending = ref(false)
  const error = ref('')
  const uncertain = ref(false)
  const fieldErrors = ref<Record<string, string>>({})
  const storageKey = `brewcost:${kind}:submission`
  let retryKey = ''
  let retryPayload = ''
  let pendingPayload: Record<string, unknown> | null = null

  if (import.meta.client) {
    try {
      const saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null') as { key: string, payload: string } | null
      retryKey = saved?.key || ''
      retryPayload = saved?.payload || ''
      pendingPayload = retryPayload ? JSON.parse(retryPayload) as Record<string, unknown> : null
    } catch { /* A damaged draft must not block the form. */ }
  }

  function clear() {
    retryKey = ''
    retryPayload = ''
    if (import.meta.client) sessionStorage.removeItem(storageKey)
  }

  async function submit(path: string, body: Record<string, unknown>): Promise<number | null> {
    pending.value = true
    error.value = ''
    uncertain.value = false
    fieldErrors.value = {}
    const payload = JSON.stringify(body)
    if (payload !== retryPayload || !retryKey) {
      retryKey = crypto.randomUUID()
      retryPayload = payload
    }
    sessionStorage.setItem(storageKey, JSON.stringify({ key: retryKey, payload }))
    try {
      const response = await request<SubmissionResult>(path, { method: 'POST', headers: { 'Idempotency-Key': retryKey }, body })
      clear()
      return response.data.id
    } catch (e) {
      const status = e as { status?: number, statusCode?: number }
      if (status.status || status.statusCode) {
        const response = e as { data?: { errors?: Record<string, string[]> } }
        fieldErrors.value = Object.fromEntries(Object.entries(response.data?.errors || {}).map(([field, messages]) => [field, messages[0] || 'Periksa nilai ini.']))
        clear()
        error.value = apiMessage(e)
        return null
      }
      try {
        const result = await request<{ state: string, response?: SubmissionResult }>(`/idempotency-requests/${retryKey}`)
        if (result.state === 'confirmed' && result.response?.data.id) {
          clear()
          return result.response.data.id
        }
      } catch { /* The status endpoint may also be unavailable. */ }
      uncertain.value = true
      error.value = 'Status penyimpanan belum dapat dipastikan. Periksa koneksi, lalu coba lagi dengan data yang sama. Permintaan ini tidak akan membuat data ganda.'
      return null
    } finally {
      pending.value = false
    }
  }

  return { submit, pending, error, uncertain, fieldErrors, pendingPayload }
}
