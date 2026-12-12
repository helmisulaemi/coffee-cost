<script setup lang="ts">
import type { ProcessingPreview } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
interface SourceOption { id: number, date: string, quantity: string, unit_cost: string, ingredient: { id: number, name: string } }
const { request } = useBrewApi()
const route = useRoute()
const submission = useTransactionSubmit('processing')
const sources = ref<SourceOption[]>([])
const outputs = ref<Array<{ id: number, name: string }>>([])
const purchaseId = ref('')
const outputId = ref('')
const inputQuantity = ref('')
const outputQuantity = ref('')
const processingDate = ref('')
const preview = ref<ProcessingPreview | null>(null)
const previewPending = ref(false)
const previewError = ref('')
const sourceOptions = computed(() => sources.value.map(item => ({ label: `${item.ingredient.name} · ${shortDate(item.date)}`, value: String(item.id) })))
const outputOptions = computed(() => outputs.value.map(item => ({ label: item.name, value: String(item.id) })))
const source = computed(() => sources.value.find(item => String(item.id) === purchaseId.value))
const ready = computed(() => purchaseId.value && outputId.value && processingDate.value && Number(inputQuantity.value) > 0 && Number(outputQuantity.value) > 0)
const body = computed(() => ({ purchase_id: Number(purchaseId.value), output_ingredient_id: Number(outputId.value), input_quantity: inputQuantity.value, output_quantity: outputQuantity.value, processing_date: processingDate.value }))

onMounted(async () => {
  if (submission.pendingPayload) {
    purchaseId.value = String(submission.pendingPayload.purchase_id || '')
    outputId.value = String(submission.pendingPayload.output_ingredient_id || '')
    inputQuantity.value = String(submission.pendingPayload.input_quantity || '')
    outputQuantity.value = String(submission.pendingPayload.output_quantity || '')
    processingDate.value = String(submission.pendingPayload.processing_date || '')
  }
  try {
    const response = await request<{ data: { purchases: SourceOption[], output_ingredients: typeof outputs.value } }>('/processings/options')
    sources.value = response.data.purchases
    outputs.value = response.data.output_ingredients
    const selected = String(route.query.output_ingredient_id || '')
    if (!submission.pendingPayload && outputs.value.some(item => String(item.id) === selected)) outputId.value = selected
  } catch (e) { previewError.value = apiMessage(e) }
})
let timer: ReturnType<typeof setTimeout>
let previewVersion = 0
watch([purchaseId, outputId, inputQuantity, outputQuantity, processingDate], () => {
  preview.value = null
  previewError.value = ''
  clearTimeout(timer)
  const version = ++previewVersion
  if (!ready.value) return
  timer = setTimeout(async () => {
    previewPending.value = true
    try {
      const response = await request<{ data: ProcessingPreview }>('/processings/preview', { method: 'POST', body: body.value })
      if (version === previewVersion) preview.value = response.data
    } catch (e) { if (version === previewVersion) previewError.value = apiMessage(e) } finally { if (version === previewVersion) previewPending.value = false }
  }, 260)
})
async function save() {
  if (!ready.value) { submission.error.value = 'Lengkapi sumber, bahan hasil, kedua berat, dan tanggal.'; return }
  const id = await submission.submit('/processings', body.value)
  if (id) await navigateTo(`/processings/${id}`)
}
</script>

