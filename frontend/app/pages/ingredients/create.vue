<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
</script>

<template>
  <AppShell title="Tambah Bahan">
    <div class="form-page">
      <NuxtLink to="/ingredients" class="text-link back">← Kembali ke Data Bahan</NuxtLink><IngredientForm />
    </div>
  </AppShell>
</template>

<style scoped>
.back {
  display: inline-block;
  font-size: 13px;
  margin: 0 0 42px;
}
.form-page {
  padding: 0;
}
@media (max-width: 700px) {
  .back {
    display: none;
  }
}
</style>
