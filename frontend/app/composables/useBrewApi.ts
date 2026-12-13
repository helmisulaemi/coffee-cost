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

export interface MenuUsage {
  menu_id: number
  name: string
  quantity: string
  status: string
  cost?: string | null
}

export interface TransactionDeletion {
  allowed: boolean
  reason: 'used_in_processing' | 'active_recipe_source' | null
  message: string
}

export interface Purchase {
  id: number
  purchase_date: string
  quantity: string
  total_price: string
  unit_cost: string
  is_latest: boolean
  ingredient: { id: number, name: string, unit: string }
  previous_source?: { id: number, date: string, unit_cost: string } | null
  difference?: string | null
  difference_percent?: string | null
  menu_usages?: MenuUsage[]
  deletion?: TransactionDeletion
}

export interface Processing {
  id: number
  processing_date: string
  input_quantity: string
  output_quantity: string
  total_cost: string
  source_unit_cost: string
  output_unit_cost: string
  loss_quantity: string
  loss_percent: string
  yield_percent: string
  is_latest: boolean
  purchase: {
    id: number
    date: string
    quantity: string
    total_price: string
    ingredient: { id: number, name: string }
  }
  output_ingredient: { id: number, name: string }
  menu_usages?: MenuUsage[]
  deletion?: TransactionDeletion
}

export interface PurchasePreview {
  ingredient: { id: number, name: string, unit: string }
  previous_cost: string | null
  previous_date: string | null
  new_cost: string
  current_cost_after_save: string
  difference: string | null
  difference_percent: string | null
  will_be_latest: boolean
}

export interface ProcessingPreview {
  source: { id: number, name: string }
  output: { id: number, name: string }
  source_unit_cost: string
  total_cost: string
  output_unit_cost: string
  loss_quantity: string
  loss_percent: string
  yield_percent: string
}

export interface MenuRecipe {
  ingredient_id: number
  name: string
  unit: 'gram' | 'ml' | 'pcs'
  type: 'raw' | 'processed'
  quantity: string
  unit_cost: string | null
  subtotal: string | null
  source_type: 'purchase' | 'processing' | null
  source_id: number | null
  source_date: string | null
}

export interface MenuSummary {
  id: number
  name: string
  selling_price: string
  recipe_count: number
  recipes: MenuRecipe[]
  missing_ingredients: string[]
  cost: string | null
  profit: string | null
  margin_percent: string | null
  status: 'PROFIT' | 'LOSS' | 'BREAK_EVEN' | 'INCOMPLETE'
  status_label: string
}

export type MenuPreview = Omit<MenuSummary, 'id' | 'name'>
export interface MenuCounts { total: number, profit: number, loss: number, break_even: number, incomplete: number }
export interface DashboardOverview {
  recorded_date: string | null
  summary: { ingredients: number, menus: number, profit: number, loss: number, break_even: number, incomplete: number }
  margins: Array<{ id: number, name: string, margin_percent: string }>
  attention: Array<Pick<MenuSummary, 'id' | 'name' | 'selling_price' | 'cost' | 'profit' | 'margin_percent' | 'status' | 'status_label'>>
  latest_purchases: Array<{ id: number, purchase_date: string, quantity: string, total_price: string, unit_cost: string, ingredient: { id: number, name: string, unit: string } }>
  cost_change: { ingredient: { id: number, name: string, unit: string }, purchase_date: string, previous_unit_cost: string, current_unit_cost: string, difference: string, difference_percent: string | null } | null
}
export interface BrewUser { id: number, name: string, email: string, shop_name: string | null, theme_preference: 'light' | 'dark' | 'system' }

export function missingCostActions(recipes: MenuRecipe[]) {
  return recipes.filter(recipe => recipe.unit_cost === null).map(recipe => ({
    to: recipe.type === 'processed'
      ? `/processings/create?output_ingredient_id=${recipe.ingredient_id}`
      : `/purchases/create?ingredient_id=${recipe.ingredient_id}`,
    label: recipe.type === 'processed' ? `Catat pengolahan ${recipe.name}` : `Tambah pembelian ${recipe.name}`
  }))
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
      if ([401, 419].includes(status.status || status.statusCode || 0) && token.value) {
        token.value = null
        if (import.meta.client) await navigateTo({ path: '/session-expired', query: { redirect: window.location.pathname + window.location.search } })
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

export function signedRupiah(value: number | string | null, decimals = 2): string {
  if (value === null || value === undefined) return '—'
  return `${Number(value) < 0 ? '-' : ''}${rupiah(Math.abs(Number(value)), decimals)}`
}

export function rupiahFlexible(value: number | string | null): string {
  return rupiah(value, value !== null && Number(value) % 1 !== 0 ? 2 : 0)
}

export function formatPercent(value: number | string | null): string {
  return value === null ? '—' : `${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value))}%`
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

export function quantity(value: string | number | null, digits = 4): string {
  if (value === null || value === undefined) return '—'
  return new Intl.NumberFormat('id-ID', { maximumFractionDigits: digits }).format(Number(value))
}

export function costPerUnit(value: string | null, unit: string): string {
  if (value === null) return '—'
  return `${rupiah(value, Number(value) % 1 ? 2 : 0)}/${unit === 'gram' ? 'g' : unit}`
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
