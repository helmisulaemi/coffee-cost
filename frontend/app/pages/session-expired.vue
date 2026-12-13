<script setup lang="ts">
const route = useRoute()
const redirect = computed(() => typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') && !route.query.redirect.startsWith('//') ? route.query.redirect : '/')
const loginTo = computed(() => `/login?redirect=${encodeURIComponent(redirect.value)}`)
</script>

<template>
  <ErrorScreen :code="419" title="Sesi berakhir" description="Masuk kembali untuk melanjutkan dengan aman." note="Jika ada permintaan tersimpan yang belum terkonfirmasi, statusnya akan diperiksa sebelum mencoba lagi." action-label="Masuk Kembali" :action-to="loginTo" />
</template>
