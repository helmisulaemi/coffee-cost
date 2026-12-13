<script setup lang="ts">
import type { MenuCounts, MenuSummary } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { request } = useBrewApi()
const items = ref<MenuSummary[]>([])
const summary = ref<MenuCounts>({ total: 0, profit: 0, loss: 0, break_even: 0, incomplete: 0 })
const total = ref(0)
const page = ref(1)
const search = ref('')
const status = ref('all')
const sort = ref('name_asc')
const filtered = computed(() => !!search.value.trim() || status.value !== 'all' || sort.value !== 'name_asc')
const pending = ref(false)
const mobileFiltersOpen = ref(false)
const error = ref('')
const statusOptions = [
  { label: 'Semua status', value: 'all' }, { label: 'Untung', value: 'PROFIT' },
  { label: 'Rugi', value: 'LOSS' }, { label: 'Impas', value: 'BREAK_EVEN' }, { label: 'Belum Lengkap', value: 'INCOMPLETE' }
]
const sortOptions = [
  { label: 'Nama A–Z', value: 'name_asc' }, { label: 'Nama Z–A', value: 'name_desc' },
  { label: 'Margin tertinggi', value: 'margin_desc' }, { label: 'Margin terendah', value: 'margin_asc' }
]
const columns = [
  { accessorKey: 'name', header: 'MENU' }, { accessorKey: 'recipe_count', header: 'BAHAN' },
  { accessorKey: 'selling_price', header: 'HARGA JUAL' }, { accessorKey: 'cost', header: 'MODAL/GELAS' },
  { accessorKey: 'profit', header: 'LABA/RUGI' }, { accessorKey: 'margin_percent', header: 'MARGIN' },
  { accessorKey: 'status', header: 'STATUS' }, { id: 'actions', header: 'AKSI' }
]
let loadVersion = 0
async function load() {
  const version = ++loadVersion
  pending.value = true
  error.value = ''
  try {
    const result = await request<{ data: MenuSummary[], meta: { total: number }, summary: MenuCounts }>('/menus', {
      query: { search: search.value || undefined, status: status.value === 'all' ? undefined : status.value, sort: sort.value, page: page.value }
    })
    if (version === loadVersion) {
      items.value = result.data
      summary.value = result.summary
      total.value = result.meta.total
    }
  } catch (cause) { if (version === loadVersion) error.value = apiMessage(cause) } finally { if (version === loadVersion) pending.value = false }
}
let timer: ReturnType<typeof setTimeout>
watch([search, status, sort], () => {
  clearTimeout(timer)
  timer = setTimeout(() => { if (page.value === 1) load(); else page.value = 1 }, 220)
})
watch(page, load)
onMounted(load)
function resetFilters() {
  search.value = ''
  status.value = 'all'
  sort.value = 'name_asc'
}
</script>

