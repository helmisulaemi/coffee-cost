<script setup lang="ts">
import type { MenuPreview, MenuSummary } from '~/composables/useBrewApi'

const props = defineProps<{ menuId?: number }>()
interface Option { id: number, name: string, unit: 'gram' | 'ml' | 'pcs', type: string }
interface Row { key: number, ingredientId: string, quantity: string }
const { request } = useBrewApi()
const router = useRouter()
const route = useRoute()
const saveRequest = useIdempotentSave(props.menuId ? `menu-${props.menuId}` : 'menu-create', { safeRecovery: true })
const options = ref<Option[]>([])
const name = ref('')
const sellingPrice = ref('')
const rows = ref<Row[]>([])
const preview = ref<MenuPreview | null>(null)
const previewPending = ref(false)
const previewError = ref('')
const loadError = ref('')
const leaveOpen = ref(false)
let pendingRoute = ''
let skipGuard = false
let disposed = false
let nextKey = 0
const initialSignature = ref('')
let removeRouteGuard: (() => void) | undefined
const mode = computed(() => props.menuId ? 'Edit Menu' : 'Tambah Menu')
const numericPrice = computed(() => Number(sellingPrice.value.replace(/\./g, '').replace(',', '.')) || 0)
const apiPrice = computed(() => sellingPrice.value.replace(/\./g, '').replace(',', '.'))
function formatPrice() { sellingPrice.value = numericPrice.value ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(numericPrice.value) : sellingPrice.value }
const body = computed(() => ({
  name: name.value.trim(), selling_price: apiPrice.value,
  recipes: rows.value.map(row => ({ ingredient_id: Number(row.ingredientId), quantity: row.quantity }))
}))
const signature = computed(() => JSON.stringify(body.value))
const dirty = computed(() => initialSignature.value !== '' && initialSignature.value !== signature.value)
const validRows = computed(() => rows.value.length > 0 && rows.value.every(row => row.ingredientId && Number(row.quantity) > 0)
  && new Set(rows.value.map(row => row.ingredientId)).size === rows.value.length)
const selectedIngredientCount = computed(() => rows.value.filter(row => row.ingredientId).length)
const canPreview = computed(() => numericPrice.value > 0 && validRows.value)
const canAdd = computed(() => rows.value.length < options.value.length)
const locked = computed(() => saveRequest.pending.value || saveRequest.uncertain.value)
const missingActions = computed(() => missingCostActions(preview.value?.recipes || []))
const ingredientOptions = (key: number) => options.value.filter(option => !rows.value.some(row => row.key !== key && row.ingredientId === String(option.id)))
  .map(option => ({ label: option.name, value: String(option.id) }))
const line = (row: Row) => preview.value?.recipes.find(item => item.ingredient_id === Number(row.ingredientId))
const unit = (row: Row) => options.value.find(item => String(item.id) === row.ingredientId)?.unit || ''

function addRow(ingredientId = '', amount = '') {
  rows.value.push({ key: ++nextKey, ingredientId, quantity: amount })
}
function restore(body: Record<string, unknown>) {
  name.value = String(body.name || '')
  const storedPrice = Number(body.selling_price)
  sellingPrice.value = Number.isFinite(storedPrice) && body.selling_price !== ''
    ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(storedPrice)
    : ''
  rows.value = []
  for (const item of (body.recipes || []) as Array<{ ingredient_id: number, quantity: string }>) addRow(String(item.ingredient_id), String(Number(item.quantity)))
}

onMounted(async () => {
  try {
    options.value = (await request<{ data: Option[] }>('/menus/options')).data
    if (props.menuId) {
      const result = await request<{ data: MenuSummary }>(`/menus/${props.menuId}`)
      restore({ name: result.data.name, selling_price: result.data.selling_price, recipes: result.data.recipes.map(item => ({ ingredient_id: item.ingredient_id, quantity: item.quantity })) })
    } else {
      addRow()
    }
    initialSignature.value = signature.value
  } catch (cause) { loadError.value = apiMessage(cause) }
  if (saveRequest.pendingBody) restore(saveRequest.pendingBody)
  if (saveRequest.uncertain.value) await checkStatus()
  if (disposed || skipGuard) return
  window.addEventListener('beforeunload', beforeUnload)
  const formPath = route.path
  removeRouteGuard = router.beforeEach((to, from) => from.path === formPath ? confirmLeave(to.fullPath) : true)
})
onUnmounted(() => {
  disposed = true
  window.removeEventListener('beforeunload', beforeUnload)
  removeRouteGuard?.()
})
function beforeUnload(event: BeforeUnloadEvent) {
  if (dirty.value || saveRequest.uncertain.value) { event.preventDefault(); event.returnValue = '' }
}
function confirmLeave(path: string): boolean {
  if (path.startsWith('/login') || path.startsWith('/session-expired')) return true
  if (skipGuard || (!dirty.value && !saveRequest.uncertain.value)) return true
  pendingRoute = path
  leaveOpen.value = true
  return false
}
defineExpose({ confirmLeave })
async function leave() {
  skipGuard = true
  leaveOpen.value = false
  await navigateTo(pendingRoute)
}

