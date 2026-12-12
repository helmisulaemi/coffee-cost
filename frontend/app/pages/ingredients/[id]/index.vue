<script setup lang="ts">
import type { Ingredient } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const route = useRoute()
const { request } = useBrewApi()
const item = ref<Ingredient | null>(null)
const historyColumns = [
  { accessorKey: 'date', header: 'TANGGAL' },
  { accessorKey: 'quantity', header: 'JUMLAH' },
  { accessorKey: 'total', header: 'TOTAL' },
  { accessorKey: 'cost', header: 'BIAYA SATUAN' }
]
const error = ref('')
onMounted(async () => {
  try {
    item.value = (await request<{ data: Ingredient }>(`/ingredients/${route.params.id}`)).data
  } catch (e) {
    error.value = apiMessage(e)
  }
})
const latest = computed(() => item.value?.cost_history[0])
const older = computed(() => item.value?.cost_history[1])
const change = computed(() =>
  latest.value && older.value && Number(older.value.cost)
    ? (Number(latest.value.cost) / Number(older.value.cost) - 1) * 100
    : null
)
function usageCost(quantity: string): string {
  if (item.value?.unit_cost === null) return '—'
  const cost = Math.round(Number(item.value?.unit_cost || 0) * Number(quantity) * 100) / 100
  return rupiah(cost, cost % 1 ? 2 : 0)
}
function compactQuantity(quantity: string): string {
  return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 }).format(Number(quantity))
}
</script>

