<script setup lang="ts">
import type { DashboardOverview } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { request } = useBrewApi()
const dashboard = ref<DashboardOverview | null>(null)
const loading = ref(true)
const error = ref('')
const positiveAxis = computed(() => Math.max(60, Math.ceil(Math.max(0, ...(dashboard.value?.margins.map(item => Number(item.margin_percent)) || [])) / 20) * 20))
const negativeAxis = computed(() => Math.max(8, Math.ceil(Math.abs(Math.min(0, ...(dashboard.value?.margins.map(item => Number(item.margin_percent)) || []))))))
const attentionColumns = [
  { accessorKey: 'name', header: 'MENU' }, { accessorKey: 'selling_price', header: 'HARGA JUAL' },
  { accessorKey: 'cost', header: 'MODAL' }, { accessorKey: 'profit', header: 'LABA/RUGI' },
  { accessorKey: 'margin_percent', header: 'MARGIN' }, { accessorKey: 'status', header: 'STATUS' },
  { id: 'actions', header: 'AKSI' }
]
const purchaseColumns = [
  { accessorKey: 'ingredient', header: 'BAHAN' }, { accessorKey: 'purchase_date', header: 'TANGGAL' },
  { accessorKey: 'total_price', header: 'TOTAL' }
]
async function load() {
  loading.value = true
  error.value = ''
  try { dashboard.value = (await request<{ data: DashboardOverview }>('/dashboard')).data } catch (cause) { error.value = apiMessage(cause) } finally { loading.value = false }
}
onMounted(load)
function marginWidth(value: string): string {
  const percent = Number(value)
  return `${Math.min(100, Math.abs(percent) / (percent < 0 ? negativeAxis.value : positiveAxis.value) * 100)}%`
}
function signedPercent(value: string | null): string {
  if (value === null) return '—'
  return `${Number(value) > 0 ? '+' : ''}${formatPercent(value)}`
}
</script>

