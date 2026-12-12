export interface Ingredient {
  id: number
  name: string
  type: 'raw' | 'processed'
  unit: 'gram' | 'ml' | 'pcs'
  unit_cost: string | null
  cost_source: string | null
  cost_source_id: number | null
  cost_date: string | null
  cost_history: Array<{
    source_id: number
    source_type: 'purchase' | 'processing'
    date: string
    cost: string
    quantity: string
    total: string
    description?: string
  }>
  menu_usages: Array<{ menu_id: number, name: string, quantity: string, status: string }>
  is_referenced: boolean
}

export function useBrewApi() {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>('brewcost_token', { sameSite: 'lax' })
  const request = async <T>(path: string, options: Parameters<typeof $fetch<T>>[1] = {}) => {
    try {
      return await $fetch<T>(`${config.public.apiBase}${path}`, {
        ...options,
        headers: {
          Accept: 'application/json',
          ...(token.value ? { Authorization: `Bearer ${token.value}` } : {}),
          ...options?.headers
        }
      })
    } catch (error) {
      const status = error as { status?: number, statusCode?: number }
      if ((status.status === 401 || status.statusCode === 401) && token.value) {
        token.value = null
        if (import.meta.client) await navigateTo('/login')
      }
      throw error
    }
  }
  return { request, token }
}

export function rupiah(value: number | string | null, decimals = 0): string {
  if (value === null || value === undefined) return '—'
  return `Rp${new Intl.NumberFormat('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(Number(value))}`
}

export function shortDate(value: string | null): string {
  if (!value) return '—'
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC'
  }).format(new Date(`${value}T00:00:00Z`))
}

export function ingredientType(value: string): string {
  return value === 'processed' ? 'Bahan olahan' : 'Bahan baku'
}
export function costLabel(item: Ingredient): string {
  return item.unit_cost === null
    ? '—'
    : `${rupiah(item.unit_cost, Number(item.unit_cost) % 1 ? 2 : 0)}/${item.unit}`
}

export function apiMessage(error: unknown): string {
  const response = error as { data?: { message?: string, errors?: Record<string, string[]> } }
  return response?.data?.errors
    ? Object.values(response.data.errors)[0]?.[0] || 'Periksa kembali data yang diisi.'
    : response?.data?.message || 'Koneksi bermasalah. Periksa jaringan dan coba lagi.'
}
