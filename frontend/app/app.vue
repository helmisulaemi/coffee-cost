<script setup lang="ts">
import { id } from '@nuxt/ui/locale'

useHead({ htmlAttrs: { lang: 'id' }, link: [{ rel: 'icon', href: '/brand-cup.svg' }] })
useSeoMeta({ title: 'BrewCost', description: 'Kelola biaya bahan dan keuntungan menu kedai.' })
</script>

<template>
  <UApp :locale="id">
    <NuxtPage />
  </UApp>
</template>
