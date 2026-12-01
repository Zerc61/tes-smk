<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AppModal from '../components/AppModal.vue';
import PageHeader from '../components/PageHeader.vue';
import api, { errorMessage } from '../services/api';
import { handleProductImageError, productImageUrl } from '../services/productImage';

const products = ref([]);
const categories = ref([]);
const editingId = ref(null);
const message = ref('');
const errorMsg = ref('');
const loading = ref(false);
const saving = ref(false);
const showForm = ref(false);
const search = ref('');
const imageFile = ref(null);
const imagePreview = ref('');
const editingHasImage = ref(false);
let previewObjectUrl = '';

const form = ref({
  category_id: '',
  name: '',
  sku: '',
  purchase_price: 0,
  selling_price: 0,
  stock: 0,
});

const filteredProducts = computed(() => {
  const query = search.value.trim().toLowerCase();
  if (!query) {
    return products.value;
  }
  return products.value.filter(
    (product) =>
      product.name.toLowerCase().includes(query) || product.sku.toLowerCase().includes(query),
  );
});

const stockTone = (stock) => {
  if (Number(stock) === 0) {
    return 'badge-out';
  }
  if (Number(stock) <= 5) {
    return 'badge-warn';
  }
  return 'badge-in';
};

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

const clearPreview = () => {
  if (previewObjectUrl) {
    URL.revokeObjectURL(previewObjectUrl);
    previewObjectUrl = '';
  }
  imagePreview.value = '';
};

const resetForm = () => {
  editingId.value = null;
  editingHasImage.value = false;
  imageFile.value = null;
  clearPreview();
  form.value = {
    category_id: categories.value[0]?.id || '',
    name: '',
    sku: '',
    purchase_price: 0,
    selling_price: 0,
    stock: 0,
  };
};

const openCreate = () => {
  resetForm();
  message.value = '';
  errorMsg.value = '';
  showForm.value = true;
};

const openEdit = (prod) => {
  editingId.value = prod.id;
  editingHasImage.value = Boolean(String(prod.image || '').trim());
  imageFile.value = null;
  clearPreview();
  imagePreview.value = productImageUrl(prod);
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
  showForm.value = true;
};

const handleImageChange = (event) => {
  const file = event.target.files?.[0] || null;
  imageFile.value = file;
  clearPreview();
  if (file) {
    previewObjectUrl = URL.createObjectURL(file);
    imagePreview.value = previewObjectUrl;
  }
};

const closeForm = () => {
  if (!saving.value) {
    showForm.value = false;
    resetForm();
  }
};

