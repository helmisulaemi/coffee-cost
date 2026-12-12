<script setup lang="ts">
import type { PurchasePreview } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { request } = useBrewApi()
const route = useRoute()
const submission = useTransactionSubmit('purchase')
const ingredients = ref<Array<{ id: number, name: string, unit: string }>>([])
const ingredientId = ref('')
const purchaseDate = ref('')
const amount = ref('')
const totalPrice = ref('')
const preview = ref<PurchasePreview | null>(null)
const previewPending = ref(false)
const previewError = ref('')
const ingredientOptions = computed(() => ingredients.value.map(item => ({ label: item.name, value: String(item.id) })))
const selectedIngredient = computed(() => ingredients.value.find(item => String(item.id) === ingredientId.value))
const ready = computed(() => ingredientId.value && purchaseDate.value && Number(amount.value) > 0 && Number(totalPrice.value) >= 0 && totalPrice.value !== '')
const body = computed(() => ({ ingredient_id: Number(ingredientId.value), purchase_date: purchaseDate.value, quantity: amount.value, total_price: totalPrice.value }))

onMounted(async () => {
  if (submission.pendingPayload) {
    ingredientId.value = String(submission.pendingPayload.ingredient_id || '')
    purchaseDate.value = String(submission.pendingPayload.purchase_date || '')
    amount.value = String(submission.pendingPayload.quantity || '')
    totalPrice.value = String(submission.pendingPayload.total_price || '')
  }
  try {
    ingredients.value = (await request<{ data: typeof ingredients.value }>('/purchases/options')).data
    const selected = String(route.query.ingredient_id || '')
    if (!submission.pendingPayload && ingredients.value.some(item => String(item.id) === selected)) ingredientId.value = selected
  } catch (e) { previewError.value = apiMessage(e) }
})
let timer: ReturnType<typeof setTimeout>
let previewVersion = 0
watch([ingredientId, purchaseDate, amount, totalPrice], () => {
  preview.value = null
  previewError.value = ''
  clearTimeout(timer)
  const version = ++previewVersion
  if (!ready.value) return
  timer = setTimeout(async () => {
    previewPending.value = true
    try {
      const result = await request<{ data: PurchasePreview }>('/purchases/preview', { method: 'POST', body: body.value })
      if (version === previewVersion) preview.value = result.data
    } catch (e) {
      if (version === previewVersion) previewError.value = apiMessage(e)
    } finally { if (version === previewVersion) previewPending.value = false }
  }, 260)
})
async function save() {
  if (!ready.value) { submission.error.value = 'Isi bahan, tanggal, jumlah, dan total harga yang valid.'; return }
  const id = await submission.submit('/purchases', body.value)
  if (id) { await navigateTo(`/purchases/${id}`); return }
}
</script>