let timer: ReturnType<typeof setTimeout>
let version = 0
watch(body, () => {
  preview.value = null
  previewError.value = ''
  clearTimeout(timer)
  const current = ++version
  if (!canPreview.value) return
  timer = setTimeout(async () => {
    previewPending.value = true
    try {
      const result = await request<{ data: MenuPreview }>('/menus/preview', {
        method: 'POST', body: { selling_price: apiPrice.value, recipes: body.value.recipes }
      })
      if (current === version) preview.value = result.data
    } catch (cause) { if (current === version) previewError.value = apiMessage(cause) } finally { if (current === version) previewPending.value = false }
  }, 240)
}, { deep: true })

async function save() {
  if (locked.value) return
  if (!name.value.trim() || numericPrice.value <= 0 || !validRows.value) {
    saveRequest.error.value = 'Isi nama, harga jual lebih besar dari nol, dan setidaknya satu baris resep yang valid.'
    return
  }
  const result = await saveRequest.submit<{ data: MenuSummary }>(props.menuId ? `/menus/${props.menuId}` : '/menus', props.menuId ? 'PUT' : 'POST', body.value)
  await finishSave(result)
}
async function finishSave(result: { data: MenuSummary } | null) {
  if (result?.data.id) {
    skipGuard = true
    await navigateTo(`/menus/${result.data.id}`)
  }
}
async function checkStatus() { await finishSave(await saveRequest.reconcile<{ data: MenuSummary }>()) }
async function retrySave() { await finishSave(await saveRequest.retry<{ data: MenuSummary }>(props.menuId ? `/menus/${props.menuId}` : '/menus', props.menuId ? 'PUT' : 'POST')) }
</script>

