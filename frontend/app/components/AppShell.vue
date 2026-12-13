<script setup lang="ts">
const props = defineProps<{ title: string, action?: boolean, actionTo?: string, actionLabel?: string }>()
const route = useRoute()
const drawer = ref(false)
const tabletExpanded = ref(false)
const { request, token } = useBrewApi()
const { user, refresh } = useBrewUser()
const initials = computed(() => user.value?.name.split(' ').map(part => part[0]).slice(0, 2).join('').toUpperCase() || 'MD')
onMounted(async () => { if (!user.value) { try { await refresh() } catch { /* The API helper handles expired sessions. */ } } })
const nav = [
  { label: 'Dashboard', icon: 'i-lucide-house', path: '/' },
  { label: 'Data Bahan', icon: 'i-lucide-package', path: '/ingredients' },
  { label: 'Pembelian Bahan', icon: 'i-lucide-shopping-basket', path: '/purchases' },
  { label: 'Pengolahan Bahan', icon: 'i-lucide-arrow-left-right', path: '/processings' },
  { label: 'Menu & Resep', icon: 'i-lucide-coffee', path: '/menus' },
  { label: 'Pengaturan', icon: 'i-lucide-settings', path: '/settings' }
]
const filter = ref('')
const visibleNav = computed(() =>
  nav.filter(item => item.label.toLowerCase().includes(filter.value.toLowerCase()))
)
async function logout() {
  try {
    await request('/logout', { method: 'POST' })
  } catch {
    /* Clear local session even if offline. */
  }
  token.value = null
  user.value = null
  await navigateTo('/login')
}
function toggleNavigation() {
  if (import.meta.client && window.matchMedia('(min-width: 701px) and (max-width: 980px)').matches) tabletExpanded.value = !tabletExpanded.value
  else drawer.value = !drawer.value
}
watch(
  () => route.fullPath,
  () => {
    drawer.value = false
    tabletExpanded.value = false
  }
)
</script>

