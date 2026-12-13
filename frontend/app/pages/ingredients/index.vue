<script setup lang="ts">
import type { Ingredient } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { request } = useBrewApi()
const items = ref<Ingredient[]>([])
const total = ref(0)
const page = ref(1)
const pageSize = 10
const search = ref('')
const type = ref('all')
const unit = ref('all')
const cost = ref('all')
const pending = ref(false)
const error = ref('')
const deleting = ref<Ingredient | null>(null)
const deletePending = ref(false)
const deleteKey = ref('')
const mobileFiltersOpen = ref(false)
const typeOptions = [{ label: 'Semua jenis', value: 'all' }, { label: 'Bahan baku', value: 'raw' }, { label: 'Bahan olahan', value: 'processed' }]
const unitOptions = [{ label: 'Semua satuan', value: 'all' }, { label: 'gram', value: 'gram' }, { label: 'ml', value: 'ml' }, { label: 'pcs', value: 'pcs' }]
const costOptions = [{ label: 'Semua status', value: 'all' }, { label: 'Tersedia', value: 'available' }, { label: 'Belum tersedia', value: 'missing' }]
const columns = [
  { accessorKey: 'name', header: 'NAMA' },
  { accessorKey: 'type', header: 'JENIS' },
  { accessorKey: 'unit', header: 'SATUAN' },
  { accessorKey: 'unit_cost', header: 'BIAYA SATUAN' },
  { accessorKey: 'cost_source', header: 'SUMBER BIAYA TERBARU' },
  { id: 'status', header: 'STATUS BIAYA' },
  { id: 'actions', header: 'AKSI' }
]
const activeFilters = computed(() => !!search.value || type.value !== 'all' || unit.value !== 'all' || cost.value !== 'all')
const mobileItems = computed(() =>
  [...items.value].sort((a, b) => {
    const order = [
      'Bubuk kopi',
      'Susu',
      'Bubuk matcha',
      'Air',
      'Biji kopi',
      'Gula',
      'Gelas plastik',
      'Sirup karamel'
    ]
    return (
      (order.indexOf(a.name) < 0 ? 999 : order.indexOf(a.name))
      - (order.indexOf(b.name) < 0 ? 999 : order.indexOf(b.name))
    )
  })
)
async function load() {
  pending.value = true
  error.value = ''
  try {
    const result = await request<{ data: Ingredient[], meta: { total: number } }>('/ingredients', {
      query: {
        search: search.value || undefined,
        type: type.value === 'all' ? undefined : type.value,
        unit: unit.value === 'all' ? undefined : unit.value,
        cost: cost.value === 'all' ? undefined : cost.value,
        page: page.value
      }
    })
    items.value = result.data
    total.value = result.meta.total
  } catch (e) {
    error.value = apiMessage(e)
  } finally {
    pending.value = false
  }
}
let timer: ReturnType<typeof setTimeout>
watch([search, type, unit, cost], () => {
  clearTimeout(timer)
  timer = setTimeout(() => {
    if (page.value === 1) load()
    else page.value = 1
  }, 220)
})
watch(page, () => {
  clearTimeout(timer)
  load()
})
onMounted(load)
function reset() {
  search.value = ''
  type.value = 'all'
  unit.value = 'all'
  cost.value = 'all'
}
function openDelete(item: Ingredient) {
  deleting.value = item
  deleteKey.value = crypto.randomUUID()
}
function onDeleteOpenChange(open: boolean) {
  if (!open) deleting.value = null
}
async function remove() {
  if (!deleting.value) return
  deletePending.value = true
  error.value = ''
  try {
    await request(`/ingredients/${deleting.value.id}`, { method: 'DELETE', headers: { 'Idempotency-Key': deleteKey.value } })
    deleting.value = null
    if (items.value.length === 1 && page.value > 1) page.value -= 1
    else await load()
  } catch (e) {
    const status = e as { status?: number, statusCode?: number }
    if (status.status || status.statusCode) {
      error.value = apiMessage(e)
      deleting.value = null
    } else {
      try {
        const result = await request<{ state: string, status_code?: number }>(`/idempotency-requests/${deleteKey.value}`)
        if (result.state === 'confirmed' && result.status_code === 204) {
          deleting.value = null
          await load()
          return
        }
      } catch { /* The connection may still be unavailable. */ }
      error.value = 'Status penghapusan belum dapat dipastikan. Periksa koneksi, lalu coba lagi dengan permintaan yang sama.'
    }
  } finally {
    deletePending.value = false
  }
}
</script>