<template>
  <AppShell :title="mode">
    <div class="menu-page">
      <div class="menu-topline">
        <NuxtLink :to="props.menuId ? `/menus/${props.menuId}` : '/menus'" class="text-link">← {{ props.menuId ? `Detail ${name}` : 'Menu & Resep' }}</NuxtLink><span>{{ props.menuId ? (dirty ? 'Perubahan belum disimpan' : 'Belum ada perubahan') : 'Biaya bahan mengikuti sumber terkini' }}</span>
      </div>
      <div class="menu-mobile-heading">
        <h1>{{ mode }}</h1><p><span class="menu-mobile-heading-copy">Resep dan biaya per gelas</span><span class="menu-tablet-heading-copy">Susun bahan resep dan lihat perhitungan biaya per gelas.</span></p>
      </div>
      <UAlert v-if="loadError" color="error" variant="soft" :description="loadError" class="menu-alert" />
      <div class="menu-form-grid">
        <form class="menu-form-main" @submit.prevent="save">
          <section class="card menu-panel menu-info">
            <h2>Informasi menu</h2><p>Harga jual berlaku per gelas dan harus lebih besar dari nol.</p>
            <div class="menu-info-fields">
              <UFormField label="Nama menu *" name="name" :error="saveRequest.fieldErrors.value.name">
                <UInput v-model="name" variant="none" class="w-full" :ui="{ base: 'field' }" :disabled="locked" />
              </UFormField>
              <UFormField label="Harga jual *" name="selling_price" :error="saveRequest.fieldErrors.value.selling_price">
                <div class="menu-money-input">
                  <span>Rp</span><UInput v-model="sellingPrice" type="text" inputmode="decimal" variant="none" class="w-full" :ui="{ base: 'field' }" :disabled="locked" @blur="formatPrice" />
                </div>
              </UFormField>
            </div>
          </section>
          <section class="card menu-panel menu-recipe">
            <h2>Resep per gelas</h2><p>{{ selectedIngredientCount }} bahan · biaya mengikuti sumber pembelian atau pengolahan terkini.</p>
            <div class="menu-tablet-recipe-head">
              <h2>Bahan resep · {{ selectedIngredientCount }} bahan</h2><p>Jumlah memakai satuan dasar bahan. Biaya satuan dibaca dari sumber terbaru.</p>
            </div>
            <div class="menu-mobile-recipe-head">
              <div><h2>Bahan resep · {{ selectedIngredientCount }} bahan</h2><p>Satuan & biaya otomatis</p></div><UButton label="+ Bahan" color="neutral" variant="outline" :disabled="!canAdd || locked" @click="addRow()" />
            </div>
            <div class="menu-recipe-head">
              <span>BAHAN</span><span>JUMLAH</span><span>SATUAN</span><span>BIAYA/SATUAN</span><span>SUBTOTAL</span>
            </div>
            <div v-for="row in rows" :key="row.key" class="menu-recipe-row">
              <div><USelectMenu v-model="row.ingredientId" value-key="value" :items="ingredientOptions(row.key)" placeholder="Cari bahan..." class="w-full" :disabled="locked" /><small v-if="line(row)?.source_date">{{ line(row)?.source_type === 'processing' ? 'Pengolahan' : 'Pembelian' }} · {{ shortDate(line(row)?.source_date || null) }}</small><small v-else-if="line(row)?.unit_cost === null" class="menu-warning-text">Biaya belum tersedia</small></div>
              <UFormField :name="`recipes.${rows.findIndex(item => item.key === row.key)}.quantity`" :error="saveRequest.fieldErrors.value[`recipes.${rows.findIndex(item => item.key === row.key)}.quantity`]">
                <UInput v-model="row.quantity" type="text" inputmode="decimal" variant="none" class="w-full" :ui="{ base: 'field' }" :disabled="locked" />
              </UFormField>
              <span>{{ unit(row) }}</span><span class="menu-unit-cost">{{ line(row)?.unit_cost ? costPerUnit(line(row)!.unit_cost, unit(row)) : '—' }}</span><span class="menu-subtotal">{{ line(row)?.subtotal ? rupiahFlexible(line(row)!.subtotal) : '—' }}</span>
              <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" :disabled="locked" :aria-label="`Hapus ${options.find(item => String(item.id) === row.ingredientId)?.name || 'bahan'}`" @click="rows.splice(rows.indexOf(row), 1)" />
            </div>
            <UButton label="+ Tambah Bahan" color="neutral" variant="outline" :disabled="!canAdd || locked" class="menu-add-row" @click="addRow()" />
            <p class="menu-recipe-note">
              Bahan yang sudah dipilih tidak ditawarkan lagi. Biaya baris dibaca dari sumber terbaru.
            </p>
          </section>
          <div class="menu-mobile-issues">
            <UAlert v-if="preview?.status === 'INCOMPLETE'" color="warning" variant="soft" :description="`Biaya ${preview.missing_ingredients.join(', ')} belum tersedia. Modal dan laba belum dapat dihitung.`" /><div v-if="missingActions.length" class="menu-repair-links">
              <UButton v-for="action in missingActions" :key="action.to" :to="action.to" :label="action.label" color="warning" variant="link" />
            </div><UAlert v-if="previewError" color="error" variant="soft" :description="previewError" />
          </div>
          <UAlert v-if="saveRequest.error.value" :color="saveRequest.uncertain.value ? 'warning' : 'error'" variant="soft" :description="saveRequest.error.value" class="menu-alert" />
          <div v-if="saveRequest.uncertain.value" class="menu-recovery-actions">
            <UButton label="Periksa status" color="neutral" variant="outline" :loading="saveRequest.pending.value" :disabled="saveRequest.pending.value" @click="checkStatus" /><UButton label="Coba kembali" color="warning" variant="soft" :disabled="saveRequest.pending.value" @click="retrySave" />
          </div>
          <div class="card menu-form-actions">
            <UButton label="Batal" color="neutral" variant="outline" @click="navigateTo(props.menuId ? `/menus/${props.menuId}` : '/menus')" /><UButton type="submit" color="primary" class="app-btn" :label="props.menuId ? 'Simpan Perubahan' : 'Simpan Menu'" :loading="saveRequest.pending.value" :disabled="locked" />
          </div>
        </form>
        <aside class="card menu-panel menu-summary">
          <div class="menu-tablet-summary">
            <h2>Ringkasan biaya</h2><p>{{ selectedIngredientCount }} bahan dalam resep</p><div class="menu-tablet-summary-facts">
              <div><small>Harga jual</small><strong>{{ rupiah(apiPrice || null) }}</strong></div><div><small>Modal / gelas</small><strong>{{ rupiah(preview?.cost ?? null, 2) }}</strong></div><div><small>Laba / gelas</small><strong :class="preview?.status === 'LOSS' ? 'menu-loss-text' : 'menu-profit-text'">{{ signedRupiah(preview?.profit ?? null) }}</strong></div>
            </div><p v-if="preview?.status === 'INCOMPLETE'" class="menu-warning-text">
              Biaya belum lengkap · margin —
            </p><p v-else-if="preview" :class="preview.status === 'LOSS' ? 'menu-loss-text' : 'menu-profit-text'">
              Margin {{ formatPercent(preview.margin_percent) }} · {{ preview.status_label }}
            </p><div class="menu-tablet-summary-bar">
              <span :style="{ width: preview?.cost && numericPrice ? `${Math.min(100, Number(preview.cost) / numericPrice * 100)}%` : '0%' }" />
            </div><small>Pratinjau berubah saat jumlah, bahan, atau harga jual diubah.</small>
          </div>
          <div class="menu-mobile-summary">
            <h2>Ringkasan biaya · {{ selectedIngredientCount }} bahan</h2><div class="menu-mobile-summary-facts">
              <div><small>Harga jual</small><strong>{{ rupiah(apiPrice || null) }}</strong></div><div><small>Modal / gelas</small><strong>{{ rupiah(preview?.cost ?? null, 2) }}</strong></div>
            </div><p v-if="preview?.status === 'INCOMPLETE'" class="menu-warning-text">
              Biaya belum lengkap · laba dan margin —
            </p><p v-else-if="preview" :class="preview.status === 'LOSS' ? 'menu-loss-text' : 'menu-profit-text'">
              {{ preview.status === 'LOSS' ? 'Rugi' : 'Untung' }} {{ signedRupiah(preview.profit) }} · margin {{ formatPercent(preview.margin_percent) }}
            </p><p v-else>
              Lengkapi resep untuk melihat modal.
            </p>
          </div>
          <h2>Ringkasan per gelas</h2><p>Pratinjau berdasarkan biaya bahan saat ini</p><div class="menu-summary-line">
            <span>Jumlah bahan</span><strong>{{ selectedIngredientCount }}</strong>
          </div><div class="menu-summary-line">
            <span>Harga jual</span><strong>{{ rupiah(apiPrice || null) }}</strong>
          </div>
          <div class="card menu-summary-box">
            <h3>Ringkasan keuntungan</h3><template v-if="preview?.status === 'INCOMPLETE'">
              <p class="menu-warning-text">
                Modal —
              </p><p class="menu-warning-text">
                Laba/rugi —
              </p><p class="menu-warning-text">
                Margin — · Biaya belum lengkap
              </p>
            </template><template v-else-if="preview">
              <p>Modal {{ rupiah(preview.cost, 2) }}</p><p :class="preview.status === 'LOSS' ? 'menu-loss-text' : 'menu-profit-text'">
                {{ preview.status === 'LOSS' ? 'Rugi' : 'Laba' }} {{ signedRupiah(preview.profit) }}
              </p><p :class="preview.status === 'LOSS' ? 'menu-loss-text' : 'menu-profit-text'">
                Margin {{ formatPercent(preview.margin_percent) }} · {{ preview.status_label }}
              </p>
            </template><p v-else>
              {{ previewPending ? 'Menghitung biaya...' : 'Lengkapi resep untuk melihat modal.' }}
            </p>
          </div>
          <div v-if="preview?.cost" class="menu-composition">
            <small>Komposisi harga jual</small><div class="menu-composition-bar">
              <span :style="{ width: `${Math.min(100, Number(preview.cost) / numericPrice * 100)}%` }" /><span :style="{ width: `${Math.max(0, 100 - Number(preview.cost) / numericPrice * 100)}%` }" />
            </div><p>Modal {{ formatPercent(String(Number(preview.cost) / numericPrice * 100)) }} <span>Laba {{ formatPercent(preview.margin_percent) }}</span></p>
          </div>
          <UAlert v-if="preview?.status === 'INCOMPLETE'" color="warning" variant="soft" :description="`Biaya ${preview.missing_ingredients.join(', ')} belum tersedia. Modal dan laba belum dapat dihitung.`" class="menu-alert" />
          <div v-if="missingActions.length" class="menu-repair-links">
            <UButton v-for="action in missingActions" :key="action.to" :to="action.to" :label="action.label" color="warning" variant="link" />
          </div>
          <UAlert v-if="previewError" color="error" variant="soft" :description="previewError" class="menu-alert" />
          <UAlert color="info" variant="soft" title="Nilai pratinjau" description="Laba dihitung dari bahan, belum termasuk biaya operasional." class="menu-summary-note" />
        </aside>
      </div>
    </div>
    <UModal v-model:open="leaveOpen" title="Tinggalkan halaman?" :description="saveRequest.uncertain.value ? 'Status penyimpanan belum pasti. Permintaan yang sama dapat diperiksa kembali saat Anda membuka halaman ini.' : 'Perubahan menu belum disimpan. Anda dapat melanjutkan mengedit atau meninggalkan halaman tanpa menyimpan draf.'">
      <template #footer>
        <UButton label="Lanjut mengedit" color="neutral" variant="outline" @click="leaveOpen = false" /><UButton label="Tinggalkan" color="warning" @click="leave" />
      </template>
    </UModal>
  </AppShell>
</template>
