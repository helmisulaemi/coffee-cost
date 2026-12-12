<script setup lang="ts">
import type { Purchase } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { request } = useBrewApi()
const items = ref<Purchase[]>([])
const ingredients = ref<Array<{ id: number, name: string, unit: string }>>([])
const total = ref(0)
const totalSpend = ref('0')
const page = ref(1)
const search = ref('')
const ingredientId = ref('all')
const dateFrom = ref('')
const dateTo = ref('')
const sort = ref('newest')
const pending = ref(false)
const error = ref('')
const mobileFiltersOpen = ref(false)
const columns = [
  { accessorKey: 'purchase_date', header: 'TANGGAL ↓' },
  { id: 'ingredient', header: 'BAHAN' },
  { accessorKey: 'quantity', header: 'JUMLAH' },
  { accessorKey: 'total_price', header: 'TOTAL HARGA' },
  { accessorKey: 'unit_cost', header: 'BIAYA/SATUAN' },
  { id: 'source', header: 'SUMBER BIAYA' },
  { id: 'actions', header: 'AKSI' }
]
const ingredientOptions = computed(() => [
  { label: 'Semua bahan', value: 'all' },
  ...ingredients.value.map(item => ({ label: item.name, value: String(item.id) }))
])
const sortOptions = [{ label: 'Terbaru', value: 'newest' }, { label: 'Terlama', value: 'oldest' }]
const dateLabel = computed(() => dateFrom.value || dateTo.value ? `${dateFrom.value ? shortDate(dateFrom.value) : 'Awal'}–${dateTo.value ? shortDate(dateTo.value) : 'Kini'}` : 'Semua')

async function load() {
  pending.value = true
  error.value = ''
  try {
    const response = await request<{ data: Purchase[], meta: { total: number }, summary: { total_spend: string } }>('/purchases', {
      query: { search: search.value || undefined, ingredient_id: ingredientId.value === 'all' ? undefined : ingredientId.value, date_from: dateFrom.value || undefined, date_to: dateTo.value || undefined, sort: sort.value, page: page.value }
    })
    items.value = response.data
    total.value = response.meta.total
    totalSpend.value = response.summary.total_spend
  } catch (e) {
    error.value = apiMessage(e)
  } finally {
    pending.value = false
  }
}
let timer: ReturnType<typeof setTimeout>
watch([search, ingredientId, dateFrom, dateTo, sort], () => {
  clearTimeout(timer)
  timer = setTimeout(() => { if (page.value === 1) load(); else page.value = 1 }, 250)
})
watch(page, load)
onMounted(async () => {
  try { ingredients.value = (await request<{ data: typeof ingredients.value }>('/purchases/options')).data } catch { /* List remains available. */ }
  await load()
})
</script>

