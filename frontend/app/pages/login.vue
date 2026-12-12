<script setup lang="ts">
const { request } = useBrewApi()
const email = ref('dimas@kedaimasdimas.id')
const password = ref('')
const showPassword = ref(false)
const remember = ref(false)
const pending = ref(false)
const error = ref('')
async function submit() {
  error.value = ''
  if (!email.value || !password.value) {
    error.value = 'Email dan kata sandi wajib diisi.'
    return
  }
  pending.value = true
  try {
    const result = await request<{ token: string }>('/login', {
      method: 'POST',
      body: { email: email.value, password: password.value }
    })
    const session = useCookie<string | null>('brewcost_token', {
      sameSite: 'lax',
      maxAge: remember.value ? 60 * 60 * 24 * 7 : undefined
    })
    session.value = result.token
    await navigateTo('/ingredients')
  } catch (e) {
    error.value = apiMessage(e)
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <AuthPanel title="Masuk ke BrewCost" subtitle="Kelola biaya bahan dan keuntungan menu kedai Anda." size="login">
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
        <label class="field-label" for="password">Kata sandi</label>
        <div class="password-wrap">
          <UInput variant="none"
                  id="password"
                  v-model="password"
                  class="w-full"
                  :ui="{ base: 'field' }"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="current-password"
                  required
          /><UButton color="neutral" variant="ghost" type="button" :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" @click="showPassword = !showPassword">
            <UIcon :name="showPassword ? 'i-lucide-eye-off' : 'i-lucide-eye'" class="reveal-icon" /><span class="reveal-text">{{ showPassword ? 'Sembunyikan' : 'Tampilkan' }}</span>
          </UButton>
        </div>
      </div>
      <div class="auth-row">
        <label class="remember"><UCheckbox v-model="remember" color="primary" /> Ingat saya</label><NuxtLink to="/forgot-password" class="text-link">Lupa kata sandi?</NuxtLink>
      </div>
      <UAlert v-if="error" color="error" variant="soft" icon="i-lucide-circle-alert" :description="error" />
      <UButton class="app-btn auth-submit" color="primary" :loading="pending" :disabled="pending" type="submit" label="Masuk" />
      <p class="auth-foot">
        Jika gagal masuk, periksa email dan kata sandi.
      </p>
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
.auth-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  margin: 0 0 2px;
}
.remember {
  display: flex;
  gap: 7px;
  align-items: center;
  color: var(--body);
}
.remember input {
  accent-color: var(--brand);
}
.auth-submit {
  width: 100%;
  margin-top: 4px;
}
.auth-foot {
  font-size: 12px;
  line-height: 18px;
  color: var(--muted);
  margin: 0;
}
@media (max-width: 700px) {
  .auth-form { gap: 18px; }
  .auth-submit { margin-top: 0; }
  .reveal-icon { display: none; }
  .reveal-text { display: inline; }
  .auth-form {
    gap: 22px;
  }
  .password-wrap button {
    height: 44px;
  }
  .auth-row {
    margin: 4px 0 2px;
  }
  .auth-submit {
    margin-top: 4px;
  }
  .auth-foot {
    margin-top: 2px;
  }
}
</style>
