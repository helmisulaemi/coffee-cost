<script setup lang="ts">
const { request } = useBrewApi()
const email = ref('dimas@kedaimasdimas.id')
const pending = ref(false)
const success = ref(false)
const error = ref('')
async function submit() {
  pending.value = true
  error.value = ''
  try {
    await request('/forgot-password', { method: 'POST', body: { email: email.value } })
    success.value = true
  } catch (e) {
    error.value = apiMessage(e)
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <AuthPanel
    title="Lupa kata sandi?"
    subtitle="Masukkan email untuk menerima tautan pengaturan ulang kata sandi."
    size="forgot"
  >
    <form class="auth-form" @submit.prevent="submit">
      <div>
        <label class="field-label" for="email">Email</label><UInput variant="none"
                                                                    id="email"
                                                                    v-model="email"
                                                                    type="email"
                                                                    autocomplete="email"
                                                                    class="w-full"
                                                                    :ui="{ base: 'field' }"
                                                                    required
        />
      </div>
      <UAlert class="info-message" color="info" variant="soft" icon="i-lucide-info" description="Jika email terdaftar, tautan reset akan dikirim." :role="success ? 'status' : undefined" />
      <UAlert v-if="error" color="error" variant="soft" :description="error" />
      <UButton class="app-btn full" color="primary" type="submit" :loading="pending" :disabled="pending" label="Kirim Link Reset" />
      <NuxtLink to="/login" class="text-link back">← Kembali ke Masuk</NuxtLink>
      <p class="hint mobile-only">
        Pesan konfirmasi tidak mengungkap apakah email terdaftar.
      </p>
    </form>
  </AuthPanel>
</template>

<style scoped>
.auth-form {
  display: flex;
  flex-direction: column;
  gap: 22px;
}
.full {
  width: 100%;
  margin-top: 4px;
}
.back {
  font-size: 13px;
}
.hint {
  margin: 4px 0 0;
}
.mobile-only { display: none; }
@media (max-width: 700px) {
  .info-message:not([role="status"]) { display: none; }
  .auth-form {
    gap: 28px;
  }
  .back {
    margin-top: -4px;
  }
  .hint {
    margin-top: 2px;
  }
  .mobile-only { display: block; }
}
</style>
