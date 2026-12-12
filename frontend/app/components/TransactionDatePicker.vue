<script setup lang="ts">
import type { DateValue } from '@internationalized/date'
import { parseDate, today } from '@internationalized/date'

const props = defineProps<{ label: string, noFuture?: boolean }>()
const model = defineModel<string>({ default: '' })
const open = ref(false)
const selection = shallowRef<DateValue | undefined>()

watch(model, (date) => {
  selection.value = /^\d{4}-\d{2}-\d{2}$/.test(date) ? parseDate(date) : undefined
}, { immediate: true })

function select(value: unknown) {
  const date = value && typeof value === 'object' && !Array.isArray(value) && 'calendar' in value ? value as DateValue : undefined
  selection.value = date
  model.value = date?.toString() || ''
  if (date) open.value = false
}
</script>

<template>
  <UPopover v-model:open="open" :content="{ align: 'start', side: 'bottom', sideOffset: 6 }">
    <UButton
      type="button"
      color="neutral"
      variant="outline"
      trailing-icon="i-lucide-calendar-days"
      class="tx-date-input"
      :class="{ 'tx-date-input-empty': !model }"
      :label="model ? shortDate(model) : 'Pilih tanggal'"
      :aria-label="`${props.label}: ${model ? shortDate(model) : 'Pilih tanggal'}`"
    />
    <template #content>
      <div class="tx-calendar-panel">
        <UCalendar
          :model-value="selection"
          :max-value="props.noFuture ? today('Asia/Jakarta') : undefined"
          color="primary"
          @update:model-value="select"
        />
      </div>
    </template>
  </UPopover>
</template>
