<script setup>
import { ref, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';

const categories = ref([]);
const name = ref('');
const editingId = ref(null);
const message = ref('');
const errorMsg = ref('');
const loading = ref(false);
const saving = ref(false);

const loadData = async () => {
  loading.value = true;
  errorMsg.value = '';
  try {
    const { data } = await api.get('/categories');
    categories.value = data.data;
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat kategori.');
  } finally {
    loading.value = false;
  }
};

const resetForm = () => {
  editingId.value = null;
  name.value = '';
};

const saveCategory = async () => {
  message.value = '';
  errorMsg.value = '';
  const trimmedName = name.value.trim();

  if (!trimmedName) {
    errorMsg.value = 'Nama kategori wajib diisi.';
    return;
  }

  saving.value = true;
  try {
    const { data } = editingId.value
      ? await api.put(`/categories/${editingId.value}`, { name: trimmedName })
      : await api.post('/categories', { name: trimmedName });

    message.value = data.message;
    resetForm();
    await loadData();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal menyimpan kategori.');
  } finally {
    saving.value = false;
  }
};

const editCategory = (category) => {
  editingId.value = category.id;
  name.value = category.name;
  message.value = '';
  errorMsg.value = '';
};

const deleteCategory = async (category) => {
  if (!window.confirm(`Hapus kategori "${category.name}"?`)) {
    return;
  }

  message.value = '';
  errorMsg.value = '';
  try {
    const { data } = await api.delete(`/categories/${category.id}`);
    message.value = data.message;
    await loadData();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal menghapus kategori.');
  }
};

onMounted(loadData);
</script>

<template>
  <div>
    <h2>Manajemen Kategori</h2>
    <p v-if="message" class="success" role="status">{{ message }}</p>
    <p v-if="errorMsg" class="error" role="alert">{{ errorMsg }}</p>
    <p v-if="loading" class="muted" role="status">Memuat kategori...</p>

    <form @submit.prevent="saveCategory" class="category-form">
      <label for="category-name">Nama Kategori</label>
      <input
        id="category-name"
        v-model="name"
        type="text"
        required
        maxlength="100"
        placeholder="Misal: Minuman"
      />
      <button type="submit" :disabled="saving">
        {{ saving ? 'Menyimpan...' : editingId ? 'Update Kategori' : 'Tambah Kategori' }}
      </button>
      <button v-if="editingId" type="button" :disabled="saving" @click="resetForm">Batal</button>
    </form>

    <table>
      <thead>
        <tr>
          <th scope="col">Nama</th>
          <th scope="col">Jumlah Produk</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="category in categories" :key="category.id">
          <td>{{ category.name }}</td>
          <td>{{ category.products_count }}</td>
          <td>
            <button type="button" :disabled="saving" @click="editCategory(category)">Edit</button>
            <button type="button" :disabled="saving" @click="deleteCategory(category)">Hapus</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.category-form {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 18px;
}
input,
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
