<script setup lang="ts">
import type { BrewUser } from '~/composables/useBrewApi'

definePageMeta({ middleware: 'auth' })
const { user, refresh, setUser } = useBrewUser()
const saveRequest = useIdempotentSave('profile')
const toast = useToast()
const name = ref('')
const email = ref('')
const shopName = ref('')
const theme = ref<'light' | 'dark' | 'system'>('system')
const loadError = ref('')
const themes = [{ label: 'Terang', value: 'light' }, { label: 'Gelap', value: 'dark' }, { label: 'Sistem', value: 'system' }]
onMounted(async () => {
  try {
    await refresh()
    name.value = user.value?.name || ''
    email.value = user.value?.email || ''
    shopName.value = user.value?.shop_name || ''
    theme.value = user.value?.theme_preference || 'system'
    if (saveRequest.pendingBody) {
      name.value = String(saveRequest.pendingBody.name || '')
      email.value = String(saveRequest.pendingBody.email || '')
      shopName.value = String(saveRequest.pendingBody.shop_name || '')
      theme.value = saveRequest.pendingBody.theme_preference as typeof theme.value
    }
  } catch (cause) { loadError.value = apiMessage(cause) }
})
async function save() {
  if (!name.value.trim() || !email.value.trim()) { saveRequest.error.value = 'Nama dan email wajib diisi.'; return }
  const result = await saveRequest.submit<BrewUser>('/user/profile', 'PATCH', {
    name: name.value, email: email.value, shop_name: shopName.value, theme_preference: theme.value
  })
  if (result) { setUser(result); toast.add({ title: 'Profil berhasil disimpan', color: 'success' }) }
}
</script>

<template>
  <AppShell title="Pengaturan">
    <div class="menu-page settings-page">
      <div class="menu-heading">
        <h1><span class="settings-desktop-copy">Pengaturan akun</span><span class="settings-mobile-copy">Profil</span></h1><p><span class="settings-desktop-copy">Kelola identitas pengguna dan tampilan BrewCost.</span><span class="settings-mobile-copy">Informasi akun dan kedai.</span></p>
      </div><SettingsTabs />
      <UAlert v-if="loadError" color="error" variant="soft" :description="loadError" class="menu-alert" />
      <div class="settings-grid">
        <form class="card settings-profile" @submit.prevent="save">
          <div class="settings-card-body">
            <h2>Profil pengguna</h2><p>Informasi ini digunakan untuk akun dan kedai Anda.</p><div class="settings-identity">
              <div class="avatar">
                {{ user?.name?.split(' ').map(part => part[0]).slice(0, 2).join('').toUpperCase() || 'MD' }}
              </div><div><strong>{{ user?.name || 'Pengguna' }}</strong><span>Pemilik {{ user?.shop_name || 'kedai' }}</span></div>
            </div>
            <UFormField label="Nama *" name="name" :error="saveRequest.fieldErrors.value.name">
              <UInput v-model="name" variant="none" class="w-full" :ui="{ base: 'field' }" />
            </UFormField><UFormField label="Email *" name="email" :error="saveRequest.fieldErrors.value.email">
              <UInput v-model="email" type="email" variant="none" class="w-full" :ui="{ base: 'field' }" />
            </UFormField><UFormField label="Nama kedai" name="shop_name" :error="saveRequest.fieldErrors.value.shop_name">
              <UInput v-model="shopName" variant="none" class="w-full" :ui="{ base: 'field' }" />
            </UFormField><p class="settings-hint">
              Email dipakai untuk masuk. Nama kedai ditampilkan di sidebar.
            </p><UAlert v-if="saveRequest.error.value" :color="saveRequest.uncertain.value ? 'warning' : 'error'" variant="soft" :description="saveRequest.error.value" class="menu-alert" />
          </div><div class="settings-form-actions">
            <UButton type="submit" label="Simpan Profil" color="primary" class="app-btn" :loading="saveRequest.pending.value" :disabled="saveRequest.pending.value" />
          </div>
        </form>
        <aside class="card settings-side">
          <h2>Tampilan</h2><p>Pilih tema antarmuka.</p><URadioGroup v-model="theme" :items="themes" value-key="value" class="settings-theme" /><small>Pilihan tampilan tersimpan untuk sesi berikutnya.</small>
        </aside>
      </div>
    </div>
  </AppShell>
</template>