<template>
  <AppShell title="Detail Bahan">
    <div v-if="error" class="alert error">
      {{ error }}
    </div>
    <p v-else-if="!item" class="hint">
      Memuat detail bahan...
    </p>
    <template v-else>
      <div class="detail-head">
        <div>
          <NuxtLink to="/ingredients" class="text-link back">← Data Bahan</NuxtLink>
          <div class="title-row">
            <h1>{{ item.name }}</h1>
            <span class="type-pill">{{ ingredientType(item.type) }}</span><span class="status" :class="item.unit_cost === null ? 'missing' : 'available'">{{
              item.unit_cost === null ? 'Belum tersedia' : 'Tersedia'
            }}</span>
          </div>
          <p class="mobile-head-note">
            {{ ingredientType(item.type) }} · biaya
            {{ item.unit_cost === null ? 'belum tersedia' : 'tersedia' }}
          </p>
        </div>
        <p class="head-note">
          {{
            item.unit_cost === null
              ? 'Belum ada sumber biaya'
              : `Biaya satuan dari ${item.cost_source?.toLowerCase()} terakhir`
          }}
        </p>
        <NuxtLink :to="`/ingredients/${item.id}/edit`" class="app-btn edit-desktop">Edit Bahan</NuxtLink>
      </div>
      <div class="desktop-summary">
        <div>
          <small>BIAYA SATUAN</small><strong>{{ costLabel(item) }}</strong>
          <p>
            {{
              item.unit_cost === null
                ? 'Belum tersedia'
                : `Dari ${item.cost_source?.toLowerCase()} terbaru`
            }}
          </p>
        </div>
        <div>
          <small>SATUAN DASAR</small><strong>{{ item.unit }}</strong>
          <p>Dipakai untuk pencatatan</p>
        </div>
        <div>
          <small>SUMBER TERAKHIR</small><strong>{{ shortDate(item.cost_date) }}</strong>
          <p>
            {{ item.cost_source || 'Belum ada sumber' }} {{ item.name
            }}<template v-if="latest?.quantity">
              · {{ new Intl.NumberFormat('id-ID').format(Number(latest.quantity)) }} {{ item.unit }}
            </template>
          </p>
        </div>
      </div>
      <p class="source-line text-link">
        {{
          item.cost_source
            ? `Sumber biaya: ${item.cost_source} ${item.name} ${shortDate(item.cost_date)} →`
            : 'Catat pembelian atau pengolahan untuk menentukan biaya.'
        }}
      </p>
      <div class="mobile-summary card">
        <h2>Ringkasan bahan</h2>
        <div class="mobile-summary-grid">
          <div>
            <small>Biaya satuan</small><strong>{{
              item.unit_cost === null
                ? '—'
                : rupiah(item.unit_cost, Number(item.unit_cost) % 1 ? 2 : 0)
            }}</strong>
          </div>
          <div>
            <small>Satuan</small><strong>{{ item.unit }}</strong>
          </div>
          <div>
            <small>Sumber terkini</small><strong>{{ shortDate(item.cost_date) }}</strong>
          </div>
          <div>
            <small>Digunakan pada</small><strong>{{ item.menu_usages.length }} menu</strong>
          </div>
        </div>
      </div>
      <div class="detail-grid">
        <section class="history card">
          <header>
            <h2>Riwayat {{ item.type === 'raw' ? 'pembelian' : 'pengolahan' }}</h2>
            <span class="text-link">{{ item.cost_history.length }} catatan</span>
          </header>
          <UTable v-if="item.cost_history.length" :data="item.cost_history" :columns="historyColumns" :ui="{ th: 'brew-th', td: 'brew-td' }">
            <template #date-cell="{ row }">
              {{ shortDate(row.original.date) }}
            </template>
            <template #quantity-cell="{ row }">
              {{ new Intl.NumberFormat('id-ID').format(Number(row.original.quantity)) }} {{ item.unit }}
            </template>
            <template #total-cell="{ row }">
              {{ rupiah(row.original.total) }}
            </template>
            <template #cost-cell="{ row }">
              {{ rupiah(row.original.cost, Number(row.original.cost) % 1 ? 2 : 0) }}/{{ item.unit }}
            </template>
          </UTable>
          <p v-else class="empty">
            Belum ada riwayat biaya.
          </p>
          <p class="history-note">
            {{
              item.cost_date
                ? `Biaya terkini mengikuti ${item.cost_source?.toLowerCase()} ${shortDate(item.cost_date)}.`
                : 'Biaya belum tersedia.'
            }}
          </p>
        </section>
        <section class="usages card">
          <header>
            <h2>Digunakan di {{ item.menu_usages.length }} menu</h2>
          </header>
          <div v-for="usage in item.menu_usages" :key="usage.name" class="usage">
            <span>{{ usage.name }}</span><span
              :class="usage.status.toLowerCase().replace(' ', '-')"
            >{{ usage.status }}</span>
          </div>
          <p v-if="!item.menu_usages.length" class="empty">
            Belum digunakan di menu.
          </p>
        </section>
      </div>
      <section v-if="item.cost_history.length > 1" class="chart card">
        <div class="chart-head">
          <div>
            <h2>Perubahan biaya satuan</h2>
            <p>Dua {{ item.cost_source?.toLowerCase() }} {{ item.name }} dengan satuan yang sama</p>
          </div>
          <span>{{
            change !== null
              ? `${change > 0 ? '+' : ''}${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(change)}% dari pembelian sebelumnya`
              : ''
          }}</span>
        </div>
        <div class="chart-bars">
          <div
            v-for="(history, index) in [...item.cost_history].reverse()"
            :key="index"
            class="bar-row"
          >
            <span>{{ shortDate(history.date) }}</span>
            <div class="bar-track">
              <div
                :class="{ latest: index === item.cost_history.length - 1 }"
                :style="{
                  width: `${Math.max(5, (Number(history.cost) / Math.max(1, ...item.cost_history.map((h) => Number(h.cost)))) * 100)}%`
                }"
              />
            </div>
            <strong>{{ rupiah(history.cost, Number(history.cost) % 1 ? 2 : 0) }}/{{ item.unit }}</strong>
          </div>
        </div>
        <p class="hint chart-note">
          Riwayat biaya berdasarkan pembelian yang tercatat, bukan stok tersedia.
        </p>
      </section>
      <div class="mobile-source card">
        <h2>Sumber biaya terbaru</h2>
        <p>
          {{
            latest?.description
              || (latest
                ? `${item.cost_source} ${new Intl.NumberFormat('id-ID').format(Number(latest.quantity || 0))} ${item.unit} ${item.name}.`
                : 'Belum ada sumber biaya.')
          }}
        </p>
        <span class="text-link">{{
          item.cost_source
            ? `Sumber: ${item.cost_source} ${shortDate(item.cost_date)} →`
            : 'Biaya belum tersedia'
        }}</span>
      </div>
      <div class="mobile-usages card">
        <h2>Menu yang memakai bahan</h2>
        <p v-for="usage in item.menu_usages" :key="usage.name">
          {{ usage.name }} · {{ compactQuantity(usage.quantity) }} {{ item.unit }} · {{ usageCost(usage.quantity) }}
        </p>
        <p v-if="!item.menu_usages.length">
          Belum digunakan di menu.
        </p>
      </div>
      <p class="mobile-note">
        Tidak menampilkan saldo stok. Biaya mengikuti
        {{ item.cost_source?.toLowerCase() || 'sumber biaya' }} terbaru.
      </p>
      <NuxtLink :to="`/ingredients/${item.id}/edit`" class="app-btn mobile-edit">Edit Bahan</NuxtLink>
    </template>
  </AppShell>
