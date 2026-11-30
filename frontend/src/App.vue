<script setup>
import Navbar from './components/Navbar.vue';
</script>

<template>
  <Navbar />
  <main class="container">
    <RouterView />
  </main>
</template>

<style scoped>
.container {
  max-width: 1000px;
  margin: 24px auto;
  padding: 0 16px;
  font-family: system-ui, sans-serif;
}
</style>