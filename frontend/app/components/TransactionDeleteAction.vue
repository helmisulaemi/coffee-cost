<script setup lang="ts">
import type { TransactionDeletion } from '~/composables/useBrewApi'

const props = defineProps<{
  kind: 'purchase' | 'processing'
  id: number
  name: string
  deletion: TransactionDeletion
}>()
const { request } = useBrewApi()
const toast = useToast()
const open = ref(false)
const pending = ref(false)
const uncertain = ref(false)
const error = ref('')
const currentDeletion = ref(props.deletion)
watch(() => props.deletion, (value) => { currentDeletion.value = value })

const noun = computed(() => props.kind === 'purchase' ? 'Pembelian' : 'Pengolahan')
const path = computed(() => `/${props.kind === 'purchase' ? 'purchases' : 'processings'}/${props.id}`)
const listPath = computed(() => props.kind === 'purchase' ? '/purchases' : '/processings')
const title = computed(() => currentDeletion.value.allowed ? `Hapus ${noun.value.toLowerCase()} ${props.name}?` : `${noun.value} ${props.name} tidak dapat dihapus`)
const description = computed(() => currentDeletion.value.allowed
  ? 'Transaksi akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.'
  : currentDeletion.value.message)

function statusOf(cause: unknown): number | undefined {
  const response = cause as { status?: number, statusCode?: number }
  return response?.status ?? response?.statusCode
}

async function deleted() {
  open.value = false
  toast.add({ title: `${noun.value} berhasil dihapus.`, color: 'success' })
  await navigateTo(listPath.value)
}

async function remove() {
  pending.value = true
  error.value = ''
  uncertain.value = false
  try {
    await request(path.value, { method: 'DELETE' })
    await deleted()
  } catch (cause) {
    const status = statusOf(cause)
    if (status === 404) {
      await deleted()
    } else if (status === 409) {
      currentDeletion.value = { allowed: false, reason: null, message: apiMessage(cause) }
    } else if (status === 401 || status === 403) {
      error.value = apiMessage(cause)
    } else {
      try {
        await request(path.value)
      } catch (check) {
        if (statusOf(check) === 404) {
          await deleted()
          return
        }
      }
      uncertain.value = true
      error.value = 'Penghapusan belum dapat dikonfirmasi. Periksa koneksi, lalu coba lagi dengan transaksi yang sama.'
    }
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <div>
    <UButton
      :label="`Hapus ${noun}`"
      color="error"
      variant="solid"
      class="tx-delete-trigger"
      @click="open = true"
    />
    <UModal v-model:open="open" :title="title" :description="description">
      <template v-if="error" #body>
        <UAlert :color="uncertain ? 'warning' : 'error'" variant="soft" :description="error" />
      </template>
      <template #footer>
        <UButton :label="currentDeletion.allowed ? 'Batal' : 'Tutup'" color="neutral" variant="outline" @click="open = false" />
        <UButton
          v-if="currentDeletion.allowed"
          :label="uncertain ? 'Coba lagi' : `Hapus ${noun}`"
          color="error"
          class="tx-delete-confirm"
          :loading="pending"
          :disabled="pending"
          @click="remove"
        />
      </template>
    </UModal>
  </div>
</template>
