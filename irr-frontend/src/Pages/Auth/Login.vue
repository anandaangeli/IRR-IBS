<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { AlertCircle, Eye, EyeOff, LoaderCircle } from 'lucide-vue-next';

const props = defineProps({ login: String }); // NIK dari tautan email
const form = useForm({ login: props.login || '', password: '', remember: false });
const showPw = ref(false);
const wrong = ref(false); // true kalau NIK/password salah

function submit() {
  wrong.value = false;
  form.post('/login', {
    onError: (e) => {
      // NIK sudah diisi tapi tetap error = NIK/password salah
      wrong.value = !!e.login && form.login !== '';
      if (wrong.value) form.reset('password');
    },
  });
}

// Garis kolom merah kalau error
const field = (err) => ['peer w-full rounded-lg border bg-white px-4 py-3 text-base focus:outline-none focus:ring-[3px] disabled:bg-paper disabled:text-mute',
  err ? 'border-brand ring-[3px] ring-brand/10' : 'border-line focus:border-blue-600 focus:ring-blue-600/15'];

// Judul kolom: di dalam kotak saat kosong, naik ke garis atas saat diklik atau terisi
const title = (err) => ['pointer-events-none absolute left-3 top-0 -translate-y-1/2 bg-white px-1 text-xs transition-all peer-placeholder-shown:top-1/2 peer-placeholder-shown:text-base peer-focus:top-0 peer-focus:text-xs',
  err ? 'text-brand-dark' : 'text-mute peer-focus:text-blue-600'];
</script>

<template>
  <div class="relative flex min-h-screen items-center justify-center bg-paper px-4 py-4">
    <!-- latar kotak-kotak -->
    <div class="absolute inset-0" style="background: radial-gradient(ellipse at center, #F3F4F6 35%, transparent 75%), linear-gradient(#DCDFE48c 1px, transparent 1px) 0 0 / 48px 48px, linear-gradient(90deg, #DCDFE48c 1px, transparent 1px) 0 0 / 48px 48px"></div>

    <form class="relative w-full max-w-[500px] rounded-[20px] border border-line bg-white px-6 py-8 shadow-xl shadow-ink/5 sm:px-11" novalidate @submit.prevent="submit">
      <img src="/ibs-logo.png" alt="IBS" class="mx-auto h-14 w-14" />
      <h1 class="mt-3 text-center text-[32px] font-bold">Selamat datang!</h1>
      <p class="mx-auto mt-1 text-center text-base text-mute">Masuk dengan akun kantor Anda.</p>

      <div v-if="wrong" class="mt-4 flex gap-2.5 rounded-lg border border-brand bg-brand-soft p-3 text-brand-dark">
        <AlertCircle class="h-[18px] w-[18px] shrink-0" />
        <div class="text-xs"><p class="text-sm font-medium">NIK atau password salah.</p>Periksa lagi lalu coba ulang. Akun nonaktif juga tidak bisa masuk.</div>
      </div>

      <div class="mt-6 space-y-4">
        <div>
          <div class="relative">
            <input id="login" v-model="form.login" :autofocus="!props.login" autocomplete="username" placeholder=" "
              :disabled="form.processing" :class="field(form.errors.login)" @input="form.clearErrors('login')" />
            <label :class="title(form.errors.login)" for="login">NIK</label>
          </div>
          <p v-if="form.errors.login" class="mt-1.5 flex items-center gap-1.5 text-xs text-brand-dark"><AlertCircle class="h-3.5 w-3.5" />{{ form.errors.login }}</p>
          <p v-else-if="props.login" class="mt-1.5 text-xs text-mute">NIK diisi dari tautan email.</p>
        </div>

        <div>
          <div class="relative">
            <input id="pw" v-model="form.password" :type="showPw ? 'text' : 'password'" :autofocus="!!props.login" autocomplete="current-password" placeholder=" "
              :disabled="form.processing" :class="[field(form.errors.password), 'pr-11']" @input="form.clearErrors('password')" />
            <label :class="title(form.errors.password)" for="pw">Password</label>
            <!-- tombol lihat/sembunyikan password -->
            <button type="button" class="absolute inset-y-0 right-0 w-11 text-mute hover:text-ink" :aria-label="showPw ? 'Sembunyikan password' : 'Lihat password'" @click="showPw = !showPw">
              <component :is="showPw ? EyeOff : Eye" class="mx-auto h-[18px] w-[18px]" />
            </button>
          </div>
          <p v-if="form.errors.password" class="mt-1.5 flex items-center gap-1.5 text-xs text-brand-dark"><AlertCircle class="h-3.5 w-3.5" />{{ form.errors.password }}</p>
          <p v-else-if="wrong" class="mt-1.5 text-xs text-mute">Ketik ulang password.</p>
        </div>

        <label class="flex items-center gap-2 text-sm">
          <input v-model="form.remember" type="checkbox" :disabled="form.processing" class="h-4 w-4 accent-brand" /> Ingat saya di perangkat ini
        </label>
      </div>

      <button :disabled="form.processing" class="mt-5 flex w-full items-center justify-center gap-2 rounded-lg bg-gradient-to-b from-[#ED1C24] to-brand-dark py-3.5 text-base font-medium text-white shadow-md shadow-brand/20 hover:brightness-105 disabled:opacity-80">
        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
        {{ form.processing ? 'Memproses…' : 'Masuk' }}
      </button>

      <p class="mt-5 text-center text-xs text-mute">© {{ new Date().getFullYear() }} PT Infrastruktur Bisnis Sejahtera. Hak cipta dilindungi.</p>
    </form>
  </div>
</template>
