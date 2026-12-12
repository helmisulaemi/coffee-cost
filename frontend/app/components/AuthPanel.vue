<script setup lang="ts">
defineProps<{ title: string, subtitle: string, size?: 'login' | 'forgot' | 'reset' }>()
const colorMode = useColorMode()
function toggleTheme() { colorMode.preference = colorMode.value === 'dark' ? 'light' : 'dark' }
</script>

<template>
  <div class="auth-page" :class="`page-${size || 'login'}`">
    <div class="auth-theme">
      <UColorModeButton class="desktop-theme" />
      <UButton class="mobile-theme" color="neutral" variant="ghost" :label="colorMode.value === 'dark' ? 'Gelap' : 'Terang'" @click="toggleTheme" />
    </div>
    <main class="auth-card" :class="`auth-${size || 'login'}`">
      <BrewLogo />
      <h1>{{ title }}</h1>
      <p class="auth-subtitle">
        {{ subtitle }}
      </p>
      <slot />
    </main>
  </div>
</template>

<style scoped>
.auth-page {
  min-height: 100vh;
  background: var(--soft);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  color: var(--text);
}
.auth-theme {
  position: absolute;
  top: 24px;
  right: 24px;
}
.auth-theme :deep(.desktop-theme) { border: 1px solid var(--field); border-radius: 6px; width: 36px; height: 36px; }
.mobile-theme { display: none; }
.auth-card {
  width: 400px;
  max-width: 100%;
  min-height: 520px;
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 38px 28px 24px;
  background: var(--surface);
  box-shadow: 0 1px 2px #18181b08;
}
.auth-forgot { min-height: 448px; }
.auth-reset { min-height: 576px; }
.auth-card h1 {
  font-size: 22px;
  line-height: 30px;
  font-weight: 600;
  margin: 26px 0 3px;
}
.auth-subtitle {
  font-size: 13px;
  color: var(--muted);
  line-height: 20px;
  margin: 0 0 30px;
}
@media (max-width: 700px) {
  .auth-page {
    display: block;
    padding: 134px 0 130px;
    min-height: 844px;
  }
  .page-forgot { padding-top: 164px; }
  .page-reset { padding-top: 104px; padding-bottom: 100px; }
  .auth-card {
    width: 100%;
    border: 0;
    border-radius: 0;
    box-shadow: none;
    padding: 18px 16px 24px;
    min-height: 580px;
  }
  .auth-forgot { min-height: 490px; }
  .auth-reset { min-height: 640px; }
  .auth-card h1 {
    margin-top: 22px;
  }
  .auth-card :deep(.brew-logo) { justify-content: center; }
  .auth-subtitle {
    margin-bottom: 40px;
  }
  .auth-theme {
    top: 17px;
    right: 15px;
  }
  .desktop-theme { display: none; }
  .mobile-theme { display: block; border: 0; background: none; color: var(--body); font-size: 12px; padding: 7px 4px; }
}
</style>
