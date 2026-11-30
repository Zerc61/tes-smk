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
  <main class="page">
    <header>
      <h1 class="page-title">Manajemen Kategori</h1>
      <p class="page-subtitle">Kelola master kategori untuk pengelompokan produk.</p>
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
      <form class="form-row" @submit.prevent="saveCategory">
        <label class="field field--grow">
          <span class="field-label">Nama Kategori</span>
          <input
            v-model="name"
            class="input"
            type="text"
            required
            maxlength="100"
            placeholder="Misal: Minuman"
          />
        </label>
        <button type="submit" class="btn btn-primary" :disabled="saving || loading">
          {{ saving ? 'Menyimpan...' : editingId ? 'Update Kategori' : 'Tambah Kategori' }}
        </button>
        <button
          v-if="editingId"
          type="button"
          class="btn btn-secondary"
          :disabled="saving"
          @click="resetForm"
        >
          Batal
        </button>
      </form>
    </section>

    <p v-if="loading" class="loading-state" role="status">Memuat kategori...</p>

    <div class="table-card">
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Nama</th>
              <th scope="col" class="text-right">Jumlah Produk</th>
              <th scope="col" class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="category in categories" :key="category.id">
              <td class="cell-title">{{ category.name }}</td>
              <td class="text-right cell-title tabular-nums">{{ category.products_count }}</td>
              <td>
                <div class="action-group">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="saving"
                    @click="editCategory(category)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    :disabled="saving"
                    @click="deleteCategory(category)"
                  >
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!loading && categories.length === 0">
              <td colspan="3" class="empty-state">Belum ada kategori.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</template>
