<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const route = useRoute()
</script>

<template>
  <MenuForm :menu-id="Number(route.params.id)" />
</template>
