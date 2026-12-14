<script setup>
import { useForm } from '@inertiajs/vue3';

// Form login; dikirim ke /login, error validasi muncul di form.errors
const props = defineProps({ login: String });
// NIK bisa terisi dari tautan email
const form = useForm({ login: props.login || '', password: '', remember: false });
</script>

<template>
  <div class="flex min-h-screen items-center justify-center px-4">
    <form class="card w-full max-w-sm space-y-4 p-8" @submit.prevent="form.post('/login')">
      <img src="/ibs-logo.png" alt="IBS" class="h-14 w-14" />
      <div>
        <h1 class="text-xl font-semibold">IRR Document Management</h1>
        <p class="text-sm text-mute">PT Infrastruktur Bisnis Sejahtera</p>
      </div>
      <div>
        <label class="label" for="login">NIK atau email</label>
        <input id="login" v-model="form.login" autofocus autocomplete="username" class="field" />
        <p v-if="form.errors.login" class="mt-1 text-sm text-brand-dark">{{ form.errors.login }}</p>
      </div>
      <div>
        <label class="label" for="pw">Password</label>
        <input id="pw" v-model="form.password" type="password" autocomplete="current-password" class="field" />
        <p v-if="form.errors.password" class="mt-1 text-sm text-brand-dark">{{ form.errors.password }}</p>
      </div>
      <label class="flex items-center gap-2 text-sm"><input v-model="form.remember" type="checkbox" class="accent-brand" /> Ingat saya</label>
      <button :disabled="form.processing" class="btn-brand w-full">Masuk</button>
    </form>
  </div>
</template>
