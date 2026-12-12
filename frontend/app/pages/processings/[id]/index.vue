<script setup lang="ts">
import type { Processing } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { request } = useBrewApi()
const route = useRoute()
const item = ref<Processing | null>(null)
const pending = ref(true)
const error = ref('')
async function load() {
  pending.value = true
  error.value = ''
  try { item.value = (await request<{ data: Processing }>(`/processings/${route.params.id}`)).data } catch (e) { error.value = apiMessage(e) } finally { pending.value = false }
}
onMounted(load)
</script>

<template>
  <AppShell title="Detail Pengolahan">
    <div class="tx-page">
      <NuxtLink to="/processings" class="text-link tx-back">← Pengolahan Bahan</NuxtLink>
      <UAlert v-if="error" color="error" variant="soft" :description="error" class="tx-error" />
      <p v-else-if="pending" class="tx-muted">
        Memuat detail pengolahan...
      </p>
      <template v-else-if="item">
        <div class="tx-detail-title">
          <h1>{{ item.purchase.ingredient.name }} → {{ item.output_ingredient.name }}</h1><p>Batch tercatat {{ shortDate(item.processing_date) }} · sumber biaya {{ item.is_latest ? 'terkini' : 'historis' }}</p>
        </div>
        <div class="tx-detail-grid">
          <section class="tx-panel tx-detail-panel">
            <header><h2><span class="tx-desktop-only">Rincian pengolahan</span><span class="tx-mobile-only">Ringkasan pengolahan</span></h2></header>
            <div class="tx-detail-body">
              <div class="tx-process-pair tx-desktop-only">
                <div class="tx-source-card">
                  <small>BAHAN ASAL</small><NuxtLink :to="`/ingredients/${item.purchase.ingredient.id}`" class="text-link">{{ item.purchase.ingredient.name }} →</NuxtLink><p>{{ quantity(item.input_quantity) }} g</p>
                </div><span class="arrow">→</span><div class="tx-source-card">
                  <small>BAHAN HASIL</small><NuxtLink :to="`/ingredients/${item.output_ingredient.id}`" class="text-link">{{ item.output_ingredient.name }} →</NuxtLink><p>{{ quantity(item.output_quantity) }} g</p>
                </div>
              </div>
              <div class="tx-facts tx-mobile-only">
                <div class="tx-fact">
                  <small>BERAT AWAL</small><strong>{{ quantity(item.input_quantity) }} gram</strong>
                </div><div class="tx-fact">
                  <small>BERAT HASIL</small><strong>{{ quantity(item.output_quantity) }} gram</strong>
                </div><div class="tx-fact">
                  <small>SUSUT</small><strong>{{ quantity(item.loss_quantity) }} g ({{ quantity(item.loss_percent, 2) }}%)</strong>
                </div><div class="tx-fact">
                  <small>BIAYA HASIL</small><strong>{{ costPerUnit(item.output_unit_cost, 'gram') }}</strong>
                </div>
              </div>
              <div class="tx-desktop-only">
                <div class="tx-divider" /><div class="tx-row">
                  <span>Susut pengolahan</span><strong>{{ quantity(item.loss_quantity) }} g ({{ quantity(item.loss_percent, 2) }}%)</strong>
                </div><div class="tx-divider" /><div class="tx-row">
                  <span>Rendemen</span><strong>{{ quantity(item.yield_percent, 2) }}%</strong>
                </div><div class="tx-divider" /><div class="tx-row">
                  <span>Biaya total</span><strong>{{ rupiah(item.total_cost) }}</strong>
                </div><div class="tx-row" style="color:#166534">
                  <span>Biaya hasil per gram</span><strong style="font-size:18px">{{ costPerUnit(item.output_unit_cost, 'gram') }}</strong>
                </div>
              </div>
            </div>
          </section>
          <section class="tx-panel tx-detail-panel">
            <div class="tx-menu-intro">
              <h2>Digunakan di {{ item.menu_usages?.length || 0 }} menu</h2><p>Bahan hasil: {{ item.output_ingredient.name }}</p>
            </div>
            <header class="tx-mobile-only">
              <h2>Menu memakai {{ item.output_ingredient.name.toLowerCase() }}</h2>
            </header>
            <div v-for="usage in item.menu_usages || []" :key="usage.menu_id" class="tx-menu-row">
              <span class="text-link">{{ usage.name }}<span class="tx-mobile-only"> · {{ quantity(usage.quantity) }} gram · {{ rupiah(usage.cost ?? null, usage.cost && Number(usage.cost) % 1 ? 2 : 0) }}</span></span><span class="status-text" :class="usage.status.replace(' ', '-')">{{ usage.status }}</span>
            </div>
            <p v-if="!item.menu_usages?.length" class="tx-muted" style="padding:16px">
              Belum dipakai dalam menu.
            </p>
            <div class="tx-success-box tx-desktop-only" style="margin:30px 19px">
              <span>SUMBER BIAYA</span><strong style="font-size:13px">{{ item.is_latest ? `Terkini untuk ${item.output_ingredient.name}` : 'Historis' }}</strong>
            </div>
          </section>
          <section class="tx-panel tx-mobile-source tx-mobile-only">
            <h2>Asal biaya</h2><p>Pembelian {{ item.purchase.ingredient.name.toLowerCase() }} {{ shortDate(item.purchase.date) }} · {{ quantity(item.purchase.quantity) }} g · {{ rupiah(item.purchase.total_price) }}.</p><NuxtLink :to="`/purchases/${item.purchase.id}`" class="text-link">Lihat detail pembelian →</NuxtLink>
          </section>
        </div>
        <section class="tx-panel tx-wide-panel tx-desktop-only">
          <h2>Asal biaya</h2><NuxtLink :to="`/purchases/${item.purchase.id}`" class="text-link" style="font-size:13px">Pembelian sumber: {{ item.purchase.ingredient.name }} · {{ shortDate(item.purchase.date) }} · {{ quantity(item.purchase.quantity) }} g · {{ rupiah(item.purchase.total_price) }} ({{ costPerUnit(item.source_unit_cost, 'gram') }}) →</NuxtLink><div class="tx-divider" /><p>{{ quantity(item.input_quantity) }} g × {{ costPerUnit(item.source_unit_cost, 'gram') }} = {{ rupiah(item.total_cost) }} biaya bahan yang dipakai</p><p>{{ rupiah(item.total_cost) }} ÷ {{ quantity(item.output_quantity) }} g = {{ costPerUnit(item.output_unit_cost, 'gram') }} hasil pengolahan</p><p class="tx-muted">
            Perhitungan memakai berat hasil dan tidak menyatakan saldo atau sisa persediaan.
          </p>
        </section>
        <p class="tx-note tx-mobile-only">
          Biaya total {{ rupiah(item.total_cost) }} ÷ {{ quantity(item.output_quantity) }} gram hasil. Tidak menghitung saldo stok.
        </p>
        <div class="tx-detail-delete-row">
          <TransactionDeleteAction v-if="item.deletion" :id="item.id" kind="processing" :name="item.output_ingredient.name" :deletion="item.deletion" />
        </div>
      </template>
    </div>
  </AppShell>
</template>
