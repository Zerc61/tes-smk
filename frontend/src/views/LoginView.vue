<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../services/api';
import { setSession } from '../services/auth';

const router = useRouter();
const email = ref('');
const password = ref('');
const errorMsg = ref('');
const loading = ref(false);

const submitLogin = async () => {
  errorMsg.value = '';
  loading.value = true;
  try {
    const { data } = await api.post('/login', {
      email: email.value,
      password: password.value,
    });

    setSession(data.token, data.user);
    router.push(data.user.role === 'admin' ? '/dashboard' : '/pos');
  } catch (err) {
    errorMsg.value = err.response?.data?.message || 'Gagal login. Periksa kembali kredensial.';
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <main class="login-shell">
    <section class="login-card">
      <header class="login-header">
        <span class="login-logo">
          <span class="material-symbols-outlined" aria-hidden="true">point_of_sale</span>
        </span>
        <h1 class="page-title">Login Mini POS</h1>
        <p class="page-subtitle">Masuk dengan akun Admin atau Kasir untuk mulai.</p>
      </header>

      <div v-if="errorMsg" class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <form class="login-form" @submit.prevent="submitLogin">
        <label class="field">
          <span class="field-label">Email</span>
          <input
            v-model="email"
            class="input"
            type="email"
            required
            autocomplete="username"
            placeholder="admin@test.com"
          />
        </label>
        <label class="field">
          <span class="field-label">Password</span>
          <input
            v-model="password"
            class="input"
            type="password"
            required
            autocomplete="current-password"
            placeholder="password"
          />
        </label>
        <button type="submit" class="btn btn-primary" :disabled="loading">
          <span>{{ loading ? 'Memproses...' : 'Masuk' }}</span>
        </button>
      </form>
    </section>
  </main>
</template>
