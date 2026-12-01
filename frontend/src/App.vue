<script setup>
import { computed } from 'vue';
import AdminSidebar from './components/AdminSidebar.vue';
import Navbar from './components/Navbar.vue';
import { user } from './services/auth';

const isAdmin = computed(() => user.value?.role === 'admin');
</script>

<template>
  <div v-if="isAdmin" class="admin-shell">
    <AdminSidebar />
    <div class="admin-main">
      <RouterView />
    </div>
  </div>
  <div v-else class="app-shell">
    <Navbar v-if="user" />
    <RouterView />
  </div>
</template>
