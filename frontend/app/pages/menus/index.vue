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
const pending = ref(false)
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
async function load() {
  pending.value = true
  error.value = ''
  try {
    const result = await request<{ data: MenuSummary[], meta: { total: number }, summary: MenuCounts }>('/menus', {
      query: { search: search.value || undefined, status: status.value === 'all' ? undefined : status.value, sort: sort.value, page: page.value }
    })
    items.value = result.data
    summary.value = result.summary
    total.value = result.meta.total
  } catch (cause) { error.value = apiMessage(cause) } finally { pending.value = false }
}
let timer: ReturnType<typeof setTimeout>
watch([search, status, sort], () => {
  clearTimeout(timer)
  timer = setTimeout(() => { if (page.value === 1) load(); else page.value = 1 }, 220)
})
watch(page, load)
onMounted(load)
</script>

<template>
  <AppShell title="Menu & Resep" action action-to="/menus/create" action-label="Tambah Menu">
    <div class="menu-page">
      <div class="menu-heading">
        <h1>Semua menu</h1><p>{{ summary.total }} menu · {{ summary.profit }} untung · {{ summary.loss }} rugi · {{ summary.break_even }} impas · {{ summary.incomplete }} belum lengkap</p>
      </div>
      <div class="menu-list-filters">
        <UFormField label="Cari menu">
          <UInput v-model="search" placeholder="Cari menu..." variant="none" class="w-full" :ui="{ base: 'field' }" />
        </UFormField><UFormField label="Status keuntungan">
          <USelect v-model="status" :items="statusOptions" variant="none" class="w-full" :ui="{ base: 'field' }" />
        </UFormField><UFormField label="Urutan">
          <USelect v-model="sort" :items="sortOptions" variant="none" class="w-full" :ui="{ base: 'field' }" />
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
            <span :class="row.original.status === 'LOSS' ? 'menu-loss-text' : 'menu-profit-text'">{{ signedRupiah(row.original.profit) }}</span>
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
      <p v-if="!pending && !items.length" class="menu-muted">
        Tidak ada menu yang sesuai filter.
      </p>
      <UAlert v-for="item in items.filter(menu => menu.status === 'INCOMPLETE')" :key="item.id" color="warning" variant="soft" title="Biaya belum lengkap" :description="`${item.name} belum memiliki biaya ${item.missing_ingredients.join(', ')}. Modal, laba/rugi, dan margin ditampilkan sebagai — sampai sumber biaya tersedia.`" class="menu-alert menu-warning-alert" />
    </div>
  </AppShell>
</template>
