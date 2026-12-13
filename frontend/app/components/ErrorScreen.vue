<script setup lang="ts">
defineProps<{ code: 403 | 404 | 419 | 500, title: string, description: string, note: string, actionLabel: string, actionTo?: string }>()
defineEmits<{ action: [] }>()
</script>

<template>
  <main class="error-screen">
    <div class="error-screen-content">
      <div class="error-screen-brand">
        <BrewLogo />
      </div>
      <strong class="error-screen-code" :class="`error-screen-code-${code}`">{{ code }}</strong>
      <h1>{{ title }}</h1>
      <p>{{ description }}</p>
      <small>{{ note }}</small>
      <UButton v-if="actionTo" :to="actionTo" :label="actionLabel" color="primary" class="app-btn error-screen-action" />
      <UButton v-else :label="actionLabel" color="primary" class="app-btn error-screen-action" @click="$emit('action')" />
    </div>
  </main>
</template>

<style scoped>
.error-screen { min-height: 100vh; background: var(--surface); color: var(--text); display: flex; align-items: flex-start; justify-content: center; text-align: center; padding: 276px 16px 40px; }
.error-screen-content { width: 100%; max-width: 520px; }
.error-screen-brand { display: flex; justify-content: center; margin-bottom: 36px; }
.error-screen-code { display: block; color: #92400e; font-size: 36px; line-height: 46px; font-weight: 600; }
.error-screen-code-404 { color: var(--muted); }
.error-screen-code-500 { color: #b91c1c; }
h1 { font-size: 24px; line-height: 32px; font-weight: 600; margin: 16px 0 18px; }
p { font-size: 16px; line-height: 24px; color: var(--body); margin: 0; }
small { display: block; font-size: 13px; line-height: 20px; color: var(--muted); margin: 28px 0 52px; }
.error-screen-action { min-width: 160px; }
@media (max-width: 700px) {
  .error-screen { min-height: 844px; display: block; padding: 38px 16px 40px; }
  .error-screen-content { max-width: none; }
  .error-screen-brand { margin-bottom: 158px; }
  .error-screen-brand :deep(.brew-logo img) { display: none; }
  .error-screen-brand :deep(.brew-logo) { font-size: 16px; }
  .error-screen-code { font-size: 32px; line-height: 40px; }
  h1 { font-size: 20px; line-height: 28px; margin: 8px 0 12px; }
  p { font-size: 14px; line-height: 20px; }
  small { margin: 14px 0 0; min-height: 100px; font-size: 12px; }
  .error-screen-action { display: flex; width: 100%; height: 44px; margin-top: 78px; }
}
</style>
