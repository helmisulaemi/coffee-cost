<script setup lang="ts">
import type { MenuSummary } from '~/composables/useBrewApi'

defineProps<{ status: MenuSummary['status'] }>()
const labels = { PROFIT: 'Untung', LOSS: 'Rugi', BREAK_EVEN: 'Impas', INCOMPLETE: 'Belum Lengkap' }
const colors = { PROFIT: 'success', LOSS: 'error', BREAK_EVEN: 'neutral', INCOMPLETE: 'warning' } as const
</script>

<template>
  <UBadge :color="colors[status]" variant="soft" :label="labels[status]" class="menu-badge" />
</template>