<template>
  <AppShell title="Catat Pengolahan">
    <div class="tx-page">
      <div class="tx-form-head">
        <NuxtLink to="/processings" class="text-link tx-back">← Pengolahan Bahan</NuxtLink><p class="tx-subtitle tx-desktop-only">
          Pratinjau sebelum simpan
        </p>
      </div>
      <div class="tx-form-grid">
        <form class="tx-panel tx-form-panel processing" @submit.prevent="save">
          <div class="tx-panel-body">
            <h2><span class="tx-desktop-only">Data pengolahan</span><span class="tx-mobile-only">Pengolahan baru</span></h2>
            <p class="intro tx-desktop-only">
              Pilih pembelian sumber dan catat berat yang dipakai serta hasilnya.
            </p>
            <p class="intro tx-mobile-only">
              Biaya hasil dihitung dari pembelian yang dipilih.
            </p>
            <UFormField label="Pembelian sumber *" name="purchase_id" :error="submission.fieldErrors.value.purchase_id" class="tx-field">
              <USelect v-model="purchaseId" :items="sourceOptions" placeholder="Pilih pembelian sumber" variant="none" class="w-full" :ui="{ base: 'field' }" /><span v-if="source" class="hint">{{ source.ingredient.name }} · {{ shortDate(source.date) }} · dibeli {{ quantity(source.quantity) }} g · {{ costPerUnit(source.unit_cost, 'gram') }}</span>
            </UFormField>
            <UFormField label="Berat awal yang digunakan *" name="input_quantity" :error="submission.fieldErrors.value.input_quantity" class="tx-field">
              <UInput v-model="inputQuantity" type="number" inputmode="decimal" min="0.0001" step="0.0001" placeholder="Contoh: 1000" variant="none" class="w-full" :ui="{ base: 'field' }" required /><span class="hint">Lebih besar dari nol dan tidak melebihi jumlah pembelian{{ source ? ` (${quantity(source.quantity)} g)` : '' }}.</span>
            </UFormField>
            <UFormField label="Bahan hasil olahan *" name="output_ingredient_id" :error="submission.fieldErrors.value.output_ingredient_id" class="tx-field">
              <USelect v-model="outputId" :items="outputOptions" placeholder="Pilih bahan hasil" variant="none" class="w-full" :ui="{ base: 'field' }" /><span class="hint">Hanya bahan olahan dengan satuan gram.</span>
            </UFormField>
            <UFormField label="Berat hasil *" name="output_quantity" :error="submission.fieldErrors.value.output_quantity" class="tx-field">
              <UInput v-model="outputQuantity" type="number" inputmode="decimal" min="0.0001" step="0.0001" placeholder="Contoh: 950" variant="none" class="w-full" :ui="{ base: 'field' }" required /><span class="hint">Lebih besar dari nol dan tidak melebihi berat awal.</span>
            </UFormField>
            <UFormField label="Tanggal pengolahan *" name="processing_date" :error="submission.fieldErrors.value.processing_date" class="tx-field">
              <TransactionDatePicker v-model="processingDate" label="Tanggal pengolahan" /><span class="hint tx-desktop-only">Waktu pencatatan dikonfirmasi oleh server saat disimpan.</span>
            </UFormField>
            <UAlert v-if="submission.error.value" :color="submission.uncertain.value ? 'warning' : 'error'" variant="soft" :description="submission.error.value" class="tx-error" />
          </div>
          <div class="tx-form-actions">
            <UButton to="/processings" label="Batal" color="neutral" variant="outline" class="app-btn secondary" /><UButton type="submit" label="Simpan Pengolahan" color="primary" class="app-btn" :loading="submission.pending.value" :disabled="submission.pending.value" />
          </div>
        </form>
        <aside class="tx-panel tx-preview processing">
          <h2><span class="tx-desktop-only">Pratinjau hasil pengolahan</span><span class="tx-mobile-only">Hasil pengolahan</span></h2>
          <p class="intro">
            Nilai baru berlaku setelah server mengonfirmasi penyimpanan.
          </p>
          <template v-if="preview">
            <div class="tx-process-pair tx-desktop-only">
              <div class="tx-source-card">
                <small>BAHAN ASAL</small><strong>{{ preview.source.name }}</strong><p>{{ quantity(inputQuantity) }} g</p>
              </div><span class="arrow">→</span><div class="tx-source-card">
                <small>BAHAN HASIL</small><strong>{{ preview.output.name }}</strong><p>{{ quantity(outputQuantity) }} g</p>
              </div>
            </div>
            <div class="tx-divider" />
            <div class="tx-row">
              <span>Susut proses</span><strong>{{ quantity(preview.loss_quantity) }} g ({{ quantity(preview.loss_percent, 2) }}%)</strong>
            </div>
            <div class="tx-row tx-desktop-only">
              <span>Rendemen</span><strong>{{ quantity(preview.yield_percent, 2) }}%</strong>
            </div>
            <div class="tx-row">
              <span>Biaya total bahan yang dipakai</span><strong>{{ rupiah(preview.total_cost) }}</strong>
            </div>
            <div class="tx-row tx-desktop-only">
              <span>Biaya bahan asal</span><strong>{{ costPerUnit(preview.source_unit_cost, 'gram') }}</strong>
            </div>
            <div class="tx-success-box">
              <span>BIAYA HASIL PER GRAM</span><strong>{{ costPerUnit(preview.output_unit_cost, 'gram') }}</strong>
            </div>
            <p class="tx-formula">
              ({{ quantity(inputQuantity) }} g × {{ costPerUnit(preview.source_unit_cost, 'gram') }}) ÷ {{ quantity(outputQuantity) }} g = {{ costPerUnit(preview.output_unit_cost, 'gram') }}
            </p>
            <div class="tx-info">
              <strong>Dasar perhitungan</strong>Biaya hasil menggunakan berat hasil, bukan berat awal. Pemrosesan sebagian dihitung proporsional.
            </div>
            <p class="tx-muted tx-desktop-only" style="margin-top:24px;color:#b45309">
              Belum tersimpan · nilai aktif setelah konfirmasi server
            </p>
          </template>
          <p v-else class="tx-muted">
            {{ previewPending ? 'Menghitung pratinjau...' : 'Lengkapi formulir untuk melihat rendemen dan biaya hasil.' }}
          </p>
          <UAlert v-if="previewError" color="error" variant="soft" :description="previewError" class="tx-error" />
        </aside>
      </div>
    </div>
  </AppShell>
</template>