const saveProduct = async () => {
  message.value = '';
  errorMsg.value = '';

  if (!imageFile.value && !editingHasImage.value) {
    errorMsg.value = 'Foto produk wajib diunggah.';
    return;
  }

  if (Number(form.value.selling_price) < Number(form.value.purchase_price)) {
    errorMsg.value = 'Harga jual tidak boleh lebih kecil dari harga beli.';
    return;
  }

  const payload = new FormData();
  Object.entries(form.value).forEach(([key, value]) => {
    payload.append(key, value ?? '');
  });
  if (imageFile.value) {
    payload.append('image', imageFile.value);
  }
  if (editingId.value) {
    payload.append('_method', 'PUT');
  }

  saving.value = true;
  try {
    const { data } = editingId.value
      ? await api.post(`/products/${editingId.value}`, payload)
      : await api.post('/products', payload);

    message.value = data.message;
    resetForm();
    showForm.value = false;
    await loadData();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal menyimpan produk.');
  } finally {
    saving.value = false;
  }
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
onUnmounted(clearPreview);
</script>

<template>
  <main class="page">
    <PageHeader
      title="Produk"
      subtitle="Kelola nama, harga, dan stok produk yang dijual di toko."
    >
      <template #actions>
        <button type="button" class="btn btn-primary" @click="openCreate">
          <span class="material-symbols-outlined" aria-hidden="true">add</span>
          <span>Tambah produk</span>
        </button>
      </template>
    </PageHeader>

    <div v-if="message" class="alert alert-success" role="status">
      <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
      <span>{{ message }}</span>
    </div>

    <div v-if="errorMsg && !showForm" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <section class="table-card">
      <div class="table-toolbar">
        <label class="search-wrap table-search">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          <input
            v-model="search"
            class="input input--search"
            type="search"
            placeholder="Cari nama atau SKU"
            aria-label="Cari produk"
          />
        </label>
        <p class="table-meta">{{ filteredProducts.length }} produk</p>
      </div>

      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Produk</th>
              <th scope="col">Kategori</th>
              <th scope="col" class="text-right">Harga beli</th>
              <th scope="col" class="text-right">Harga jual</th>
              <th scope="col" class="text-right">Stok</th>
              <th scope="col" class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="prod in filteredProducts" :key="prod.id">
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
              <td class="text-right cell-muted tabular-nums">
                Rp {{ Number(prod.purchase_price).toLocaleString('id-ID') }}
              </td>
              <td class="text-right tabular-nums">
                Rp {{ Number(prod.selling_price).toLocaleString('id-ID') }}
              </td>
              <td class="text-right">
                <span class="badge" :class="stockTone(prod.stock)">{{ prod.stock }}</span>
              </td>
              <td>
                <div class="action-group">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="saving"
                    @click="openEdit(prod)"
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
            <tr v-if="!loading && filteredProducts.length === 0">
              <td colspan="6" class="empty-state">
                {{ search ? 'Produk tidak ditemukan.' : 'Belum ada produk. Tambahkan produk pertama.' }}
              </td>
            </tr>
            <tr v-if="loading">
              <td colspan="6" class="loading-state">Memuat produk...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <AppModal
      :open="showForm"
      :title="editingId ? 'Edit produk' : 'Tambah produk'"
      subtitle="Perubahan stok manual akan tercatat di kartu stok."
      :close-disabled="saving"
      wide
      @close="closeForm"
    >
      <div v-if="errorMsg" class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <form id="product-form" class="form-grid" @submit.prevent="saveProduct">
        <div class="field grid-span-all">
          <span class="field-label">Foto produk</span>
          <div class="image-field">
            <img
              v-if="imagePreview"
              class="image-field-preview"
              :src="imagePreview"
              alt="Pratinjau foto produk"
              @error="handleProductImageError"
            />
            <span v-else class="image-field-preview image-field-preview--empty" aria-hidden="true">
              <span class="material-symbols-outlined">image</span>
            </span>
            <div class="image-field-body">
              <input
                class="input"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                :required="!editingHasImage"
                @change="handleImageChange"
              />
              <p class="field-hint">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
            </div>
          </div>
        </div>

        <label class="field grid-span-all">
          <span class="field-label">Nama produk</span>
          <input
            v-model="form.name"
            class="input"
            type="text"
            required
            placeholder="Misal: Kopi Susu Kaleng 240ml"
          />
        </label>

        <label class="field">
          <span class="field-label">Kategori</span>
          <select v-model="form.category_id" class="select" required>
            <option value="" disabled>Pilih kategori</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }}
            </option>
          </select>
        </label>

        <label class="field">
          <span class="field-label">Kode / SKU</span>
          <input
            v-model="form.sku"
            class="input input--mono"
            type="text"
            required
            placeholder="PRD-006"
          />
        </label>

        <label class="field">
          <span class="field-label">Harga beli</span>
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
          <span class="field-label">Harga jual</span>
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
      </form>

      <template #footer>
        <button type="button" class="btn btn-secondary" :disabled="saving" @click="closeForm">
          Batal
        </button>
        <button type="submit" form="product-form" class="btn btn-primary" :disabled="saving">
          {{ saving ? 'Menyimpan...' : editingId ? 'Simpan perubahan' : 'Tambah produk' }}
        </button>
      </template>
    </AppModal>
  </main>
</template>
