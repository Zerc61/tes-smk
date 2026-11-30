<script setup>
import { ref, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';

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
  <div>
    <h2>Manajemen Produk</h2>
    <p v-if="message" class="success" role="status">{{ message }}</p>
    <p v-if="errorMsg" class="error" role="alert">{{ errorMsg }}</p>
    <p v-if="loading" class="muted" role="status">Memuat produk...</p>

    <form @submit.prevent="saveProduct" class="product-form">
      <label for="product-category">Kategori</label>
      <select id="product-category" v-model="form.category_id" required>
        <option value="" disabled>Pilih Kategori</option>
        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
          {{ cat.name }}
        </option>
      </select>
      <label for="product-sku">Kode/SKU</label>
      <input id="product-sku" v-model="form.sku" type="text" required placeholder="PRD-006" />
      <label for="product-name">Nama Produk</label>
      <input id="product-name" v-model="form.name" type="text" required placeholder="Nama Produk" />
      <label for="product-purchase">Harga Beli</label>
      <input
        id="product-purchase"
        v-model.number="form.purchase_price"
        type="number"
        min="0"
        step="0.01"
        required
      />
      <label for="product-selling">Harga Jual</label>
      <input
        id="product-selling"
        v-model.number="form.selling_price"
        type="number"
        min="0"
        step="0.01"
        required
      />
      <label for="product-stock">Stok</label>
      <input
        id="product-stock"
        v-model.number="form.stock"
        type="number"
        min="0"
        step="1"
        required
      />
      <button type="submit" :disabled="saving || loading">
        {{ saving ? 'Menyimpan...' : editingId ? 'Update Produk' : 'Tambah Produk' }}
      </button>
      <button v-if="editingId" type="button" :disabled="saving" @click="resetForm">Batal</button>
    </form>

    <table>
      <thead>
        <tr>
          <th scope="col">SKU</th>
          <th scope="col">Nama Produk</th>
          <th scope="col">Kategori</th>
          <th scope="col">Harga Beli</th>
          <th scope="col">Harga Jual</th>
          <th scope="col">Stok</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="prod in products" :key="prod.id">
          <td>{{ prod.sku }}</td>
          <td>{{ prod.name }}</td>
          <td>{{ prod.category?.name }}</td>
          <td>{{ Number(prod.purchase_price).toLocaleString('id-ID') }}</td>
          <td>{{ Number(prod.selling_price).toLocaleString('id-ID') }}</td>
          <td>{{ prod.stock }}</td>
          <td>
            <button type="button" :disabled="saving" @click="editProduct(prod)">Edit</button>
            <button type="button" :disabled="saving" @click="deleteProduct(prod)">Hapus</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.product-form {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 8px;
  margin-bottom: 18px;
}
.product-form label {
  font-size: 0.85rem;
  color: #475569;
}
input,
select,
button {
  padding: 7px 9px;
}
table {
  width: 100%;
  border-collapse: collapse;
}
th,
td {
  border: 1px solid #cbd5e1;
  padding: 8px;
  text-align: left;
}
.success {
  color: #15803d;
}
.error {
  color: #b91c1c;
}
.muted {
  color: #64748b;
}
</style>