<template>
  <AppShell title="Data Bahan" action>
    <section class="list-heading">
      <div>
        <h1 class="page-title">
          <span class="desktop-copy">Semua bahan</span><span class="tablet-copy">Data Bahan</span><span class="mobile-copy">Data Bahan</span>
        </h1>
        <p class="page-subtitle desktop-copy">
          Biaya satuan mengikuti pembelian atau pengolahan terbaru.
        </p>
        <p class="page-subtitle tablet-copy">
          {{ total }} bahan · biaya satuan dari sumber terbaru
        </p>
        <p class="page-subtitle mobile-copy">
          {{ total }} bahan · biaya dari sumber terbaru
        </p>
      </div>
      <UButton to="/ingredients/create" color="primary" class="app-btn mobile-add" label="Tambah Bahan" />
      <UButton to="/ingredients/create" color="primary" class="app-btn tablet-add" label="Tambah Bahan" />
    </section>
    <div class="filters">
      <div class="search-filter">
        <label class="field-label" for="search">Cari bahan</label><UInput id="search" v-model="search" variant="none" class="w-full" :ui="{ base: 'field' }" placeholder="Cari bahan..." />
      </div>
      <div>
        <label class="field-label" for="type">Jenis</label><USelect id="type" v-model="type" variant="none" :items="typeOptions" class="w-full" :ui="{ base: 'field' }" />
      </div>
      <div>
        <label class="field-label" for="unit">Satuan</label><USelect id="unit" v-model="unit" variant="none" :items="unitOptions" class="w-full" :ui="{ base: 'field' }" />
      </div>
      <div>
        <label class="field-label" for="cost">Status biaya</label><USelect id="cost" v-model="cost" variant="none" :items="costOptions" class="w-full" :ui="{ base: 'field' }" />
      </div>
    </div>
    <UButton class="tablet-filter-summary" color="neutral" variant="outline" :aria-expanded="mobileFiltersOpen" @click="mobileFiltersOpen = !mobileFiltersOpen">
      Jenis: {{ type === 'all' ? 'Semua' : ingredientType(type) }} <span>Status: {{ cost === 'all' ? 'Semua' : cost === 'missing' ? 'Belum ada' : 'Tersedia' }}</span>
    </UButton>
    <div v-if="mobileFiltersOpen" class="tablet-filter-panel card">
      <UFormField label="Jenis">
        <USelect v-model="type" :items="typeOptions" class="w-full" />
      </UFormField><UFormField label="Satuan">
        <USelect v-model="unit" :items="unitOptions" class="w-full" />
      </UFormField><UFormField label="Status biaya">
        <USelect v-model="cost" :items="costOptions" class="w-full" />
      </UFormField>
    </div>
    <UButton v-if="activeFilters" color="primary" variant="link" class="reset text-link" label="Reset filter" @click="reset" />
    <div v-if="error" class="alert error list-error" role="alert">
      {{ error }} <UButton color="primary" variant="link" class="text-link" label="Coba lagi" @click="load" />
    </div>
    <div class="table-card card desktop-table">
      <UTable :data="items" :columns="columns" :loading="pending" :ui="{ th: 'brew-th', td: 'brew-td' }">
        <template #name-cell="{ row }">
          <NuxtLink :to="`/ingredients/${row.original.id}`" class="text-link">{{ row.original.name }}</NuxtLink>
        </template>
        <template #type-cell="{ row }">
          {{ ingredientType(row.original.type) }}
        </template>
        <template #unit_cost-cell="{ row }">
          <span class="numeric-value">{{ costLabel(row.original) }}</span>
        </template>
        <template #cost_source-cell="{ row }">
          <span class="muted">{{ row.original.cost_source ? `${row.original.cost_source} · ${shortDate(row.original.cost_date)}` : 'Belum ada sumber biaya' }}</span>
        </template>
        <template #status-cell="{ row }">
          <UBadge :color="row.original.unit_cost === null ? 'warning' : 'success'" variant="soft" :label="row.original.unit_cost === null ? 'Belum tersedia' : 'Tersedia'" />
        </template>
        <template #actions-cell="{ row }">
          <UDropdownMenu
            :items="[
              { label: 'Detail', to: `/ingredients/${row.original.id}` },
              { label: 'Edit', to: `/ingredients/${row.original.id}/edit` },
              { label: 'Hapus', color: 'error', disabled: row.original.is_referenced, onSelect: () => openDelete(row.original) }
            ]"
          >
            <UButton color="neutral" variant="ghost" icon="i-lucide-ellipsis" :aria-label="`Aksi ${row.original.name}`" />
          </UDropdownMenu>
        </template>
        <template #empty>
          {{ activeFilters ? 'Tidak ada bahan yang sesuai pencarian.' : 'Belum ada bahan. Tambah bahan pertama Anda.' }}
        </template>
      </UTable>
      <div class="table-foot">
        <span>{{ total }} bahan</span>
        <div class="foot-nav" :class="{ 'single-page': total <= pageSize }">
          <UPagination
            v-if="total > pageSize"
            v-model:page="page"
            :total="total"
            :items-per-page="pageSize"
            :show-controls="false"
            :disabled="pending"
            :ui="{ item: 'hidden', ellipsis: 'hidden' }"
          >
            <template #prev>
              <UButton color="primary" variant="link" class="page-btn" label="Sebelumnya" aria-label="Halaman sebelumnya" :disabled="page <= 1 || pending" />
            </template>
            <template #next>
              <UButton color="primary" variant="link" class="page-btn" label="Berikutnya" aria-label="Halaman berikutnya" :disabled="page * pageSize >= total || pending" />
            </template>
          </UPagination>
          <span class="foot-range">{{ total ? (page - 1) * pageSize + 1 : 0 }}–{{ Math.min(page * pageSize, total) }} dari {{ total }}</span>
        </div>
      </div>
    </div>
    <div class="card tablet-ingredient-list">
      <div class="tablet-ingredient-head">
        <span>Bahan</span><span>Biaya satuan</span><span>Sumber biaya</span><span>Status</span>
      </div>
      <NuxtLink v-for="item in items" :key="item.id" :to="`/ingredients/${item.id}`" class="tablet-ingredient-row"><div><strong>{{ item.name }}</strong><small>{{ item.type === 'raw' ? 'Baku' : 'Olahan' }} · {{ item.unit }}</small></div><strong>{{ costLabel(item) }}</strong><span>{{ item.cost_source ? `${item.cost_source} ${shortDate(item.cost_date)}` : 'Belum ada sumber' }}</span><span :class="item.unit_cost === null ? 'menu-warning-text' : 'menu-profit-text'">{{ item.unit_cost === null ? 'Belum ada' : 'Tersedia' }}</span></NuxtLink>
      <p v-if="!pending && !items.length">
        {{ activeFilters ? 'Tidak ada bahan yang sesuai filter.' : 'Belum ada bahan.' }}
      </p>
      <UPagination v-if="total > pageSize" v-model:page="page" :total="total" :items-per-page="pageSize" />
    </div>
    <div class="mobile-list">
      <UButton
        class="mobile-filters"
        color="neutral"
        variant="ghost"
        aria-label="Atur filter bahan"
        :aria-expanded="mobileFiltersOpen"
        @click="mobileFiltersOpen = !mobileFiltersOpen"
      >
        <span>Jenis: {{ type !== 'all' ? ingredientType(type) : 'Semua' }}</span><span>Satuan: {{ unit === 'all' ? 'Semua' : unit }}</span><span>Status biaya</span>
      </UButton>
      <div v-if="mobileFiltersOpen" class="mobile-filter-panel card">
        <label class="field-label" for="mobile-type">Jenis</label><USelect id="mobile-type" v-model="type" variant="none" :items="typeOptions" class="w-full" :ui="{ base: 'field' }" />
        <label class="field-label" for="mobile-unit">Satuan</label><USelect id="mobile-unit" v-model="unit" variant="none" :items="unitOptions" class="w-full" :ui="{ base: 'field' }" />
        <label class="field-label" for="mobile-cost">Status biaya</label><USelect id="mobile-cost" v-model="cost" variant="none" :items="costOptions" class="w-full" :ui="{ base: 'field' }" />
        <UButton class="app-btn" color="primary" label="Terapkan" @click="mobileFiltersOpen = false" />
      </div>
      <p v-if="pending && !items.length" class="hint">
        Memuat bahan...
      </p>
      <article v-for="item in mobileItems" :key="item.id" class="mobile-card card">
        <div class="mobile-card-top">
          <NuxtLink :to="`/ingredients/${item.id}`">{{ item.name }}</NuxtLink><span>{{
            item.unit_cost === null ? 'Belum ada' : 'Tersedia'
          }}</span>
        </div>
        <p class="hint">
          {{ item.type === 'raw' ? 'Baku' : 'Olahan' }} · {{ item.unit }} ·
          {{
            item.cost_source
              ? `${item.cost_source} ${shortDate(item.cost_date)}`
              : 'belum ada pembelian'
          }}
        </p>
        <div class="mobile-meta">
          <div>
            <small>Biaya satuan</small><strong>{{ costLabel(item).replace(`/${item.unit}`, '')
            }}<template v-if="item.unit_cost !== null"> / {{ item.unit }}</template></strong>
          </div>
          <div>
            <small>Sumber biaya</small><strong>{{ item.cost_date ? shortDate(item.cost_date) : 'Belum tersedia' }}</strong>
          </div>
        </div>
      </article>
      <UPagination v-if="total > pageSize" v-model:page="page" class="mobile-pagination" :total="total" :items-per-page="pageSize" :disabled="pending" />
      <p v-if="!pending && !items.length" class="hint">
        Tidak ada bahan yang sesuai pencarian.
      </p>
    </div>
    <UModal :open="!!deleting" :title="`Hapus ${deleting?.name || 'bahan'}?`" description="Bahan ini akan dihapus secara permanen." @update:open="onDeleteOpenChange">
      <template #footer>
        <UButton color="neutral" variant="outline" label="Batal" @click="deleting = null" />
        <UButton color="error" :loading="deletePending" :disabled="deletePending" label="Hapus Bahan" @click="remove" />
      </template>
    </UModal>
  </AppShell>
