<script setup>
import { onMounted, ref } from 'vue';
import AppModal from '../components/AppModal.vue';
import PageHeader from '../components/PageHeader.vue';
import api, { errorMessage } from '../services/api';

const categories = ref([]);
const name = ref('');
const editingId = ref(null);
const message = ref('');
const errorMsg = ref('');
const loading = ref(false);
const saving = ref(false);
const showForm = ref(false);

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

const openCreate = () => {
  resetForm();
  message.value = '';
  errorMsg.value = '';
  showForm.value = true;
};

const openEdit = (category) => {
  editingId.value = category.id;
  name.value = category.name;
  message.value = '';
  errorMsg.value = '';
  showForm.value = true;
};

const closeForm = () => {
  if (!saving.value) {
    showForm.value = false;
    resetForm();
  }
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
    showForm.value = false;
    await loadData();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal menyimpan kategori.');
  } finally {
    saving.value = false;
  }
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
    <PageHeader
      title="Kategori"
      subtitle="Kelompokkan produk agar katalog dan laporan lebih mudah dibaca."
    >
      <template #actions>
        <button type="button" class="btn btn-primary" @click="openCreate">
          <span class="material-symbols-outlined" aria-hidden="true">add</span>
          <span>Tambah kategori</span>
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
        <div>
          <h2 class="table-title">Daftar kategori</h2>
          <p class="table-meta">{{ categories.length }} kategori terdaftar</p>
        </div>
      </div>

      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Nama</th>
              <th scope="col" class="text-right">Jumlah produk</th>
              <th scope="col" class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="category in categories" :key="category.id">
              <td class="cell-title">{{ category.name }}</td>
              <td class="text-right tabular-nums">{{ category.products_count }}</td>
              <td>
                <div class="action-group">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="saving"
                    @click="openEdit(category)"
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
              <td colspan="3" class="empty-state">
                Belum ada kategori. Tambahkan kategori pertama untuk mulai menata produk.
              </td>
            </tr>
            <tr v-if="loading">
              <td colspan="3" class="loading-state">Memuat kategori...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <AppModal
      :open="showForm"
      :title="editingId ? 'Edit kategori' : 'Tambah kategori'"
      subtitle="Nama kategori harus unik dan mudah dikenali kasir."
      :close-disabled="saving"
      @close="closeForm"
    >
      <div v-if="errorMsg" class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <form id="category-form" class="form-stack" @submit.prevent="saveCategory">
        <label class="field">
          <span class="field-label">Nama kategori</span>
          <input
            v-model="name"
            class="input"
            type="text"
            required
            maxlength="100"
            placeholder="Misal: Minuman"
          />
        </label>
      </form>

      <template #footer>
        <button type="button" class="btn btn-secondary" :disabled="saving" @click="closeForm">
          Batal
        </button>
        <button type="submit" form="category-form" class="btn btn-primary" :disabled="saving">
          {{ saving ? 'Menyimpan...' : editingId ? 'Simpan perubahan' : 'Tambah kategori' }}
        </button>
      </template>
    </AppModal>
  </main>
</template>
