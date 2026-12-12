<script setup lang="ts">
const props = defineProps<{ title: string, action?: boolean, actionTo?: string, actionLabel?: string }>()
const route = useRoute()
const drawer = ref(false)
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
watch(
  () => route.fullPath,
  () => {
    drawer.value = false
  }
)
</script>

<template>
  <div class="shell">
    <aside class="sidebar" :class="{ open: drawer }">
      <div class="sidebar-head">
        <BrewLogo />
        <p>{{ user?.shop_name || 'Kedai Mas Dimas' }}</p>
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
      v-if="drawer"
      class="drawer-backdrop"
      aria-label="Tutup navigasi"
      @click="drawer = false"
    />
    <div class="shell-main">
      <header class="topbar">
        <UButton
          class="icon-button menu-trigger"
          color="neutral"
          variant="ghost"
          icon="i-lucide-menu"
          aria-label="Buka navigasi"
          @click="drawer = !drawer"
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
@media (max-width: 700px) {
  .sidebar {
    position: fixed;
    z-index: 30;
    transform: translateX(-100%);
    transition: transform 0.2s;
    box-shadow: 4px 0 18px #0001;
  }
  .sidebar.open {
    transform: none;
  }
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
