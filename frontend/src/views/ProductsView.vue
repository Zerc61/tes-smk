<script setup>
import { ref, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';
import { handleProductImageError, productImageUrl } from '../services/productImage';

const products = ref([]);
const categories = ref([]);
const editingId = ref(null);
const message = ref('');
const errorMsg = ref('');
const loading = ref(false);
const saving = ref(false);

const form = ref({
  category_id: '',
  name: '',
  sku: '',
  purchase_price: 0,
  selling_price: 0,
  stock: 0,
});

const loadData = async () => {
  loading.value = true;
  errorMsg.value = '';
  try {
    const [prodRes, catRes] = await Promise.all([
      api.get('/products'),
      api.get('/categories'),
    ]);
    products.value = prodRes.data.data;
    categories.value = catRes.data.data;
    if (!form.value.category_id && categories.value.length > 0) {
      form.value.category_id = categories.value[0].id;
    }
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat data produk.');
  } finally {
    loading.value = false;
  }
};

const resetForm = () => {
  editingId.value = null;
  form.value = {
    category_id: categories.value[0]?.id || '',
    name: '',
    sku: '',
    purchase_price: 0,
    selling_price: 0,
    stock: 0,
  };
};

const saveProduct = async () => {
  message.value = '';
  errorMsg.value = '';

  if (Number(form.value.selling_price) < Number(form.value.purchase_price)) {
    errorMsg.value = 'Harga jual tidak boleh lebih kecil dari harga beli.';
    return;
  }

  saving.value = true;
  try {
    const { data } = editingId.value
      ? await api.put(`/products/${editingId.value}`, form.value)
      : await api.post('/products', form.value);

    message.value = data.message;
    resetForm();
    await loadData();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal menyimpan produk.');
  } finally {
    saving.value = false;
  }
};

const editProduct = (prod) => {
  editingId.value = prod.id;
  form.value = {
    category_id: prod.category_id,
    name: prod.name,
    sku: prod.sku,
    purchase_price: Number(prod.purchase_price),
    selling_price: Number(prod.selling_price),
    stock: Number(prod.stock),
  };
  message.value = '';
  errorMsg.value = '';
};

const deleteProduct = async (product) => {
  if (!window.confirm(`Hapus produk "${product.name}"?`)) {
    return;
  }

  message.value = '';
  errorMsg.value = '';
  try {
    const { data } = await api.delete(`/products/${product.id}`);
    message.value = data.message;
    await loadData();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal menghapus produk.');
  }
};

onMounted(loadData);
</script>

<template>
  <main class="page">
    <header>
      <h1 class="page-title">Manajemen Produk</h1>
      <p class="page-subtitle">Kelola master produk, harga beli, harga jual, dan stok awal.</p>
    </header>

    <div v-if="message" class="alert alert-success" role="status">
      <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
      <span>{{ message }}</span>
    </div>

    <div v-if="errorMsg" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <section class="section-card">
      <form class="form-grid" @submit.prevent="saveProduct">
        <label class="field">
          <span class="field-label">Kategori</span>
          <select v-model="form.category_id" class="select" required>
            <option value="" disabled>Pilih Kategori</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }}
            </option>
          </select>
        </label>

        <label class="field">
          <span class="field-label">Kode/SKU</span>
          <input
            v-model="form.sku"
            class="input input--mono"
            type="text"
            required
            placeholder="PRD-006"
          />
        </label>

        <label class="field">
          <span class="field-label">Nama Produk</span>
          <input
            v-model="form.name"
            class="input"
            type="text"
            required
            placeholder="Nama Produk"
          />
        </label>

        <label class="field">
          <span class="field-label">Harga Beli</span>
          <input
            v-model.number="form.purchase_price"
            class="input tabular-nums"
            type="number"
            min="0"
            step="0.01"
            required
          />
        </label>

        <label class="field">
          <span class="field-label">Harga Jual</span>
          <input
            v-model.number="form.selling_price"
            class="input tabular-nums"
            type="number"
            min="0"
            step="0.01"
            required
          />
        </label>

        <label class="field">
          <span class="field-label">Stok</span>
          <input
            v-model.number="form.stock"
            class="input tabular-nums"
            type="number"
            min="0"
            step="1"
            required
          />
        </label>

        <div class="form-actions">
          <button v-if="editingId" type="button" class="btn btn-secondary" :disabled="saving" @click="resetForm">
            Batal
          </button>
          <button type="submit" class="btn btn-primary" :disabled="saving || loading">
            {{ saving ? 'Menyimpan...' : editingId ? 'Update Produk' : 'Tambah Produk' }}
          </button>
        </div>
      </form>
    </section>

    <p v-if="loading" class="loading-state" role="status">Memuat produk...</p>

    <div class="table-card">
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Foto</th>
              <th scope="col">SKU</th>
              <th scope="col">Nama Produk</th>
              <th scope="col">Kategori</th>
              <th scope="col" class="text-right">Harga Beli</th>
              <th scope="col" class="text-right">Harga Jual</th>
              <th scope="col" class="text-right">Stok</th>
              <th scope="col" class="text-right">Aksi</th>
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
              <td class="text-right cell-muted tabular-nums">
                {{ Number(prod.purchase_price).toLocaleString('id-ID') }}
              </td>
              <td class="text-right tabular-nums">
                {{ Number(prod.selling_price).toLocaleString('id-ID') }}
              </td>
              <td class="text-right cell-title tabular-nums">{{ prod.stock }}</td>
              <td>
                <div class="action-group">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="saving"
                    @click="editProduct(prod)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    :disabled="saving"
                    @click="deleteProduct(prod)"
                  >
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!loading && products.length === 0">
              <td colspan="8" class="empty-state">Belum ada produk.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</template>
