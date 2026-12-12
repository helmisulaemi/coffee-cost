<script setup lang="ts">
const route = useRoute()
</script>

<template>
  <nav class="settings-tabs" aria-label="Pengaturan akun">
    <NuxtLink to="/settings" :class="{ active: route.path === '/settings' }">Profil</NuxtLink><NuxtLink to="/settings/password" :class="{ active: route.path === '/settings/password' }">Kata Sandi</NuxtLink>
  </nav>
</template>
