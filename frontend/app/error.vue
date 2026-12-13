<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()
const code = computed<403 | 404 | 419 | 500>(() => [403, 404, 419].includes(props.error.statusCode ?? 500) ? props.error.statusCode as 403 | 404 | 419 : 500)
const content = computed(() => ({
  403: { title: 'Akses ditolak', description: 'Anda tidak memiliki izin untuk membuka halaman ini.', note: 'Kembali ke ruang kerja Anda.', actionLabel: 'Ke Dashboard' },
  404: { title: 'Halaman tidak ditemukan', description: 'Tautan mungkin berubah atau halaman sudah tidak tersedia.', note: 'Periksa alamat lalu kembali ke dashboard.', actionLabel: 'Ke Dashboard' },
  419: { title: 'Sesi berakhir', description: 'Masuk kembali untuk melanjutkan dengan aman.', note: 'Jika ada permintaan tersimpan yang belum terkonfirmasi, statusnya akan diperiksa sebelum mencoba lagi.', actionLabel: 'Masuk Kembali' },
  500: { title: 'Terjadi kesalahan', description: 'Halaman belum dapat ditampilkan. Coba muat kembali.', note: 'Untuk penyimpanan yang belum terkonfirmasi, gunakan alur coba kembali yang aman.', actionLabel: 'Coba Lagi' }
})[code.value])
function act() {
  if (code.value === 500) window.location.reload()
  else clearError({ redirect: code.value === 419 ? '/login' : '/' })
}
</script>

<template>
  <UApp><ErrorScreen :code="code" v-bind="content" @action="act" /></UApp>
</template>