</template>

<style scoped>
.detail-head {
  display: flex;
  align-items: end;
  gap: 20px;
  margin: 4px 0 26px;
}
.detail-head > div {
  flex: 1;
}
.back {
  display: inline-block;
  font-size: 13px;
  margin: 0 0 12px;
}
.title-row {
  display: flex;
  align-items: center;
  gap: 18px;
}
.title-row h1 {
  font-size: 24px;
  font-weight: 500;
  margin: 0 34px 0 0;
}
.type-pill {
  background: var(--accent);
  border-radius: 6px;
  padding: 7px 10px;
  font-size: 12px;
  color: var(--body);
}
.head-note,
.mobile-head-note {
  color: var(--muted);
  font-size: 12px;
  margin: 0 10px 8px;
}
.mobile-head-note {
  display: none;
}
.edit-desktop {
  width: 196px;
}
.desktop-summary {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  border: 1px solid var(--border);
  background: var(--soft);
}
.desktop-summary > div {
  padding: 16px;
  min-height: 120px;
}
.desktop-summary > div + div {
  border-left: 1px solid var(--border);
}
.desktop-summary small {
  display: block;
  color: var(--muted);
  font-size: 12px;
}
.desktop-summary strong {
  display: block;
  font-size: 24px;
  font-weight: 400;
  margin: 16px 0 4px;
}
.desktop-summary p {
  font-size: 12px;
  color: var(--muted);
  margin: 0;
}
.source-line {
  font-size: 13px;
  margin: 10px 0 30px;
}
.detail-grid {
  display: grid;
  grid-template-columns: 1.7fr 1fr;
  gap: 20px;
}
.detail-grid h2,
.chart h2 {
  font-size: 16px;
  font-weight: 500;
  margin: 0;
}
.detail-grid header {
  display: flex;
  justify-content: space-between;
  padding: 18px 20px;
  border-bottom: 1px solid var(--border);
}
.detail-grid header span {
  font-size: 13px;
}
.history table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 13px;
}
.history th {
  color: var(--muted);
  font-size: 11px;
  font-weight: 500;
  height: 36px;
  padding: 0 20px;
}
.history td {
  border-top: 1px solid var(--border);
  height: 52px;
  padding: 0 20px;
}
.history th:last-child,
.history td:last-child {
  text-align: right;
}
.history-note {
  font-size: 12px;
  color: var(--muted);
  margin: 22px 20px 16px;
}
.usage {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  border-bottom: 1px solid var(--border);
  padding: 12px 20px;
  font-size: 13px;
}
.usage span:first-child {
  color: var(--brand-dark);
}
.usage span:last-child {
  color: var(--muted);
}
.empty {
  padding: 20px;
  color: var(--muted);
  font-size: 13px;
}
.chart {
  margin-top: 24px;
  padding: 18px 20px 12px;
}
.chart-head {
  display: flex;
  justify-content: space-between;
}
.chart-head p {
  color: var(--muted);
  font-size: 12px;
  margin: 6px 0;
}
.chart-head > span {
  font-size: 13px;
  color: #c2410c;
}
.chart-bars {
  margin-top: 40px;
}
.bar-row {
  display: grid;
  grid-template-columns: 225px 1fr 100px;
  align-items: center;
  gap: 16px;
  margin-bottom: 26px;
  font-size: 13px;
}
.bar-track {
  height: 18px;
  border-left: 1px solid var(--border);
  background: repeating-linear-gradient(
    to right,
    transparent,
    transparent calc(25% - 1px),
    var(--border) calc(25% - 1px),
    var(--border) 25%
  );
}
.bar-track > div {
  height: 100%;
  background: #9ad9bd;
}
.bar-track > div.latest {
  background: var(--brand);
}
.bar-row strong {
  font-weight: 400;
  text-align: right;
}
.chart-note {
  margin: 28px 0 0;
}
.mobile-summary,
.mobile-source,
.mobile-usages,
.mobile-note,
.mobile-edit {
  display: none;
}
@media (max-width: 700px) {
  .detail-head {
    display: block;
    margin: 0 0 18px;
  }
  .back,
  .title-row .type-pill,
  .title-row .status,
  .head-note,
  .edit-desktop,
  .desktop-summary,
  .source-line,
  .detail-grid,
  .chart {
    display: none;
  }
  .title-row h1 {
    font-size: 18px;
    font-weight: 600;
    margin: 0;
  }
  .mobile-head-note {
    display: block;
    margin: 6px 0 0;
  }
  .mobile-summary,
  .mobile-source,
  .mobile-usages {
    display: block;
    padding: 16px;
    margin-bottom: 16px;
  }
  .mobile-summary {
    min-height: 212px;
  }
  .mobile-summary h2,
  .mobile-source h2,
  .mobile-usages h2 {
    font-size: 14px;
    font-weight: 600;
    margin: 0 0 20px;
  }
  .mobile-summary-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    row-gap: 32px;
  }
  .mobile-summary-grid small {
    display: block;
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 6px;
  }
  .mobile-summary-grid strong {
    font-size: 16px;
    font-weight: 600;
  }
  .mobile-source {
    min-height: 134px;
  }
  .mobile-source p {
    font-size: 13px;
    color: var(--body);
    margin: 0 0 16px;
  }
  .mobile-source .text-link {
    font-size: 13px;
  }
  .mobile-usages {
    min-height: 220px;
  }
  .mobile-usages p {
    font-size: 13px;
    color: var(--body);
    margin: 0 0 18px;
  }
  .mobile-note {
    display: block;
    color: var(--muted);
    font-size: 12px;
    line-height: 18px;
    margin-top: 14px;
  }
  .mobile-edit {
    display: flex;
    width: 100%;
    margin-top: 20px;
  }
}
@media (min-width: 701px) {
  .detail-head {
    margin-top: -2px;
    margin-bottom: 22px;
  }
  .detail-head .back {
    margin-bottom: 8px;
  }
  .source-line {
    margin-bottom: 22px;
  }
  .usage span.untung {
    color: #166534;
  }
  .usage span.rugi {
    color: #dc2626;
  }
  .usage span.impas {
    color: var(--muted);
  }
  .usage span.belum-lengkap {
    color: #c2410c;
  }
}
</style>