<template>
  <AppShell title="Tambah Pembelian">
    <div class="tx-page">
      <div class="tx-form-head">
        <NuxtLink to="/purchases" class="text-link tx-back">← Pembelian Bahan</NuxtLink><p class="tx-subtitle tx-desktop-only">
          Pratinjau sebelum simpan
        </p>
      </div>
      <div class="tx-form-grid">
        <form class="tx-panel tx-form-panel" @submit.prevent="save">
          <div class="tx-panel-body">
            <h2><span class="tx-desktop-only">Data pembelian</span><span class="tx-mobile-only">Pembelian baru</span></h2>
            <p class="intro tx-desktop-only">
              Catat pembelian bahan baku berdasarkan satuan dasar.
            </p>
            <p class="intro tx-mobile-only">
              Pratinjau biaya satuan diperbarui sebelum menyimpan.
            </p>
            <UFormField label="Bahan baku *" name="ingredient_id" :error="submission.fieldErrors.value.ingredient_id" class="tx-field">
              <USelect v-model="ingredientId" :items="ingredientOptions" placeholder="Pilih bahan baku" variant="none" class="w-full" :ui="{ base: 'field' }" />
            </UFormField>
            <UFormField label="Tanggal pembelian *" name="purchase_date" :error="submission.fieldErrors.value.purchase_date" class="tx-field">
              <TransactionDatePicker v-model="purchaseDate" label="Tanggal pembelian" no-future />
            </UFormField>
            <UFormField label="Jumlah *" name="quantity" :error="submission.fieldErrors.value.quantity" class="tx-field">
              <UInput v-model="amount" type="number" inputmode="decimal" min="0.0001" step="0.0001" placeholder="Contoh: 1000" variant="none" class="w-full" :ui="{ base: 'field' }" required /><span class="hint">Satuan: {{ selectedIngredient?.unit || 'pilih bahan dahulu' }}</span>
            </UFormField>
            <UFormField label="Total harga *" name="total_price" :error="submission.fieldErrors.value.total_price" class="tx-field">
              <UInput v-model="totalPrice" type="number" inputmode="decimal" min="0" step="0.01" placeholder="Contoh: 30000" variant="none" class="w-full" :ui="{ base: 'field' }" required />
            </UFormField>
            <p class="tx-muted tx-desktop-only">
              Jumlah &gt; 0 · total harga ≥ Rp0 · tanggal tidak boleh melewati hari ini.
            </p>
            <div class="tx-info tx-desktop-only" style="margin-top:18px">
              <strong>Setelah dikonfirmasi</strong>{{ preview && !preview.will_be_latest ? 'Pembelian historis ini tidak mengubah biaya menu saat ini.' : 'Biaya menu yang memakai bahan ini langsung mengikuti pembelian terbaru.' }}
            </div>
            <UAlert v-if="submission.error.value" :color="submission.uncertain.value ? 'warning' : 'error'" variant="soft" :description="submission.error.value" class="tx-error" />
          </div>
          <div class="tx-form-actions">
            <UButton to="/purchases" label="Batal" color="neutral" variant="outline" class="app-btn secondary" /><UButton type="submit" label="Simpan Pembelian" color="primary" class="app-btn" :loading="submission.pending.value" :disabled="submission.pending.value" />
          </div>
        </form>
        <aside class="tx-panel tx-preview">
          <h2><span class="tx-desktop-only">Pratinjau biaya satuan</span><span class="tx-mobile-only">Pratinjau biaya {{ selectedIngredient?.name || 'bahan' }}</span></h2>
          <p class="intro">
            Nilai baru berlaku setelah server mengonfirmasi penyimpanan.
          </p>
          <div v-if="preview" class="tx-preview-box">
            <h3>Pratinjau biaya</h3><p>Sebelumnya&nbsp; {{ costPerUnit(preview.previous_cost, preview.ingredient.unit) }}</p><p>Biaya baru&nbsp; {{ costPerUnit(preview.new_cost, preview.ingredient.unit) }}</p>
          </div>
          <p v-else class="tx-muted tx-desktop-only">
            {{ previewPending ? 'Menghitung pratinjau...' : 'Lengkapi formulir untuk melihat biaya satuan.' }}
          </p>
          <template v-if="preview">
            <div class="tx-divider" />
            <div class="tx-row">
              <span>{{ preview.will_be_latest ? 'Perubahan biaya' : 'Perbandingan biaya' }}</span><strong :style="{ color: Number(preview.difference) > 0 ? '#b45309' : '#166534' }">{{ preview.difference === null ? '—' : `${Number(preview.difference) > 0 ? '+' : ''}${costPerUnit(preview.difference, preview.ingredient.unit)} (${Number(preview.difference_percent) > 0 ? '+' : ''}${quantity(preview.difference_percent, 2)}%)` }}</strong>
            </div>
            <p class="tx-formula">
              {{ rupiah(totalPrice) }} ÷ {{ quantity(amount) }} {{ preview.ingredient.unit === 'gram' ? 'g' : preview.ingredient.unit }} = {{ costPerUnit(preview.new_cost, preview.ingredient.unit) }}
            </p>
            <div class="tx-warning">
              <strong>Belum tersimpan</strong>Nilai ini baru berlaku setelah server mengonfirmasi penyimpanan.
            </div>
            <p v-if="!preview.will_be_latest" class="tx-muted" style="margin-top:24px">
              Tanggal ini lebih lama dari sumber biaya terkini. Biaya terkini tidak berubah.
            </p>
            <p v-else class="tx-muted" style="margin-top:24px">
              Jika tanggal lebih lama dari sumber terbaru, biaya terkini tidak diganti.
            </p>
          </template>
          <UAlert v-if="previewError" color="error" variant="soft" :description="previewError" class="tx-error" />
        </aside>
      </div>
    </div>
  </AppShell>
</template>