<template>
  <div class="shell">
    <aside class="sidebar" :class="{ 'open': drawer, 'tablet-expanded': tabletExpanded }">
      <div class="sidebar-head">
        <span class="tablet-brand">B</span>
        <BrewLogo />
        <p>{{ user?.shop_name || 'Kedai Mas Dimas' }}</p>
        <UButton class="mobile-drawer-close" color="neutral" variant="ghost" icon="i-lucide-x" aria-label="Tutup navigasi" @click="drawer = false" />
      </div>
      <div class="sidebar-search">
        <UInput
          v-model="filter"
          variant="none"
          class="w-full"
          :ui="{ base: 'field' }"
          placeholder="Cari halaman..."
          aria-label="Cari halaman"
        />
      </div>
      <nav aria-label="Navigasi utama">
        <div class="nav-heading">
          OVERVIEW
        </div>
        <template v-for="(item, index) in visibleNav" :key="item.label">
          <div v-if="index === 1" class="nav-heading">
            MANAJEMEN
          </div>
          <div v-if="item.path === '/settings'" class="nav-heading">
            PENGATURAN
          </div>
          <NuxtLink
            v-if="item.path"
            :to="item.path"
            class="nav-item"
            :class="{
              active:
                (item.path === '/ingredients' && route.path.startsWith('/ingredients'))
                || (item.path === '/purchases' && route.path.startsWith('/purchases'))
                || (item.path === '/processings' && route.path.startsWith('/processings'))
                || (item.path === '/menus' && route.path.startsWith('/menus'))
                || (item.path === '/settings' && route.path.startsWith('/settings'))
                || (item.path === '/' && route.path === '/')
            }"
          ><UIcon :name="item.icon" /><span>{{ item.label }}</span></NuxtLink>
          <span
            v-else
            class="nav-item unavailable"
            :title="`${item.label} belum tersedia`"
          ><UIcon :name="item.icon" /><span>{{ item.label }}</span></span>
        </template>
      </nav>
      <div class="sidebar-footer">
        <div class="avatar">
          {{ initials }}
        </div>
        <div><strong>{{ user?.name || 'Mas Dimas' }}</strong><small>Pemilik kedai</small></div>
        <UButton class="icon-button" color="neutral" variant="ghost" icon="i-lucide-log-out" title="Keluar" aria-label="Keluar" @click="logout" />
      </div>
    </aside>
    <button
      v-if="drawer || tabletExpanded"
      class="drawer-backdrop"
      aria-label="Tutup navigasi"
      @click="drawer = false; tabletExpanded = false"
    />
    <div class="shell-main">
      <header class="topbar">
        <UButton
          class="icon-button menu-trigger"
          color="neutral"
          variant="ghost"
          icon="i-lucide-menu"
          aria-label="Buka navigasi"
          :aria-expanded="drawer || tabletExpanded"
          @click="toggleNavigation"
        /><span>{{ props.title }}</span>
        <div class="topbar-actions">
          <UButton v-if="action" :to="actionTo || '/ingredients/create'" color="primary" icon="i-lucide-plus" class="app-btn" :label="actionLabel || 'Tambah Bahan'" />
          <div class="avatar mobile-avatar">
            {{ initials }}
          </div>
        </div>
      </header>
      <main class="content">
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped>
.shell {
  min-height: 100vh;
  display: flex;
  background: var(--surface);
  color: var(--text);
}
.sidebar {
  width: 256px;
  flex: none;
  position: sticky;
  top: 0;
  height: 100vh;
  background: var(--soft);
  border: 1px solid var(--border);
  display: flex;
  flex-direction: column;
}
.sidebar-head {
  padding: 20px 20px 0;
}
.tablet-brand { display: none; }
.mobile-drawer-close { display: none; }
.sidebar-head p {
  font-size: 12px;
  color: var(--muted);
  margin: 4px 0 0;
}
.sidebar-search {
  padding: 23px 12px 15px;
}
.sidebar-search .field {
  height: 36px;
}
.sidebar nav {
  padding: 0 20px;
  flex: 1;
}
.nav-heading {
  color: var(--muted);
  font-size: 11px;
  margin: 14px 0 5px;
  text-transform: uppercase;
}
.nav-heading:not(:first-child) {
  margin-top: 26px;
}
.nav-item {
  height: 40px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 12px;
  border-radius: 6px;
  font-size: 14px;
  color: var(--body);
}
.nav-item .iconify {
  font-size: 18px;
  flex: none;
}
.nav-item.active {
  background: #e4e4e7;
  color: var(--text);
}
.dark .sidebar { background: #27272a; }
.dark .nav-item.active { background: #3f3f46; }
.dark .avatar { background: #3f3f46; color: #fafafa; }
.nav-item.unavailable {
  cursor: default;
}
.nav-item.unavailable:hover {
  background: var(--accent);
}
.sidebar-footer {
  border-top: 1px solid var(--border);
  padding: 20px 16px;
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 14px;
}
.sidebar-footer strong {
  display: block;
  font-weight: 500;
}
.sidebar-footer small {
  font-size: 12px;
  color: var(--muted);
}
.sidebar-footer .icon-button {
  margin-left: auto;
}
.avatar {
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  width: 36px;
  height: 36px;
  background: #e4e4e7;
  color: #3f3f46;
  font-size: 13px;
  flex: none;
}
.shell-main {
  min-width: 0;
  flex: 1;
}
.topbar {
  height: 64px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 0 24px;
  font-size: 16px;
}
.topbar-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-left: auto;
}
.topbar-actions .app-btn {
  min-width: 196px;
}
.content {
  padding: 24px;
}
.mobile-avatar {
  display: none;
}
.drawer-backdrop {
  display: none;
}
@media (min-width: 701px) and (max-width: 980px) {
  .content { padding: 20px; }
  .sidebar { width: 64px; }
  .sidebar-head { display: flex; justify-content: center; padding: 24px 0 80px; }
  .tablet-brand { display: block; color: var(--brand-dark); font-size: 18px; font-weight: 700; }
  .sidebar-head :deep(.brew-logo), .sidebar-head p, .sidebar-search, .nav-heading, .nav-item span:not(.iconify), .sidebar-footer > div:not(.avatar), .sidebar-footer > button { display: none; }
  .sidebar nav { padding: 0 8px; }
  .nav-item { height: 44px; justify-content: center; padding: 0; margin-bottom: 8px; background: var(--surface); }
  .nav-item .iconify { font-size: 20px; }
  .sidebar-footer { justify-content: center; padding: 18px 0; }
  .topbar-actions .app-btn { display: none; }
  .mobile-avatar { display: flex; width: 32px; height: 32px; }
  .sidebar.tablet-expanded { position: fixed; z-index: 31; width: 256px; }
  .sidebar.tablet-expanded .sidebar-head { display: block; padding: 20px 20px 0; }
  .sidebar.tablet-expanded .tablet-brand { display: none; }
  .sidebar.tablet-expanded .sidebar-head :deep(.brew-logo) { display: flex; }
  .sidebar.tablet-expanded .sidebar-head p, .sidebar.tablet-expanded .nav-heading, .sidebar.tablet-expanded .sidebar-footer > div:not(.avatar) { display: block; }
  .sidebar.tablet-expanded .nav-item span:not(.iconify), .sidebar.tablet-expanded .sidebar-footer > button { display: inline; }
  .sidebar.tablet-expanded .sidebar-search { display: block; }
  .sidebar.tablet-expanded nav { padding: 0 20px; }
  .sidebar.tablet-expanded .nav-item { display: flex; justify-content: flex-start; padding: 0 12px; background: transparent; margin-bottom: 0; }
  .sidebar.tablet-expanded .nav-item.active { background: var(--accent); }
  .sidebar.tablet-expanded .sidebar-footer { justify-content: flex-start; padding: 20px 16px; }
  .sidebar.tablet-expanded .sidebar-footer > div:not(.avatar) { display: block; }
  .drawer-backdrop { display: block; position: fixed; z-index: 20; inset: 0; background: #0006; border: 0; }
}
@media (max-width: 700px) {
  .sidebar {
    width: min(300px, 85vw);
    position: fixed;
    z-index: 30;
    transform: translateX(-100%);
    transition: transform 0.2s;
    box-shadow: 4px 0 18px #0001;
  }
  .sidebar.open {
    transform: none;
  }
  .sidebar-head { position: relative; padding: 22px 20px 0; }
  .sidebar-head :deep(.brew-logo img), .sidebar-head p, .nav-heading, .nav-item .iconify { display: none; }
  .mobile-drawer-close { display: flex; position: absolute; right: 14px; top: 16px; }
  .sidebar-search { padding: 34px 16px 12px; }
  .sidebar-search .field { min-height: 44px; }
  .sidebar nav { padding: 0 16px; }
  .nav-item { height: 56px; padding: 0 14px; font-size: 14px; }
  .sidebar-footer { margin: 0 16px 16px; border: 0; background: var(--soft); border-radius: 8px; padding: 12px; }
  .drawer-backdrop {
    display: block;
    position: fixed;
    z-index: 20;
    inset: 0;
    background: #0006;
    border: 0;
  }
  .topbar {
    height: 56px;
    padding: 0 16px;
    gap: 16px;
  }
  .topbar-actions .app-btn,
  .topbar-actions :deep(.u-color-mode-button) {
    display: none;
  }
  .mobile-avatar {
    display: flex;
    width: 32px;
    height: 32px;
  }
  .content {
    padding: 16px;
  }
  .sidebar nav {
    overflow-y: auto;
  }
}
</style>
