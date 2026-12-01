<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import PageHeader from '../components/PageHeader.vue';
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

const stockTone = (stock) => {
  if (Number(stock) === 0) {
    return 'badge-out';
  }
  if (Number(stock) <= 5) {
    return 'badge-warn';
  }
  return 'badge-in';
};

const stockLabel = (stock) => {
  if (Number(stock) === 0) {
    return 'Habis';
  }
  if (Number(stock) <= 5) {
    return 'Menipis';
  }
  return 'Aman';
};

onMounted(fetchStock);
onUnmounted(() => window.clearTimeout(debounceTimer));
</script>

<template>
  <main class="page">
    <PageHeader
      title="Daftar stok"
      subtitle="Pantau ketersediaan dan harga jual seluruh produk."
    >
      <template #actions>
        <label class="field field--search">
          <span class="field-label">Cari nama atau SKU</span>
          <span class="search-wrap">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
            <input
              v-model="search"
              class="input input--search"
              type="search"
              placeholder="Cari produk..."
              @input="onSearchInput"
            />
          </span>
        </label>
      </template>
    </PageHeader>

    <div v-if="errorMsg" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <section class="table-card">
      <div class="table-toolbar">
        <div>
          <h2 class="table-title">Ketersediaan produk</h2>
          <p class="table-meta">{{ products.length }} produk ditampilkan</p>
        </div>
      </div>

      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Produk</th>
              <th scope="col">Kategori</th>
              <th scope="col" class="text-right">Harga jual</th>
              <th scope="col" class="text-right">Stok</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="prod in products" :key="prod.id">
              <td>
                <div class="product-cell">
                  <img
                    class="table-photo"
                    :src="productImageUrl(prod)"
                    :alt="prod.name"
                    loading="lazy"
                    @error="handleProductImageError"
                  />
                  <div class="product-cell-text">
                    <span class="cell-title">{{ prod.name }}</span>
                    <span class="cell-mono">{{ prod.sku }}</span>
                  </div>
                </div>
              </td>
              <td class="cell-muted">{{ prod.category?.name || '-' }}</td>
              <td class="text-right tabular-nums">
                Rp {{ Number(prod.selling_price).toLocaleString('id-ID') }}
              </td>
              <td class="text-right cell-title tabular-nums">{{ prod.stock }}</td>
              <td>
                <span class="badge" :class="stockTone(prod.stock)">
                  {{ stockLabel(prod.stock) }}
                </span>
              </td>
            </tr>
            <tr v-if="!loading && products.length === 0">
              <td colspan="5" class="empty-state">Tidak ada produk yang cocok.</td>
            </tr>
            <tr v-if="loading">
              <td colspan="5" class="loading-state">Memuat stok...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</template>