<template>
  <AppShell title="Menu & Resep" action action-to="/menus/create" action-label="Tambah Menu">
    <div class="menu-page">
      <div class="menu-heading">
        <h1><span class="menu-list-desktop-title">Semua menu</span><span class="menu-list-mobile-title">Menu & Resep</span></h1><p><span class="menu-list-desktop-title">{{ summary.total }} menu · {{ summary.profit }} untung · {{ summary.loss }} rugi · {{ summary.break_even }} impas · {{ summary.incomplete }} belum lengkap</span><span class="menu-list-mobile-title">{{ summary.total }} menu · {{ summary.incomplete }} belum lengkap</span></p>
      </div>
      <UButton to="/menus/create" label="Tambah Menu" color="primary" class="app-btn menu-list-mobile-add" />
      <div class="menu-list-filters">
        <UFormField label="Cari menu">
          <UInput v-model="search" placeholder="Cari menu..." variant="none" class="w-full" :ui="{ base: 'field' }" />
        </UFormField><UFormField label="Status keuntungan">
          <USelect v-model="status" :items="statusOptions" variant="none" class="w-full" :ui="{ base: 'field' }" />
        </UFormField><UFormField label="Urutan">
          <USelect v-model="sort" :items="sortOptions" variant="none" class="w-full" :ui="{ base: 'field' }" />
        </UFormField>
      </div>
      <UButton class="menu-list-mobile-filter" color="neutral" variant="outline" :aria-expanded="mobileFiltersOpen" @click="mobileFiltersOpen = !mobileFiltersOpen">
        Status: {{ statusOptions.find(option => option.value === status)?.label.replace('Semua status', 'Semua') }} <span>Urut: {{ sortOptions.find(option => option.value === sort)?.label }}</span>
      </UButton>
      <div v-if="mobileFiltersOpen" class="menu-list-mobile-filter-fields card">
        <UFormField label="Status keuntungan">
          <USelect v-model="status" :items="statusOptions" class="w-full" />
        </UFormField>
        <UFormField label="Urutan">
          <USelect v-model="sort" :items="sortOptions" class="w-full" />
        </UFormField>
      </div>
      <UAlert v-if="error" color="error" variant="soft" :description="error" class="menu-alert" />
      <div class="card menu-table">
        <UTable :data="items" :columns="columns" :loading="pending" :ui="{ th: 'brew-th', td: 'brew-td' }">
          <template #name-cell="{ row }">
            <NuxtLink :to="`/menus/${row.original.id}`" class="text-link">{{ row.original.name }}</NuxtLink>
          </template>
          <template #selling_price-cell="{ row }">
            {{ rupiah(row.original.selling_price) }}
          </template>
          <template #cost-cell="{ row }">
            {{ rupiah(row.original.cost, 2) }}
          </template>
          <template #profit-cell="{ row }">
            <span :class="row.original.status === 'LOSS' ? 'menu-loss-text' : row.original.status === 'INCOMPLETE' ? 'menu-warning-text' : 'menu-profit-text'">{{ signedRupiah(row.original.profit) }}</span>
          </template>
          <template #margin_percent-cell="{ row }">
            {{ formatPercent(row.original.margin_percent) }}
          </template>
          <template #status-cell="{ row }">
            <MenuStatusBadge :status="row.original.status" />
          </template>
          <template #actions-cell="{ row }">
            <NuxtLink :to="`/menus/${row.original.id}`" class="text-link">Lihat detail →</NuxtLink>
          </template>
        </UTable><div class="menu-table-foot">
          <span>{{ total }} menu</span><div><UPagination v-if="total > 10" v-model:page="page" :total="total" :items-per-page="10" />{{ total ? (page - 1) * 10 + 1 : 0 }}–{{ Math.min(page * 10, total) }} dari {{ total }}</div>
        </div>
      </div>
      <div class="menu-list-mobile-cards">
        <NuxtLink v-for="item in items" :key="item.id" :to="`/menus/${item.id}`" class="card menu-list-mobile-card">
          <div class="menu-list-mobile-card-head"><strong>{{ item.name }}</strong><span :class="item.status === 'LOSS' ? 'menu-loss-text' : item.status === 'INCOMPLETE' ? 'menu-warning-text' : ''">{{ item.status_label }}</span></div>
          <p>{{ item.recipe_count }} bahan · {{ item.status === 'INCOMPLETE' ? 'biaya belum tersedia' : `${Number(item.profit) < 0 ? 'rugi' : 'laba'} ${rupiahFlexible(Math.abs(Number(item.profit)))} · ${formatPercent(item.margin_percent)}` }}</p>
          <div class="menu-list-mobile-card-facts"><div><small>Harga jual</small><strong>{{ rupiah(item.selling_price) }}</strong></div><div><small>Modal / gelas</small><strong>{{ rupiahFlexible(item.cost) }}</strong></div></div>
        </NuxtLink>
        <UPagination v-if="total > 10" v-model:page="page" :total="total" :items-per-page="10" />
      </div>
      <div v-if="!pending && !error && !items.length" class="menu-empty-state">
        <p>{{ filtered ? 'Tidak ada menu yang sesuai filter.' : 'Belum ada menu. Tambahkan menu pertama untuk mulai menghitung biaya dan laba.' }}</p>
        <UButton v-if="filtered" label="Reset filter" color="neutral" variant="outline" @click="resetFilters" />
        <UButton v-else to="/menus/create" label="Tambah Menu" color="primary" />
      </div>
      <div v-for="item in items.filter(menu => menu.status === 'INCOMPLETE')" :key="item.id">
        <UAlert color="warning" variant="soft" title="Biaya belum lengkap" :description="`${item.name} belum memiliki biaya ${item.missing_ingredients.join(', ')}. Modal, laba/rugi, dan margin ditampilkan sebagai — sampai sumber biaya tersedia.`" class="menu-alert menu-warning-alert" />
        <div class="menu-repair-links">
          <UButton v-for="action in missingCostActions(item.recipes)" :key="action.to" :to="action.to" :label="action.label" color="warning" variant="link" />
        </div>
      </div>
    </div>
  </AppShell>
</template>
