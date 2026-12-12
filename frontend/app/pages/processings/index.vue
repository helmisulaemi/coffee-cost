<script setup lang="ts">
import type { Processing } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { request } = useBrewApi()
const items = ref<Processing[]>([])
const total = ref(0)
const page = ref(1)
const search = ref('')
const dateFrom = ref('')
const dateTo = ref('')
const mobileFiltersOpen = ref(false)
const pending = ref(false)
const error = ref('')
const columns = [
  { accessorKey: 'processing_date', header: 'TANGGAL ↓' },
  { id: 'source', header: 'BAHAN ASAL' },
  { id: 'output', header: 'BAHAN HASIL' },
  { accessorKey: 'input_quantity', header: 'BERAT AWAL' },
  { accessorKey: 'output_quantity', header: 'BERAT HASIL' },
  { id: 'loss', header: 'SUSUT' },
  { accessorKey: 'total_cost', header: 'BIAYA TOTAL' },
  { accessorKey: 'output_unit_cost', header: 'BIAYA/GRAM' },
  { id: 'actions', header: 'AKSI' }
]
const dateLabel = computed(() => dateFrom.value || dateTo.value ? `${dateFrom.value ? shortDate(dateFrom.value) : 'Awal'}–${dateTo.value ? shortDate(dateTo.value) : 'Kini'}` : 'Semua')

async function load() {
  pending.value = true
  error.value = ''
  try {
    const response = await request<{ data: Processing[], meta: { total: number } }>('/processings', {
      query: { search: search.value || undefined, date_from: dateFrom.value || undefined, date_to: dateTo.value || undefined, page: page.value }
    })
    items.value = response.data
    total.value = response.meta.total
  } catch (e) { error.value = apiMessage(e) } finally { pending.value = false }
}
let timer: ReturnType<typeof setTimeout>
watch([search, dateFrom, dateTo], () => {
  clearTimeout(timer)
  timer = setTimeout(() => { if (page.value === 1) load(); else page.value = 1 }, 250)
})
watch(page, load)
onMounted(load)
</script>

<template>
  <AppShell title="Pengolahan Bahan" action action-to="/processings/create" action-label="Catat Pengolahan">
    <div class="tx-page">
      <div class="tx-heading">
        <div><h1>Riwayat pengolahan</h1><p>{{ total }} pengolahan tercatat · urut terbaru</p></div>
      </div>
      <UButton to="/processings/create" label="Catat Pengolahan" class="app-btn tx-mobile-add" color="primary" />
      <div class="tx-filters processing">
        <UFormField label="Cari bahan asal atau hasil">
          <UInput v-model="search" variant="none" class="w-full" :ui="{ base: 'field' }" placeholder="Cari biji kopi atau bubuk kopi..." />
        </UFormField>
        <UFormField label="Rentang tanggal">
          <TransactionDateRange v-model:from="dateFrom" v-model:to="dateTo" />
        </UFormField>
      </div>
      <button class="tx-mobile-filter-summary tx-mobile-only" type="button" @click="mobileFiltersOpen = !mobileFiltersOpen">
        Tanggal: {{ dateLabel }}
      </button>
      <div v-if="mobileFiltersOpen" class="tx-mobile-filter-controls tx-mobile-only">
        <UFormField label="Rentang tanggal">
          <TransactionDateRange v-model:from="dateFrom" v-model:to="dateTo" />
        </UFormField>
      </div>
      <UAlert v-if="error" color="error" variant="soft" :description="error" class="tx-error" />
      <div class="tx-table card">
        <UTable :data="items" :columns="columns" :loading="pending" :ui="{ th: 'brew-th', td: 'brew-td' }">
          <template #processing_date-cell="{ row }">
            {{ shortDate(row.original.processing_date) }}
          </template>
          <template #source-cell="{ row }">
            <NuxtLink :to="`/ingredients/${row.original.purchase.ingredient.id}`" class="text-link">{{ row.original.purchase.ingredient.name }}</NuxtLink>
          </template>
          <template #output-cell="{ row }">
            <NuxtLink :to="`/ingredients/${row.original.output_ingredient.id}`" class="text-link">{{ row.original.output_ingredient.name }}</NuxtLink>
          </template>
          <template #input_quantity-cell="{ row }">
            {{ quantity(row.original.input_quantity) }} g
          </template>
          <template #output_quantity-cell="{ row }">
            {{ quantity(row.original.output_quantity) }} g
          </template>
          <template #loss-cell="{ row }">
            {{ quantity(row.original.loss_quantity) }} g ({{ quantity(row.original.loss_percent, 2) }}%)
          </template>
          <template #total_cost-cell="{ row }">
            {{ rupiah(row.original.total_cost) }}
          </template>
          <template #output_unit_cost-cell="{ row }">
            {{ costPerUnit(row.original.output_unit_cost, 'gram') }}
          </template>
          <template #actions-cell="{ row }">
            <NuxtLink :to="`/processings/${row.original.id}`" class="text-link">Lihat detail →</NuxtLink>
          </template>
        </UTable>
        <div class="tx-table-foot">
          <span>{{ total }} pengolahan</span><div class="pagination">
            <UPagination v-if="total > 10" v-model:page="page" :total="total" :items-per-page="10" :disabled="pending" /><span>{{ total ? (page - 1) * 10 + 1 : 0 }}–{{ Math.min(page * 10, total) }} dari {{ total }}</span>
          </div>
        </div>
      </div>
      <div class="tx-mobile-list">
        <NuxtLink v-for="item in items" :key="item.id" :to="`/processings/${item.id}`" class="tx-mobile-card">
          <div class="tx-mobile-card-head"><strong>{{ item.purchase.ingredient.name }} → {{ item.output_ingredient.name }}</strong><span>{{ item.is_latest ? 'Terkini' : 'Historis' }}</span></div>
          <p>{{ shortDate(item.processing_date) }} · susut {{ quantity(item.loss_quantity) }} gram ({{ quantity(item.loss_percent, 2) }}%)</p>
          <div class="tx-mobile-card-values"><div><small>Berat awal → hasil</small><strong>{{ quantity(item.input_quantity) }} → {{ quantity(item.output_quantity) }} g</strong></div><div><small>Biaya hasil</small><strong>{{ costPerUnit(item.output_unit_cost, 'gram') }}</strong></div></div>
        </NuxtLink>
        <UPagination v-if="total > 10" v-model:page="page" :total="total" :items-per-page="10" />
      </div>
      <p v-if="!pending && !items.length" class="tx-muted">
        Belum ada pengolahan yang sesuai filter.
      </p>
      <!-- <div class="tx-batch-note tx-desktop-only">
        <strong>Biaya hasil dicatat per batch</strong><p>Berat awal, berat hasil, dan susut menunjukkan proses ini. Tidak ada saldo stok atau sisa persediaan pada P0.</p>
      </div> -->
    </div>
  </AppShell>
</template>