</template>

<style scoped>
.tablet-copy, .tablet-add, .tablet-filter-summary, .tablet-filter-panel, .tablet-ingredient-list { display: none; }
.mobile-copy {
  display: none;
}
.list-heading {
  display: flex;
  justify-content: space-between;
  align-items: start;
  margin: 0 0 15px;
}
.mobile-add {
  display: none;
}
.filters {
  display: grid;
  grid-template-columns: minmax(240px, 320px) 180px 180px 190px;
  gap: 24px;
  align-items: end;
  margin-bottom: 14px;
}
.filters .field-label {
  font-size: 12px;
  font-weight: 400;
}
.reset {
  font-size: 12px;
  border: 0;
  background: none;
  margin: -4px 0 8px;
}
.list-error {
  margin: 12px 0;
}
.table-card {
  overflow: visible;
}
.table-card table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  font-size: 13px;
}
.table-card th {
  text-align: left;
  color: var(--muted);
  font-weight: 500;
  font-size: 11px;
  height: 55px;
  padding: 0 19px;
}
.table-card td {
  height: 64px;
  padding: 0 19px;
  color: var(--body);
  border-top: 1px solid var(--border);
  white-space: nowrap;
}
.table-card th:nth-child(1) {
  width: 17%;
}
.table-card th:nth-child(2) {
  width: 12%;
}
.table-card th:nth-child(3) {
  width: 10%;
}
.table-card th:nth-child(4) {
  width: 15%;
}
.table-card th:nth-child(5) {
  width: 23%;
}
.table-card th:nth-child(6) {
  width: 13%;
}
.table-card th:nth-child(7) {
  width: 6%;
}
.table-card .numeric {
  text-align: right;
}
.table-card .muted {
  color: var(--muted);
}
.action-cell {
  position: relative;
  text-align: center;
}
.action-menu {
  position: absolute;
  right: 24px;
  top: 45px;
  z-index: 3;
  min-width: 130px;
  display: flex;
  flex-direction: column;
  padding: 5px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  box-shadow: 0 8px 24px #0002;
  text-align: left;
}
.action-menu > * {
  font-size: 13px;
  text-align: left;
  border: 0;
  background: none;
  padding: 8px;
  border-radius: 4px;
}
.action-menu > *:hover {
  background: var(--accent);
}
.action-menu > *:disabled {
  color: var(--muted);
  cursor: not-allowed;
}
.table-foot {
  height: 56px;
  border-top: 1px solid var(--border);
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 19px;
  color: var(--muted);
  font-size: 12px;
}
.foot-nav {
  position: relative;
}
.foot-nav :deep([data-slot='list']) {
  gap: 112px;
}
.foot-range {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  white-space: nowrap;
  pointer-events: none;
}
.single-page .foot-range {
  position: static;
  transform: none;
}
.page-btn {
  border: 0;
  background: none;
  color: var(--brand-dark);
  font-size: 12px;
}
.empty-row {
  text-align: center !important;
  color: var(--muted) !important;
}
.mobile-list {
  display: none;
}
.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 50;
  background: #0006;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}