<template>
  <AppShell title="Pembelian Bahan" action action-to="/purchases/create" action-label="Tambah Pembelian">
    <div class="tx-page">
      <div class="tx-heading">
        <div><h1>Riwayat pembelian</h1><p>{{ total }} pembelian tercatat · urut {{ sort === 'newest' ? 'terbaru' : 'terlama' }}</p></div>
        <p class="tx-total">
          Total pembelian pada rentang ini: {{ rupiah(totalSpend) }}
        </p>
      </div>
      <UButton to="/purchases/create" label="Tambah Pembelian" class="app-btn tx-mobile-add" color="primary" />
      <div class="tx-filters">
        <UFormField label="Cari bahan">
          <UInput v-model="search" variant="none" class="w-full" :ui="{ base: 'field' }" placeholder="Cari bahan..." />
        </UFormField>
        <UFormField label="Bahan">
          <USelect v-model="ingredientId" variant="none" class="w-full" :ui="{ base: 'field' }" :items="ingredientOptions" />
        </UFormField>
        <UFormField label="Rentang tanggal">
          <TransactionDateRange v-model:from="dateFrom" v-model:to="dateTo" />
        </UFormField>
        <UFormField label="Urutan">
          <USelect v-model="sort" variant="none" class="w-full" :ui="{ base: 'field' }" :items="sortOptions" />
        </UFormField>
      </div>
      <button class="tx-mobile-filter-summary tx-mobile-only" type="button" @click="mobileFiltersOpen = !mobileFiltersOpen">
        Bahan: {{ ingredientOptions.find(item => item.value === ingredientId)?.label || 'Semua' }} <span>Tanggal: {{ dateLabel }}</span>
      </button>
      <div v-if="mobileFiltersOpen" class="tx-mobile-filter-controls tx-mobile-only">
        <UFormField label="Bahan">
          <USelect v-model="ingredientId" :items="ingredientOptions" class="w-full" />
        </UFormField>
        <UFormField label="Rentang tanggal">
          <TransactionDateRange v-model:from="dateFrom" v-model:to="dateTo" />
        </UFormField>
        <UFormField label="Urutan">
          <USelect v-model="sort" :items="sortOptions" class="w-full" />
        </UFormField>
      </div>
      <UAlert v-if="error" color="error" variant="soft" :description="error" class="tx-error" />
      <div class="tx-table card">
        <UTable :data="items" :columns="columns" :loading="pending" :ui="{ th: 'brew-th', td: 'brew-td' }">
          <template #purchase_date-cell="{ row }">
            {{ shortDate(row.original.purchase_date) }}
          </template>
          <template #ingredient-cell="{ row }">
            <NuxtLink :to="`/ingredients/${row.original.ingredient.id}`" class="text-link">{{ row.original.ingredient.name }}</NuxtLink>
          </template>
          <template #quantity-cell="{ row }">
            {{ quantity(row.original.quantity) }} {{ row.original.ingredient.unit === 'gram' ? 'g' : row.original.ingredient.unit }}
          </template>
          <template #total_price-cell="{ row }">
            {{ rupiah(row.original.total_price) }}
          </template>
          <template #unit_cost-cell="{ row }">
            {{ costPerUnit(row.original.unit_cost, row.original.ingredient.unit) }}
          </template>
          <template #source-cell="{ row }">
            <UBadge :color="row.original.is_latest ? 'success' : 'neutral'" variant="soft" :label="row.original.is_latest ? 'Terkini' : 'Historis'" />
          </template>
          <template #actions-cell="{ row }">
            <NuxtLink :to="`/purchases/${row.original.id}`" class="text-link">Lihat detail →</NuxtLink>
          </template>
        </UTable>
        <div class="tx-table-foot">
          <span>{{ total }} pembelian</span><div class="pagination">
            <UPagination v-if="total > 10" v-model:page="page" :total="total" :items-per-page="10" :disabled="pending" /><span>{{ total ? (page - 1) * 10 + 1 : 0 }}–{{ Math.min(page * 10, total) }} dari {{ total }}</span>
          </div>
        </div>
      </div>
      <div class="tx-mobile-list">
        <NuxtLink v-for="item in items" :key="item.id" :to="`/purchases/${item.id}`" class="tx-mobile-card">
          <div class="tx-mobile-card-head"><strong>{{ item.ingredient.name }}</strong><span>{{ item.is_latest ? 'Terkini' : 'Historis' }}</span></div>
          <p>{{ shortDate(item.purchase_date) }} · {{ quantity(item.quantity) }} {{ item.ingredient.unit === 'gram' ? 'g' : item.ingredient.unit }}</p>
          <div class="tx-mobile-card-values"><div><small>Total harga</small><strong>{{ rupiah(item.total_price) }}</strong></div><div><small>Biaya satuan</small><strong>{{ costPerUnit(item.unit_cost, item.ingredient.unit) }}</strong></div></div>
        </NuxtLink>
        <UPagination v-if="total > 10" v-model:page="page" :total="total" :items-per-page="10" />
      </div>
      <p v-if="!pending && !items.length" class="tx-muted">
        Belum ada pembelian yang sesuai filter.
      </p>
      <p class="tx-note tx-desktop-only">
        Riwayat pembelian tidak dapat diedit atau dihapus. Alur koreksi belum tersedia.
      </p>
    </div>
  </AppShell>
</template>
