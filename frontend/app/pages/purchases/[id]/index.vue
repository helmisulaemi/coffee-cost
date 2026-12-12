<script setup lang="ts">
import type { Purchase } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { request } = useBrewApi()
const route = useRoute()
const item = ref<Purchase | null>(null)
const pending = ref(true)
const error = ref('')
async function load() {
  pending.value = true
  error.value = ''
  try { item.value = (await request<{ data: Purchase }>(`/purchases/${route.params.id}`)).data } catch (e) { error.value = apiMessage(e) } finally { pending.value = false }
}
onMounted(load)
</script>

<template>
  <AppShell title="Detail Pembelian">
    <div class="tx-page">
      <NuxtLink to="/purchases" class="text-link tx-back">← Pembelian Bahan</NuxtLink>
      <UAlert v-if="error" color="error" variant="soft" :description="error" class="tx-error" />
      <p v-else-if="pending" class="tx-muted">
        Memuat detail pembelian...
      </p>
      <template v-else-if="item">
        <div class="tx-detail-title">
          <h1>Pembelian {{ item.ingredient.name }}</h1><p>Transaksi {{ shortDate(item.purchase_date) }} · sumber biaya {{ item.is_latest ? 'terkini' : 'historis' }}</p>
        </div>
        <div class="tx-detail-grid">
          <section class="tx-panel tx-detail-panel">
            <header><h2><span class="tx-desktop-only">Rincian pembelian</span><span class="tx-mobile-only">Ringkasan pembelian</span></h2></header>
            <div class="tx-detail-body">
              <div class="tx-facts">
                <div class="tx-fact tx-desktop-only">
                  <small>TANGGAL PEMBELIAN</small><strong>{{ shortDate(item.purchase_date) }}</strong>
                </div>
                <div class="tx-fact tx-desktop-only">
                  <small>BAHAN</small><NuxtLink :to="`/ingredients/${item.ingredient.id}`" class="text-link">{{ item.ingredient.name }} →</NuxtLink>
                </div>
                <div class="tx-fact">
                  <small>JUMLAH</small><strong>{{ quantity(item.quantity) }} {{ item.ingredient.unit === 'gram' ? 'g' : item.ingredient.unit }}</strong>
                </div>
                <div class="tx-fact">
                  <small>TOTAL HARGA</small><strong>{{ rupiah(item.total_price) }}</strong>
                </div>
                <div class="tx-fact">
                  <small>BIAYA PER SATUAN</small><strong>{{ costPerUnit(item.unit_cost, item.ingredient.unit) }}</strong>
                </div>
                <div class="tx-fact tx-desktop-only">
                  <small>STATUS SUMBER</small><strong>{{ item.is_latest ? `Terkini untuk ${item.ingredient.name}` : 'Historis' }}</strong>
                </div>
                <div class="tx-fact tx-mobile-only">
                  <small>BAHAN</small><strong>{{ item.ingredient.name }}</strong>
                </div>
              </div>
            </div>
            <div class="tx-detail-footer">
              {{ rupiah(item.total_price) }} ÷ {{ quantity(item.quantity) }} {{ item.ingredient.unit === 'gram' ? 'g' : item.ingredient.unit }} = {{ costPerUnit(item.unit_cost, item.ingredient.unit) }}
            </div>
          </section>
          <section class="tx-panel tx-detail-panel">
            <div class="tx-menu-intro">
              <h2>Menu yang memakai {{ item.ingredient.name }}</h2><p>Biaya langsung mengikuti sumber terkini</p>
            </div>
            <header class="tx-mobile-only">
              <h2>Menu memakai {{ item.ingredient.name.toLowerCase() }}</h2>
            </header>
            <div v-for="usage in item.menu_usages || []" :key="usage.menu_id" class="tx-menu-row">
              <span class="text-link">{{ usage.name }}<span class="tx-mobile-only"> · {{ quantity(usage.quantity) }} {{ item.ingredient.unit === 'gram' ? 'g' : item.ingredient.unit }} · {{ rupiah(usage.cost ?? null, usage.cost && Number(usage.cost) % 1 ? 2 : 0) }}</span></span><span class="status-text" :class="usage.status.replace(' ', '-')">{{ usage.status }}</span>
            </div>
            <p v-if="!item.menu_usages?.length" class="tx-muted" style="padding:16px">
              Belum dipakai dalam menu.
            </p>
            <p v-if="item.menu_usages?.some(usage => usage.status === 'Belum lengkap')" class="tx-muted tx-desktop-only" style="padding:24px 19px">
              Menu berstatus belum lengkap masih menunggu biaya bahan lain.
            </p>
          </section>
          <section class="tx-panel tx-mobile-source tx-mobile-only">
            <h2>Sumber terkait</h2><p>{{ item.is_latest ? `Pembelian terbaru menggantikan biaya ${item.ingredient.name.toLowerCase()} sebelumnya ${costPerUnit(item.previous_source?.unit_cost || null, item.ingredient.unit)}.` : 'Pembelian ini merupakan riwayat biaya bahan.' }}</p><NuxtLink :to="`/ingredients/${item.ingredient.id}`" class="text-link">Lihat detail bahan →</NuxtLink>
          </section>
        </div>
        <section v-if="item.previous_source && item.is_latest" class="tx-panel tx-wide-panel">
          <h2>Perubahan biaya {{ item.ingredient.name }}</h2><p class="tx-subtitle">
            Pembelian ini menggantikan sumber biaya {{ shortDate(item.previous_source.date) }}.
          </p><div class="tx-change">
            <div class="tx-change-box">
              <small>SEBELUMNYA · {{ shortDate(item.previous_source.date) }}</small><strong>{{ costPerUnit(item.previous_source.unit_cost, item.ingredient.unit) }}</strong>
            </div><span>→</span><div class="tx-change-box current">
              <small>TERKINI · {{ shortDate(item.purchase_date) }}</small><strong>{{ costPerUnit(item.unit_cost, item.ingredient.unit) }}</strong>
            </div><span :style="{ color: Number(item.difference) > 0 ? '#b45309' : '#166534' }">{{ Number(item.difference) > 0 ? '+' : '' }}{{ costPerUnit(item.difference || null, item.ingredient.unit) }} ({{ Number(item.difference_percent) > 0 ? '+' : '' }}{{ quantity(item.difference_percent || null, 2) }}%)</span>
          </div>
        </section>
        <div class="tx-detail-delete-row">
          <TransactionDeleteAction v-if="item.deletion" :id="item.id" kind="purchase" :name="item.ingredient.name" :deletion="item.deletion" />
        </div>
      </template>
    </div>
  </AppShell>
</template>