.dialog {
  width: 400px;
  padding: 24px;
}
.dialog h2 {
  font-size: 18px;
  margin: 0;
}
.dialog p {
  font-size: 13px;
  color: var(--muted);
  margin: 10px 0 24px;
}
.dialog > div {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}
.danger {
  background: #dc2626;
}
.danger:hover {
  background: #b91c1c;
}
@media (max-width: 1100px) {
  .filters {
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 12px;
  }
  .table-card {
    overflow-x: auto;
  }
  .table-card table {
    min-width: 900px;
  }
}
@media (max-width: 700px) {
  .list-heading {
    display: block;
    margin-bottom: 16px;
  }
  .list-heading .page-title {
    margin: 0 0 2px;
  }
  .mobile-add {
    display: flex;
    width: 100%;
    margin-top: 16px;
  }
  .filters {
    display: block;
  }
  .filters > div:not(.search-filter) {
    display: none;
  }
  .filters .field-label {
    font-size: 14px;
    font-weight: 500;
  }
  .filters .field {
    height: 44px;
  }
  .desktop-table {
    display: none;
  }
  .mobile-list {
    display: block;
  }
  .mobile-count {
    display: none;
  }
  .mobile-filters {
    display: flex;
    gap: 14px;
    overflow-x: auto;
    white-space: nowrap;
    border: 1px solid var(--border);
    border-radius: 6px;
    background: var(--soft);
    padding: 13px;
    margin: 19px 0 16px;
    font-size: 12px;
    color: var(--body);
  }
  .mobile-card {
    padding: 16px;
    margin-bottom: 12px;
    min-height: 132px;
  }
  .mobile-pagination {
    justify-content: center;
    margin: 20px 0 32px;
  }
  .mobile-card-top {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    align-items: center;
  }
  .mobile-card-top a {
    font-weight: 600;
    font-size: 16px;
  }
  .mobile-card-top span {
    font-size: 12px;
    color: var(--muted);
  }
  .mobile-card p {
    margin: 6px 0 10px;
  }
  .mobile-meta {
    display: flex;
    justify-content: space-between;
    gap: 10px;
  }
  .mobile-meta > div:last-child {
    text-align: right;
  }
  .mobile-meta small {
    display: block;
    font-size: 12px;
    color: var(--muted);
    margin-bottom: 3px;
  }
  .mobile-meta strong {
    font-size: 14px;
    white-space: nowrap;
  }
  .mobile-card-actions {
    display: flex;
    gap: 20px;
    font-size: 12px;
    margin-top: 10px;
  }
  .mobile-card-actions button {
    border: 0;
    background: none;
    padding: 0;
  }
  .reset {
    margin-top: -6px;
  }
}
@media (max-width: 700px) {
  .desktop-copy {
    display: none;
  }
  .mobile-copy {
    display: block;
  }
  .list-heading {
    margin-bottom: 0;
  }
  .mobile-filters {
    width: 100%;
    text-align: left;
  }
  .mobile-filter-panel {
    padding: 16px;
    margin: -8px 0 16px;
  }
  .mobile-filter-panel .field-label {
    margin-top: 12px;
  }
  .mobile-filter-panel .app-btn {
    width: 100%;
    margin-top: 16px;
  }
}
@media (min-width: 701px) and (max-width: 980px) {
  .list-heading { margin-bottom: 30px; }
  .list-heading .desktop-copy { display: none; }
  .tablet-copy { display: block; }
  .list-heading .page-title { font-size: 20px; font-weight: 600; }
  .tablet-add { display: flex; min-width: 160px; }
  .filters { display: inline-grid; grid-template-columns: 1fr; width: 56%; margin: 0 1.5% 20px 0; vertical-align: top; }
  .filters > div:not(.search-filter) { display: none; }
  .filters .search-filter > label { display: none; }
  .filters .field { height: 44px; }
  .tablet-filter-summary { display: inline-flex; justify-content: space-between; width: 42%; min-height: 44px; margin: 0 0 20px; vertical-align: top; font-size: 12px; }
  .tablet-filter-panel { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; padding: 14px; margin-bottom: 16px; }
  .desktop-table { display: none; }
  .tablet-ingredient-list { display: block; padding: 0 15px; }
  .tablet-ingredient-head, .tablet-ingredient-row { display: grid; grid-template-columns: minmax(0,1.3fr) minmax(0,1fr) minmax(0,1fr) minmax(0,.65fr); gap: 12px; align-items: center; }
  .tablet-ingredient-head { min-height: 52px; border-bottom: 1px solid var(--border); color: var(--muted); font-size: 12px; }
  .tablet-ingredient-row { min-height: 91px; border-bottom: 1px solid var(--border); font-size: 12px; }
  .tablet-ingredient-row:last-of-type { border-bottom: 0; }
  .tablet-ingredient-row strong { font-size: 13px; font-weight: 600; }
  .tablet-ingredient-row small { display: block; color: var(--muted); font-size: 12px; margin-top: 8px; }
  .tablet-ingredient-row > span:nth-last-child(2) { color: var(--muted); }
  .tablet-ingredient-list > p { color: var(--muted); padding: 18px 0; }
}
</style>