<template>
  <AppShell title="Dashboard" action action-to="/purchases/create" action-label="Tambah Pembelian">
    <div class="dashboard-page">
      <header class="dashboard-heading">
        <h1>Ringkasan biaya dan keuntungan menu</h1>
        <p>{{ dashboard?.recorded_date ? `Data diperbarui ${shortDate(dashboard.recorded_date)}` : 'Belum ada transaksi tercatat' }}</p>
      </header>
      <UAlert v-if="error" color="error" variant="soft" :description="error" class="dashboard-error">
        <template #actions>
          <UButton label="Coba lagi" color="error" variant="link" @click="load" />
        </template>
      </UAlert>
      <div v-if="loading" class="dashboard-loading" aria-label="Memuat dashboard">
        <USkeleton v-for="index in 4" :key="index" class="dashboard-skeleton-stat" />
        <USkeleton class="dashboard-skeleton-panel" /><USkeleton class="dashboard-skeleton-panel" />
      </div>
      <template v-else-if="dashboard">
        <div class="dashboard-stats">
          <div class="dashboard-stat">
            <small>TOTAL BAHAN</small><strong>{{ dashboard.summary.ingredients }}</strong><span>Bahan terdaftar</span>
          </div>
          <div class="dashboard-stat">
            <small>TOTAL MENU</small><strong>{{ dashboard.summary.menus }}</strong><span>{{ dashboard.summary.break_even }} impas · {{ dashboard.summary.incomplete }} belum lengkap</span>
          </div>
          <div class="dashboard-stat">
            <small>MENU UNTUNG</small><strong>{{ dashboard.summary.profit }}</strong><span>Margin positif</span>
          </div>
          <div class="dashboard-stat">
            <small>MENU RUGI</small><strong>{{ dashboard.summary.loss }}</strong><span>Perlu ditinjau</span>
          </div>
        </div>

        <div v-if="dashboard.summary.ingredients === 0 && dashboard.summary.menus === 0" class="card dashboard-first-empty">
          <h2>Mulai catat biaya kedai</h2><p>Tambahkan bahan, lalu catat pembelian dan buat resep menu untuk melihat ringkasan keuntungan.</p>
          <UButton to="/ingredients/create" label="Tambah Bahan" color="primary" class="app-btn" />
        </div>

        <div class="dashboard-top-grid">
          <section class="card dashboard-chart">
            <h2>Perbandingan margin menu</h2>
            <p class="dashboard-chart-subtitle-full">
              {{ dashboard.margins.length }} menu lengkap · {{ dashboard.summary.incomplete }} belum lengkap tidak dihitung
            </p>
            <p class="dashboard-chart-subtitle-compact">
              {{ dashboard.margins.length }} lengkap · {{ dashboard.summary.incomplete }} belum lengkap
            </p>
            <div v-if="dashboard.margins.length" class="dashboard-chart-body" role="list" aria-label="Margin menu lengkap">
              <div v-for="item in dashboard.margins" :key="item.id" class="dashboard-margin-row" role="listitem">
                <NuxtLink :to="`/menus/${item.id}`">{{ item.name }}</NuxtLink>
                <div class="dashboard-margin-plot">
                  <div class="dashboard-negative-half">
                    <span v-if="Number(item.margin_percent) < 0" class="dashboard-negative-bar" :style="{ width: marginWidth(item.margin_percent) }" />
                  </div>
                  <div class="dashboard-positive-half">
                    <span v-if="Number(item.margin_percent) > 0" class="dashboard-positive-bar" :style="{ width: marginWidth(item.margin_percent) }" /><span v-else-if="Number(item.margin_percent) === 0" class="dashboard-zero-bar" />
                  </div>
                </div>
                <strong :class="Number(item.margin_percent) < 0 ? 'dashboard-negative' : Number(item.margin_percent) > 0 ? 'dashboard-positive' : ''">{{ formatPercent(item.margin_percent) }}</strong>
              </div>
              <div class="dashboard-axis">
                <span>Rugi</span><span>0%</span><span>Untung</span><span class="dashboard-axis-desktop">{{ positiveAxis }}%</span>
              </div>
              <div class="dashboard-desktop-ticks">
                <span>0%</span><span>{{ Math.round(positiveAxis / 3) }}%</span><span>{{ Math.round(positiveAxis * 2 / 3) }}%</span><span>{{ positiveAxis }}%</span>
              </div>
            </div>
            <div v-else class="dashboard-panel-empty">
              <p>Belum ada menu dengan biaya lengkap untuk dibandingkan.</p><UButton to="/menus" label="Lihat menu" color="primary" variant="link" />
            </div>
          </section>
          <section class="card dashboard-status">
            <h2>Status menu</h2><p>{{ dashboard.summary.menus }} menu terdaftar</p>
            <div v-if="dashboard.summary.menus" class="dashboard-status-desktop">
              <div class="dashboard-status-bar" aria-hidden="true">
                <span class="profit" :style="{ flex: dashboard.summary.profit }" /><span class="loss" :style="{ flex: dashboard.summary.loss }" /><span class="break-even" :style="{ flex: dashboard.summary.break_even }" /><span class="incomplete" :style="{ flex: dashboard.summary.incomplete }" />
              </div>
              <div class="dashboard-status-list">
                <span>Untung</span><strong>{{ dashboard.summary.profit }}</strong><span>Rugi</span><strong>{{ dashboard.summary.loss }}</strong><span>Impas</span><strong>{{ dashboard.summary.break_even }}</strong><span>Belum lengkap</span><strong>{{ dashboard.summary.incomplete }}</strong>
              </div>
            </div>
            <p v-else>
              Belum ada menu.
            </p>
            <p v-if="dashboard.summary.menus" class="dashboard-status-compact">
              {{ dashboard.summary.profit }} untung · {{ dashboard.summary.loss }} rugi · {{ dashboard.summary.break_even }} impas · {{ dashboard.summary.incomplete }} belum lengkap
            </p>
            <div v-if="dashboard.summary.menus" class="dashboard-status-tablet">
              <p>{{ dashboard.summary.profit }} Untung</p><p>{{ dashboard.summary.loss }} Rugi</p><p>{{ dashboard.summary.break_even }} Impas</p><p>{{ dashboard.summary.incomplete }} Belum Lengkap</p>
            </div>
          </section>
        </div>

        <section class="card dashboard-attention">
          <header><h2>Menu perlu perhatian</h2><p>Periksa menu rugi dan biaya bahan yang belum lengkap.</p></header>
          <UTable v-if="dashboard.attention.length" :data="dashboard.attention" :columns="attentionColumns" :ui="{ th: 'brew-th', td: 'brew-td' }" class="dashboard-attention-table">
            <template #name-cell="{ row }">
              {{ row.original.name }}
            </template>
            <template #selling_price-cell="{ row }">
              {{ rupiah(row.original.selling_price) }}
            </template>
            <template #cost-cell="{ row }">
              {{ rupiah(row.original.cost, 2) }}
            </template>
            <template #profit-cell="{ row }">
              <span :class="row.original.status === 'LOSS' ? 'dashboard-negative' : ''">{{ signedRupiah(row.original.profit) }}</span>
            </template>
            <template #margin_percent-cell="{ row }">
              <span :class="row.original.status === 'LOSS' ? 'dashboard-negative' : ''">{{ formatPercent(row.original.margin_percent) }}</span>
            </template>
            <template #status-cell="{ row }">
              <MenuStatusBadge :status="row.original.status" />
            </template>
            <template #actions-cell="{ row }">
              <NuxtLink :to="`/menus/${row.original.id}`" class="text-link">Lihat detail →</NuxtLink>
            </template>
          </UTable>
          <div v-if="dashboard.attention.length" class="dashboard-attention-tablet">
            <div class="dashboard-attention-tablet-row dashboard-attention-tablet-head">
              <span>Menu</span><span>Harga</span><span>Modal</span><span>Margin</span><span>Status</span>
            </div>
            <div v-for="item in dashboard.attention" :key="item.id" class="dashboard-attention-tablet-row" :class="item.status === 'LOSS' ? 'dashboard-negative' : 'dashboard-warning'">
              <NuxtLink :to="`/menus/${item.id}`">{{ item.name }}</NuxtLink><span>{{ rupiah(item.selling_price) }}</span><span>{{ rupiah(item.cost) }}</span><span>{{ formatPercent(item.margin_percent) }}</span><span>{{ item.status === 'LOSS' ? 'Rugi' : 'Belum Lengkap' }}</span>
            </div>
          </div>
          <div v-if="dashboard.attention.length" class="dashboard-attention-mobile">
            <NuxtLink v-for="item in dashboard.attention" :key="item.id" :to="`/menus/${item.id}`" :class="item.status === 'LOSS' ? 'dashboard-negative' : 'dashboard-warning'">{{ item.name }} · {{ item.status === 'LOSS' ? `Rugi ${rupiah(Math.abs(Number(item.profit)))}/gelas` : 'Biaya belum tersedia' }}</NuxtLink>
          </div>
          <p v-if="!dashboard.attention.length" class="dashboard-panel-empty">
            Tidak ada menu rugi atau berbiaya belum lengkap.
          </p>
        </section>

        <div class="dashboard-bottom-grid">
          <section class="card dashboard-purchases">
            <header><h2>Pembelian terbaru</h2><NuxtLink to="/purchases" class="text-link">Lihat semua →</NuxtLink></header>
            <UTable v-if="dashboard.latest_purchases.length" :data="dashboard.latest_purchases" :columns="purchaseColumns" :ui="{ th: 'brew-th', td: 'brew-td' }" class="dashboard-purchases-table">
              <template #ingredient-cell="{ row }">
                <NuxtLink :to="`/purchases/${row.original.id}`">{{ row.original.ingredient.name }} · {{ quantity(row.original.quantity) }} {{ row.original.ingredient.unit === 'gram' ? 'g' : row.original.ingredient.unit }}</NuxtLink>
              </template>
              <template #purchase_date-cell="{ row }">
                {{ shortDate(row.original.purchase_date) }}
              </template>
              <template #total_price-cell="{ row }">
                {{ rupiah(row.original.total_price) }}
              </template>
            </UTable>
            <div v-if="dashboard.latest_purchases.length" class="dashboard-purchases-tablet">
              <NuxtLink v-for="purchase in dashboard.latest_purchases.slice(0, 2)" :key="purchase.id" :to="`/purchases/${purchase.id}`" class="dashboard-purchases-tablet-row"><span>{{ shortDate(purchase.purchase_date) }}</span><span>{{ purchase.ingredient.name }}</span><span>{{ quantity(purchase.quantity) }} {{ purchase.ingredient.unit === 'gram' ? 'g' : purchase.ingredient.unit }}</span><span>{{ rupiah(purchase.total_price) }}</span><span>{{ costPerUnit(purchase.unit_cost, purchase.ingredient.unit) }}</span></NuxtLink>
              <NuxtLink v-if="dashboard.cost_change" to="/purchases" class="dashboard-purchases-tablet-change">Perubahan biaya {{ dashboard.cost_change.ingredient.name.toLowerCase() }}: {{ Number(dashboard.cost_change.difference) > 0 ? '+' : '' }}{{ signedRupiah(dashboard.cost_change.difference, Number(dashboard.cost_change.difference) % 1 ? 2 : 0) }}/{{ dashboard.cost_change.ingredient.unit }} ({{ signedPercent(dashboard.cost_change.difference_percent) }})</NuxtLink>
            </div>
            <div v-if="dashboard.latest_purchases.length" class="dashboard-purchases-mobile">
              <NuxtLink v-for="purchase in dashboard.latest_purchases" :key="purchase.id" :to="`/purchases/${purchase.id}`"><span>{{ purchase.ingredient.name }} · {{ quantity(purchase.quantity) }} {{ purchase.ingredient.unit === 'gram' ? 'g' : purchase.ingredient.unit }}</span><span>{{ shortDate(purchase.purchase_date) }}</span><strong>{{ rupiah(purchase.total_price) }}</strong></NuxtLink>
            </div>
            <p v-else class="dashboard-panel-empty">
              Belum ada pembelian tercatat.
            </p>
          </section>
          <section class="card dashboard-cost-change">
            <h2>Perubahan biaya bahan</h2>
            <template v-if="dashboard.cost_change">
              <div class="dashboard-change-head">
                <strong>{{ dashboard.cost_change.ingredient.name }}</strong><span :class="Number(dashboard.cost_change.difference) > 0 ? 'dashboard-warning' : 'dashboard-positive'">{{ signedPercent(dashboard.cost_change.difference_percent) }}</span>
              </div>
              <div class="dashboard-change-row">
                <span>Biaya sebelumnya</span><strong>{{ costPerUnit(dashboard.cost_change.previous_unit_cost, dashboard.cost_change.ingredient.unit) }}</strong>
              </div>
              <div class="dashboard-change-row">
                <span>Biaya terkini</span><strong>{{ costPerUnit(dashboard.cost_change.current_unit_cost, dashboard.cost_change.ingredient.unit) }}</strong>
              </div>
              <p>Dari pembelian {{ shortDate(dashboard.cost_change.purchase_date) }}</p>
            </template><p v-else class="dashboard-panel-empty">
              Perubahan biaya akan tampil setelah bahan memiliki dua pembelian.
            </p>
          </section>
        </div>
      </template>
    </div>
  </AppShell>
</template>
