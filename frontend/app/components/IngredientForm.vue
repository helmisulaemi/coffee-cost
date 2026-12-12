<script setup lang="ts">
import type { Ingredient } from '~/composables/useBrewApi'

const props = defineProps<{ ingredient?: Ingredient }>()
const { request } = useBrewApi()
const name = ref(props.ingredient?.name || '')
const type = ref(props.ingredient?.type || 'raw')
const unit = ref(props.ingredient?.unit || 'gram')
const pending = ref(false)
const error = ref('')
const uncertain = ref(false)
const retryKey = ref('')
const retryPayload = ref('')
const storageKey = `ingredient-submission:${props.ingredient?.id || 'new'}`
onMounted(() => {
  try {
    const saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null') as { key: string, payload: string } | null
    if (saved) {
      retryKey.value = saved.key
      retryPayload.value = saved.payload
    }
  } catch { /* A corrupt draft should not prevent editing. */ }
})
function clearRetry() {
  retryKey.value = ''
  retryPayload.value = ''
  sessionStorage.removeItem(storageKey)
}
const locked = computed(() => !!props.ingredient?.is_referenced)
const typeItems = [{ label: 'Bahan baku', value: 'raw' }, { label: 'Bahan olahan', value: 'processed' }]
const unitItems = [{ label: 'gram', value: 'gram' }, { label: 'ml', value: 'ml' }, { label: 'pcs', value: 'pcs' }]
watch(
  () => props.ingredient,
  (item) => {
    if (item) {
      name.value = item.name
      type.value = item.type
      unit.value = item.unit
    }
  }
)
async function submit() {
  error.value = ''
  if (!name.value.trim()) {
    error.value = 'Nama bahan wajib diisi.'
    return
  }
  pending.value = true
  uncertain.value = false
  const path = props.ingredient ? `/ingredients/${props.ingredient.id}` : '/ingredients'
  const body = { name: name.value.trim(), type: type.value, unit: unit.value }
  const payload = JSON.stringify(body)
  if (payload !== retryPayload.value) {
    retryPayload.value = payload
    retryKey.value = crypto.randomUUID()
  }
  sessionStorage.setItem(storageKey, JSON.stringify({ key: retryKey.value, payload }))
  try {
    const result = await request<{ data: Ingredient }>(
      path,
      {
        method: props.ingredient ? 'PUT' : 'POST',
        headers: { 'Idempotency-Key': retryKey.value },
        body
      }
    )
    clearRetry()
    await navigateTo(`/ingredients/${result.data.id}`)
  } catch (e) {
    const status = e as { status?: number, statusCode?: number }
    if (status.status || status.statusCode) {
      clearRetry()
      error.value = apiMessage(e)
    } else {
      try {
        const result = await request<{ state: string, status_code?: number, response?: { data?: Ingredient } }>(`/idempotency-requests/${retryKey.value}`)
        if (result.state === 'confirmed' && result.response?.data?.id) {
          clearRetry()
          await navigateTo(`/ingredients/${result.response.data.id}`)
          return
        }
      } catch { /* Status may also be unreachable while offline. */ }
      uncertain.value = true
      error.value = 'Status penyimpanan belum dapat dipastikan. Periksa koneksi, lalu coba lagi. Permintaan yang sama tidak akan membuat data ganda.'
    }
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <form class="ingredient-form card" :class="{ editing: ingredient }" @submit.prevent="submit">
    <div class="form-body">
      <h2 class="desktop-copy">
        Informasi bahan
      </h2>
      <h2 class="mobile-copy">
        {{ ingredient ? ingredient.name : 'Bahan baru' }}
      </h2>
      <p class="sub desktop-copy">
        {{
          ingredient
            ? 'Perbarui informasi bahan. Perubahan biaya dicatat lewat pembelian.'
            : 'Tambahkan nama, jenis, dan satuan bahan yang digunakan kedai.'
        }}
      </p>
      <p class="sub mobile-copy">
        {{
          ingredient
            ? 'Jenis dan satuan terkunci karena bahan ini sudah digunakan.'
            : 'Biaya dihitung dari pembelian atau pengolahan, bukan diisi di sini.'
        }}
      </p>
      <div class="field-block">
        <label class="field-label" for="name">Nama bahan<span class="desktop-copy"> *</span></label><UInput variant="none"
                                                                                                            id="name"
                                                                                                            v-model="name"
                                                                                                            class="w-full"
                                                                                                            :ui="{ base: 'field' }"
                                                                                                            maxlength="100"
                                                                                                            placeholder="Nama bahan"
                                                                                                            required
        />
      </div>
      <div class="field-block">
        <label class="field-label" for="type">Jenis<span class="desktop-copy"> *</span></label><USelect variant="none" id="type" v-model="type" :items="typeItems" class="w-full" :ui="{ base: 'field' }" :disabled="locked" />
      </div>
      <div class="field-block">
        <label class="field-label" for="unit">Satuan<span class="desktop-copy"> *</span></label><USelect variant="none" id="unit" v-model="unit" :items="unitItems" class="w-full" :ui="{ base: 'field' }" :disabled="locked" />
      </div>
      <p v-if="locked" class="hint locked desktop-copy">
        Jenis dan satuan terkunci karena {{ ingredient?.name }} sudah dipakai dalam pembelian dan
        resep.
      </p>
      <UAlert v-if="!ingredient" class="desktop-info" color="info" variant="soft" icon="i-lucide-info" description="Biaya dihitung dari pembelian atau pengolahan, bukan diisi di sini." />
      <div class="form-note mobile-copy">
        <strong>{{ ingredient ? 'Biaya tidak diedit di sini' : 'Langkah berikutnya' }}</strong>
        <p v-if="ingredient">
          Biaya saat ini {{ costLabel(ingredient) }}.<br><span class="text-link">Sumber: {{ ingredient.cost_source?.toLowerCase() || 'belum tersedia' }}
            {{ shortDate(ingredient.cost_date) }}.</span>
        </p>
        <p v-else>
          Setelah menyimpan, catat pembelian atau pengolahan untuk
          <span class="text-link">menentukan biaya satuan bahan ini.</span>
        </p>
      </div>
      <UAlert v-if="error" :color="uncertain ? 'warning' : 'error'" variant="soft" icon="i-lucide-circle-alert" :description="error" />
    </div>
    <div class="form-actions">
      <UButton
        :to="ingredient ? `/ingredients/${ingredient.id}` : '/ingredients'"
        class="app-btn secondary"
        color="neutral"
        variant="outline"
        label="Batal"
      /><UButton type="submit" class="app-btn" color="primary" :loading="pending" :disabled="pending" :label="ingredient ? 'Simpan Perubahan' : 'Simpan Bahan'" />
    </div>
  </form>
</template>

<style scoped>
.ingredient-form {
  width: 720px;
  max-width: 100%;
  min-height: 550px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.form-body {
  padding: 20px 24px;
  flex: 1;
}
.form-body h2 {
  font-size: 16px;
  font-weight: 500;
  line-height: 24px;
  margin: 0;
}
.sub {
  font-size: 12px;
  color: var(--muted);
  line-height: 20px;
  margin: 5px 0 24px;
}
.field-block {
  margin-bottom: 24px;
}
.field-block .field {
  height: 36px;
}
.desktop-info {
  margin-top: 32px;
  min-height: 64px;
  align-items: flex-start;
}
.mobile-copy {
  display: none;
}
.form-note {
  background: var(--soft);
  border: 1px solid var(--border);
  border-radius: 6px;
  padding: 16px;
  font-size: 13px;
  line-height: 20px;
  margin-top: 28px;
}
.form-note strong {
  font-size: 14px;
}
.form-note p {
  margin: 10px 0 0;
  color: var(--body);
}
.locked {
  margin: -10px 0 0;
}
.form-actions {
  border-top: 1px solid var(--border);
  padding: 16px 24px;
  display: flex;
  justify-content: space-between;
  gap: 8px;
}
.form-actions .secondary {
  width: 140px;
}
.form-actions button {
  width: 176px;
}
@media (max-width: 700px) {
  .ingredient-form {
    width: auto;
    min-height: 0;
    border: 0;
    border-radius: 0;
    display: block;
  }
  .form-body {
    padding: 0;
  }
  .desktop-copy,
  .desktop-info {
    display: none;
  }
  .mobile-copy {
    display: block;
  }
  .form-body h2 {
    font-size: 18px;
    font-weight: 600;
  }
  .sub {
    margin: 4px 0 10px;
  }
  .field-block {
    margin-bottom: 20px;
  }
  .field-block .field {
    height: 44px;
  }
  .form-note {
    margin-top: 38px;
    min-height: 150px;
    padding: 16px;
  }
  .form-actions {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 5;
    background: var(--surface);
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
    border: 1px solid var(--border);
  }
  .form-actions .secondary {
    display: none;
  }
  .form-actions .app-btn {
    width: 100%;
  }
}
@media (max-width: 700px) {
  .editing .sub {
    margin-bottom: 26px;
  }
}
</style>
