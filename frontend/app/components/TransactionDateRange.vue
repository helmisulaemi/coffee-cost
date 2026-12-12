<script setup lang="ts">
import type { DateValue } from '@internationalized/date'
import { parseDate } from '@internationalized/date'

type CalendarRange = { start: DateValue | undefined, end: DateValue | undefined }

const from = defineModel<string>('from', { default: '' })
const to = defineModel<string>('to', { default: '' })
const open = ref(false)
const selection = shallowRef<CalendarRange | null>(null)

watch([from, to], ([start, end]) => {
  selection.value = start || end
    ? { start: start ? parseDate(start) : undefined, end: end ? parseDate(end) : undefined }
    : null
}, { immediate: true })

const label = computed(() => {
  if (from.value && to.value) return `${shortDate(from.value)} – ${shortDate(to.value)}`
  if (from.value) return `Mulai ${shortDate(from.value)}`
  return 'Semua tanggal'
})

function updateSelection(value: CalendarRange | null) {
  selection.value = value
  from.value = value?.start?.toString() || ''
  to.value = value?.end?.toString() || ''
  if (value?.start && value.end) open.value = false
}

function clear() {
  selection.value = null
  from.value = ''
  to.value = ''
  open.value = false
}
</script>

<template>
  <UPopover v-model:open="open" :content="{ align: 'start', side: 'bottom', sideOffset: 6 }">
    <UButton
      color="neutral"
      variant="outline"
      trailing-icon="i-lucide-calendar-days"
      class="tx-date-trigger"
      :label="label"
      :aria-label="`Rentang tanggal: ${label}`"
    />
    <template #content>
      <div class="tx-calendar-panel">
        <UCalendar
          :model-value="selection"
          range
          :number-of-months="1"
          color="primary"
          @update:model-value="updateSelection"
        />
        <div class="tx-calendar-actions">
          <UButton color="neutral" variant="ghost" label="Hapus rentang" size="sm" :disabled="!from && !to" @click="clear" />
        </div>
      </div>
    </template>
  </UPopover>
</template>
