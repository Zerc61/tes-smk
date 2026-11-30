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
    router.push(data.user.role === 'admin' ? '/products' : '/stock');
  } catch (err) {
    errorMsg.value = err.response?.data?.message || 'Gagal login. Periksa kembali kredensial.';
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <div class="login-card">
    <h2>Login Mini POS</h2>
    <p v-if="errorMsg" class="error" role="alert">{{ errorMsg }}</p>
    <form @submit.prevent="submitLogin">
      <div class="field">
        <label for="email">Email</label>
        <input id="email" v-model="email" type="email" required placeholder="admin@test.com" />
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" v-model="password" type="password" required placeholder="password" />
      </div>
      <button type="submit" :disabled="loading">
        {{ loading ? 'Memproses...' : 'Masuk' }}
      </button>
    </form>
  </div>
</template>

<style scoped>
.login-card {
  max-width: 380px;
  margin: 48px auto;
  padding: 24px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
}
.field {
  display: flex;
  flex-direction: column;
  margin-bottom: 14px;
  gap: 6px;
}
input {
  padding: 8px 10px;
}
button {
  width: 100%;
  padding: 10px;
  cursor: pointer;
}
.error {
  color: #b91c1c;
  margin-bottom: 12px;
}
</style>
