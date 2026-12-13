<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const saveRequest = useIdempotentSave('password', { persistBody: false })
const toast = useToast()
const currentPassword = ref('')
const password = ref('')
const confirmation = ref('')
const visible = reactive({ current: false, next: false, confirm: false })
async function save() {
  if (!currentPassword.value || password.value.length < 8 || password.value !== confirmation.value) {
    saveRequest.error.value = 'Isi kata sandi saat ini, gunakan minimal 8 karakter, dan pastikan konfirmasi sama.'
    return
  }
  const result = await saveRequest.submit<{ message: string }>('/user/password', 'PUT', {
    current_password: currentPassword.value, password: password.value, password_confirmation: confirmation.value
  })
  if (result) {
    currentPassword.value = ''
    password.value = ''
    confirmation.value = ''
    toast.add({ title: result.message, color: 'success' })
  }
}
</script>

<template>
  <AppShell title="Pengaturan">
    <div class="menu-page settings-page">
      <div class="menu-heading">
        <h1><span class="settings-desktop-copy">Pengaturan akun</span><span class="settings-mobile-copy">Kata Sandi</span></h1><p><span class="settings-desktop-copy">Perbarui kata sandi untuk menjaga akses akun.</span><span class="settings-mobile-copy">Gunakan kata sandi yang belum pernah dipakai.</span></p>
      </div><SettingsTabs />
      <div class="settings-grid">
        <form class="card settings-profile settings-password" @submit.prevent="save">
          <div class="settings-card-body">
            <h2>Ubah kata sandi</h2><p>Masukkan kata sandi saat ini sebelum menyimpan yang baru.</p>
            <UFormField label="Kata sandi saat ini *" name="current_password" :error="saveRequest.fieldErrors.value.current_password">
              <div class="settings-password-field">
                <UInput v-model="currentPassword" :type="visible.current ? 'text' : 'password'" placeholder="Masukkan kata sandi saat ini" variant="none" class="w-full" :ui="{ base: 'field' }" /><UButton :icon="visible.current ? 'i-lucide-eye-off' : 'i-lucide-eye'" color="neutral" variant="ghost" aria-label="Tampilkan kata sandi saat ini" @click="visible.current = !visible.current" />
              </div>
            </UFormField>
            <UFormField label="Kata sandi baru *" name="password" :error="saveRequest.fieldErrors.value.password">
              <div class="settings-password-field">
                <UInput v-model="password" :type="visible.next ? 'text' : 'password'" placeholder="Masukkan kata sandi baru" variant="none" class="w-full" :ui="{ base: 'field' }" /><UButton :icon="visible.next ? 'i-lucide-eye-off' : 'i-lucide-eye'" color="neutral" variant="ghost" aria-label="Tampilkan kata sandi baru" @click="visible.next = !visible.next" />
              </div>
            </UFormField>
            <UFormField label="Konfirmasi kata sandi baru *" name="password_confirmation" :error="saveRequest.fieldErrors.value.password_confirmation">
              <div class="settings-password-field">
                <UInput v-model="confirmation" :type="visible.confirm ? 'text' : 'password'" placeholder="Ulangi kata sandi baru" variant="none" class="w-full" :ui="{ base: 'field' }" /><UButton :icon="visible.confirm ? 'i-lucide-eye-off' : 'i-lucide-eye'" color="neutral" variant="ghost" aria-label="Tampilkan konfirmasi kata sandi" @click="visible.confirm = !visible.confirm" />
              </div>
            </UFormField>
            <p class="settings-hint">
              Gunakan minimal 8 karakter. Kata sandi baru dan konfirmasi harus sama.
            </p><UAlert v-if="saveRequest.error.value" :color="saveRequest.uncertain.value ? 'warning' : 'error'" variant="soft" :description="saveRequest.error.value" class="menu-alert" />
          </div><div class="settings-form-actions">
            <UButton type="submit" label="Perbarui Kata Sandi" color="primary" class="app-btn" :loading="saveRequest.pending.value" :disabled="saveRequest.pending.value" />
          </div>
        </form>
        <aside class="card settings-side">
          <h2>Keamanan akun</h2><p class="settings-security-copy">
            Setelah kata sandi berhasil diperbarui, gunakan kata sandi baru saat masuk berikutnya.
          </p><div class="settings-divider" /><strong>Butuh bantuan?</strong><p>Gunakan alur lupa kata sandi jika Anda tidak mengingat kata sandi saat ini.</p>
        </aside>
      </div>
    </div>
  </AppShell>
</template>
