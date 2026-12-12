<script setup lang="ts">
const route = useRoute()
const { request } = useBrewApi()
const email = ref(String(route.query.email || 'dimas@kedaimasdimas.id'))
const password = ref('')
const confirmation = ref('')
const showPassword = ref(false)
const showConfirmation = ref(false)
const pending = ref(false)
const error = ref('')
const success = ref(false)
async function submit() {
  error.value = ''
  if (password.value.length < 8) {
    error.value = 'Kata sandi minimal 8 karakter.'
    return
  }
  if (password.value !== confirmation.value) {
    error.value = 'Konfirmasi kata sandi tidak sama.'
    return
  }
  pending.value = true
  try {
    await request('/reset-password', {
      method: 'POST',
      body: {
        email: email.value,
        token: route.params.token,
        password: password.value,
        password_confirmation: confirmation.value
      }
    })
    success.value = true
  } catch (e) {
    error.value = apiMessage(e)
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <AuthPanel title="Reset kata sandi" subtitle="Buat kata sandi baru untuk akun BrewCost Anda." size="reset">
    <form class="auth-form" @submit.prevent="submit">
      <div>
        <label class="field-label" for="email">Email</label><UInput variant="none"
                                                                    id="email"
                                                                    v-model="email"
                                                                    class="w-full"
                                                                    :ui="{ base: 'field' }"
                                                                    type="email"
                                                                    autocomplete="email"
                                                                    required
        />
      </div>
      <div>
        <label class="field-label" for="password">Kata sandi baru</label>
        <div class="password-wrap">
          <UInput variant="none"
                  id="password"
                  v-model="password"
                  class="w-full"
                  :ui="{ base: 'field' }"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="new-password"
                  required
                  minlength="8"
          /><UButton color="neutral" variant="ghost" type="button" :aria-label="showPassword ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'" @click="showPassword = !showPassword">
            <UIcon :name="showPassword ? 'i-lucide-eye-off' : 'i-lucide-eye'" class="reveal-icon" /><span class="reveal-text">{{ showPassword ? 'Sembunyikan' : 'Tampilkan' }}</span>
          </UButton>
        </div>
        <span class="hint">Minimal 8 karakter.</span>
      </div>
      <div>
        <label class="field-label" for="confirmation">Konfirmasi kata sandi</label>
        <div class="password-wrap">
          <UInput variant="none"
                  id="confirmation"
                  v-model="confirmation"
                  class="w-full"
                  :ui="{ base: 'field' }"
                  :type="showConfirmation ? 'text' : 'password'"
                  autocomplete="new-password"
                  required
          /><UButton color="neutral" variant="ghost" type="button" :aria-label="showConfirmation ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'" @click="showConfirmation = !showConfirmation">
            <UIcon :name="showConfirmation ? 'i-lucide-eye-off' : 'i-lucide-eye'" class="reveal-icon" /><span class="reveal-text">{{ showConfirmation ? 'Sembunyikan' : 'Tampilkan' }}</span>
          </UButton>
        </div>
      </div>
      <UAlert v-if="error" color="error" variant="soft" :description="error" />
      <UAlert v-if="success" color="success" variant="soft" description="Kata sandi berhasil diperbarui. Silakan masuk kembali." />
      <UButton class="app-btn full" color="primary" type="submit" :loading="pending" :disabled="pending || success" label="Simpan Kata Sandi" />
      <NuxtLink to="/login" class="text-link back">← Kembali ke Masuk</NuxtLink>
    </form>
  </AuthPanel>
</template>

<style scoped>
.auth-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.password-wrap {
  position: relative;
}
.password-wrap :deep(.field) {
  padding-right: 100px;
}
.password-wrap button {
  position: absolute;
  right: 8px;
  top: 0;
  height: 36px;
  padding: 0 8px;
  border: 0;
  background: transparent;
  font-size: 13px;
  color: var(--body);
}
.reveal-icon { font-size: 18px; }
.reveal-text { display: none; }
.hint {
  display: block;
  margin-top: 5px;
}
.full {
  width: 100%;
  margin-top: 16px;
}
.back {
  font-size: 13px;
}
@media (max-width: 700px) {
  .auth-form { gap: 16px; }
  .hint { display: none; }
  .reveal-icon { display: none; }
  .reveal-text { display: inline; }
  .auth-form {
    gap: 22px;
  }
  .password-wrap button {
    height: 44px;
  }
  .full {
    margin-top: 30px;
  }
}
</style>
