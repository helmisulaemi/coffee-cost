<script setup lang="ts">
import type { MenuSummary } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const route = useRoute()
const { request } = useBrewApi()
const menu = ref<MenuSummary | null>(null)
const error = ref('')
const composition = computed(() => {
  if (!menu.value || menu.value.cost === null) return []
  return [...menu.value.recipes].filter(item => item.subtotal !== null)
    .sort((a, b) => Number(b.subtotal) - Number(a.subtotal))
    .map(item => ({ ...item, percent: Number(menu.value!.cost) > 0 ? Number(item.subtotal) / Number(menu.value!.cost) * 100 : 0 }))
})
const colors = ['#246548', '#338f66', '#9ad9bc', '#d4d4d8', '#e4e4e7']
const latestCostDate = computed(() => menu.value?.recipes.map(item => item.source_date).filter((date): date is string => !!date).sort().at(-1) || null)
onMounted(async () => {
  try { menu.value = (await request<{ data: MenuSummary }>(`/menus/${route.params.id}`)).data } catch (cause) { error.value = apiMessage(cause) }
})
</script>

<template>
  <AppShell :title="menu?.name || 'Detail Menu'" action :action-to="`/menus/${route.params.id}/edit`" action-label="Edit Menu">
    <div class="menu-page">
      <NuxtLink to="/menus" class="text-link menu-back">← Menu & Resep</NuxtLink>
      <UAlert v-if="error" color="error" variant="soft" :description="error" class="menu-alert" />
      <template v-if="menu">
        <div class="menu-detail-title">
          <div><h1>{{ menu.name }}</h1><MenuStatusBadge :status="menu.status" /></div><span>Biaya saat ini · {{ shortDate(latestCostDate) }}</span>
          <p class="menu-detail-mobile-status" :class="menu.status === 'PROFIT' ? 'menu-profit-text' : menu.status === 'LOSS' ? 'menu-loss-text' : 'menu-warning-text'">
            {{ menu.status_label }} · {{ menu.recipe_count }} bahan
          </p>
        </div>
        <UButton :to="`/menus/${route.params.id}/edit`" label="Edit Menu" color="primary" class="app-btn menu-detail-mobile-edit" />
        <div class="menu-stat-grid">
          <div><small>HARGA JUAL</small><strong>{{ rupiah(menu.selling_price) }}</strong><span>Per gelas</span></div><div><small>MODAL / GELAS</small><strong>{{ rupiah(menu.cost, 2) }}</strong><span>Per gelas</span></div><div><small>LABA / GELAS</small><strong :class="menu.status === 'LOSS' ? 'menu-loss-text' : menu.status === 'PROFIT' ? 'menu-profit-text' : ''">{{ signedRupiah(menu.profit) }}</strong><span>{{ menu.status_label }}</span></div><div><small>MARGIN</small><strong :class="menu.status === 'LOSS' ? 'menu-loss-text' : menu.status === 'PROFIT' ? 'menu-profit-text' : ''">{{ formatPercent(menu.margin_percent) }}</strong><span>Dari harga jual</span></div>
        </div>
        <div class="menu-detail-grid">
          <section class="card menu-breakdown">
            <h2>Rincian biaya bahan</h2><div class="menu-breakdown-head">
              <span>BAHAN</span><span>JUMLAH</span><span>BIAYA/SATUAN</span><span>SUBTOTAL</span>
            </div><div v-for="item in menu.recipes" :key="item.ingredient_id" class="menu-breakdown-row">
              <div><strong>{{ item.name }}</strong><NuxtLink v-if="item.source_id" :to="`/${item.source_type === 'processing' ? 'processings' : 'purchases'}/${item.source_id}`" class="text-link">{{ item.source_type === 'processing' ? 'Pengolahan' : 'Pembelian' }} · {{ shortDate(item.source_date) }} →</NuxtLink><span v-else class="menu-warning-text">Biaya belum tersedia</span></div><span>{{ quantity(item.quantity) }} {{ item.unit }}</span><span>{{ costPerUnit(item.unit_cost, item.unit) }}</span><strong>{{ rupiahFlexible(item.subtotal) }}</strong>
            </div><div class="menu-breakdown-total">
              <span>TOTAL MODAL PER GELAS</span><strong>{{ rupiah(menu.cost, 2) }}</strong>
            </div>
            <div class="menu-breakdown-mobile">
              <div v-for="item in menu.recipes" :key="item.ingredient_id" class="menu-breakdown-mobile-row">
                <div><strong>{{ item.name }}</strong><small>{{ quantity(item.quantity) }} {{ item.unit }} · {{ costPerUnit(item.unit_cost, item.unit) }} · {{ item.source_type === 'processing' ? 'Pengolahan' : 'Pembelian' }} {{ shortDate(item.source_date) }}</small></div><strong>{{ rupiahFlexible(item.subtotal) }}</strong>
              </div><div class="menu-breakdown-mobile-total">
                <strong>Total modal</strong><strong>{{ rupiah(menu.cost, 2) }}</strong>
              </div>
            </div>
          </section>
          <aside class="card menu-composition-panel">
            <h2>Komposisi modal</h2><p>Total {{ rupiah(menu.cost, 2) }} per gelas</p><template v-if="composition.length">
              <div class="menu-composition-stack">
                <span v-for="(item, index) in composition" :key="item.ingredient_id" :style="{ width: `${item.percent}%`, background: colors[index % colors.length] }" />
              </div><div v-for="(item, index) in composition" :key="item.ingredient_id" class="menu-composition-item">
                <span><i :style="{ background: colors[index % colors.length] }" />{{ item.name }}</span><span>{{ rupiahFlexible(item.subtotal) }} · {{ quantity(item.percent, 1) }}%</span>
              </div><div class="menu-largest">
                <small>Kontributor terbesar</small><p>{{ composition[0]?.name }} · {{ rupiahFlexible(composition[0]?.subtotal || null) }} per gelas</p>
              </div>
            </template><UAlert v-else-if="menu.status === 'INCOMPLETE'" color="warning" variant="soft" :description="`Biaya ${menu.missing_ingredients.join(', ')} belum tersedia.`" />
            <div v-if="menu.status === 'INCOMPLETE'" class="menu-repair-links">
              <UButton v-for="action in missingCostActions(menu.recipes)" :key="action.to" :to="action.to" :label="action.label" color="warning" variant="link" />
            </div>
          </aside>
        </div>
        <UAlert color="info" variant="soft" title="Tentang laba per gelas" description="Laba berdasarkan biaya bahan, belum termasuk biaya operasional seperti sewa, listrik, dan gaji." class="menu-alert" />
      </template>
    </div>
  </AppShell>
</template>
