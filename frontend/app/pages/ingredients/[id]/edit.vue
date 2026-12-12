<script setup lang="ts">
import type { Ingredient } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const route = useRoute()
const { request } = useBrewApi()
const ingredient = ref<Ingredient | null>(null)
const error = ref('')
onMounted(async () => {
  try {
    ingredient.value = (await request<{ data: Ingredient }>(`/ingredients/${route.params.id}`)).data
  } catch (e) {
    error.value = apiMessage(e)
  }
})
</script>

<template>
  <AppShell title="Edit Bahan">
    <div class="form-page">
      <NuxtLink to="/ingredients" class="text-link back">← Kembali ke Data Bahan</NuxtLink><IngredientForm v-if="ingredient" :ingredient="ingredient" />
      <p v-else-if="error" class="alert error">
        {{ error }}
      </p>
      <p v-else class="hint">
        Memuat bahan...
      </p>
    </div>
  </AppShell>
</template>

<style scoped>
.back {
  display: inline-block;
  font-size: 13px;
  margin: 0 0 42px;
}
@media (max-width: 700px) {
  .back {
    display: none;
  }
}
</style>
