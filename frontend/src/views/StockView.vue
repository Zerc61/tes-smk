<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import api, { errorMessage } from '../services/api';
import { handleProductImageError, productImageUrl } from '../services/productImage';

const products = ref([]);
const search = ref('');
const loading = ref(false);
const errorMsg = ref('');

let debounceTimer;
let latestRequest = 0;

const fetchStock = async () => {
  const requestId = ++latestRequest;
  loading.value = true;
  errorMsg.value = '';
  try {
    const { data } = await api.get('/products', {
      params: search.value ? { search: search.value } : {},
    });
    if (requestId === latestRequest) {
      products.value = data.data;
    }
  } catch (err) {
    if (requestId === latestRequest) {
      errorMsg.value = errorMessage(err, 'Gagal memuat daftar stok.');
    }
  } finally {
    if (requestId === latestRequest) {
      loading.value = false;
    }
  }
};

const onSearchInput = () => {
  window.clearTimeout(debounceTimer);
  debounceTimer = window.setTimeout(fetchStock, 300);
};

onMounted(fetchStock);
onUnmounted(() => window.clearTimeout(debounceTimer));
</script>

<template>
  <main class="page">
    <header class="page-header">
      <div>
        <h1 class="page-title">Daftar Stok Produk</h1>
        <p class="page-subtitle">Pantau ketersediaan stok dan harga jual produk secara langsung.</p>
      </div>

      <label class="field field--search">
        <span class="field-label">Cari nama atau SKU</span>
        <span class="search-wrap">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          <input
            v-model="search"
            class="input input--search"
            type="search"
            placeholder="Cari nama atau SKU..."
            @input="onSearchInput"
          />
        </span>
      </label>
    </header>

    <div v-if="errorMsg" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <p v-if="loading" class="loading-state" role="status">Memuat stok...</p>

    <div class="table-card">
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Foto</th>
              <th scope="col">SKU</th>
              <th scope="col">Nama Produk</th>
              <th scope="col">Kategori</th>
              <th scope="col" class="text-right">Harga Jual</th>
              <th scope="col" class="text-right">Stok Tersedia</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="prod in products" :key="prod.id">
              <td>
                <img
                  class="table-photo"
                  :src="productImageUrl(prod)"
                  :alt="prod.name"
                  loading="lazy"
                  @error="handleProductImageError"
                />
              </td>
              <td class="cell-mono">{{ prod.sku }}</td>
              <td class="cell-title">{{ prod.name }}</td>
              <td class="cell-muted">{{ prod.category?.name || '-' }}</td>
              <td class="text-right tabular-nums">
                Rp {{ Number(prod.selling_price).toLocaleString('id-ID') }}
              </td>
              <td class="text-right cell-title tabular-nums">{{ prod.stock }}</td>
            </tr>
            <tr v-if="!loading && products.length === 0">
              <td colspan="6" class="empty-state">Tidak ada produk yang cocok.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</template>
