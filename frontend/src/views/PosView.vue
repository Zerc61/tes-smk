<script setup>
import { ref, computed, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';

const products = ref([]);
const cartRows = ref([
  { product_id: '', quantity: 1 },
]);
const submitting = ref(false);
const loading = ref(false);
const message = ref('');
const errorMsg = ref('');
const lastInvoice = ref(null);

const fetchProducts = async () => {
  loading.value = true;
  try {
    const { data } = await api.get('/products');
    products.value = data.data;
    if (cartRows.value.length === 1 && !cartRows.value[0].product_id && products.value.length > 0) {
      cartRows.value[0].product_id = products.value[0].id;
    }
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat daftar produk.');
  } finally {
    loading.value = false;
  }
};

const addRow = () => {
  const defaultProductId = products.value[0]?.id || '';
  cartRows.value.push({ product_id: defaultProductId, quantity: 1 });
};

const removeRow = (index) => {
  if (cartRows.value.length > 1) {
    cartRows.value.splice(index, 1);
  }
};

const findProduct = (id) => products.value.find((product) => product.id === Number(id));

const enrichedRows = computed(() => {
  return cartRows.value.map((row) => {
    const product = findProduct(row.product_id);
    const quantity = Number(row.quantity) || 0;
    const unitPrice = product ? Number(product.selling_price) : 0;
    const subtotal = quantity > 0 ? unitPrice * quantity : 0;
    return {
      ...row,
      product,
      unitPrice,
      subtotal,
      exceedsStock: product ? quantity > Number(product.stock) : false,
    };
  });
});

const grandTotal = computed(() => {
  return enrichedRows.value.reduce((sum, item) => sum + item.subtotal, 0);
});

const hasStockError = computed(() => enrichedRows.value.some((item) => item.exceedsStock));

const submitTransaction = async () => {
  message.value = '';
  errorMsg.value = '';
  lastInvoice.value = null;

  const payloadItems = cartRows.value
    .filter((row) => row.product_id && Number(row.quantity) > 0)
    .map((row) => ({
      product_id: Number(row.product_id),
      quantity: Number(row.quantity),
    }));

  if (payloadItems.length === 0) {
    errorMsg.value = 'Pilih minimal 1 produk dan jumlah yang valid.';
    return;
  }

  submitting.value = true;
  try {
    const { data } = await api.post('/transactions', { items: payloadItems });
    message.value = data.message;
    lastInvoice.value = data.data;
    cartRows.value = [{ product_id: products.value[0]?.id || '', quantity: 1 }];
    await fetchProducts();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Transaksi gagal diproses.');
  } finally {
    submitting.value = false;
  }
};

onMounted(fetchProducts);
</script>

<template>
  <div>
    <h2>Transaksi Kasir (Multi-Item)</h2>
    <p v-if="message" class="success" role="status">
      {{ message }} — No. Invoice: <strong>{{ lastInvoice?.invoice_number }}</strong>
    </p>
    <p v-if="errorMsg" class="error" role="alert">{{ errorMsg }}</p>
    <p v-if="loading" class="muted" role="status">Memuat produk...</p>

    <form @submit.prevent="submitTransaction">
      <table>
        <thead>
          <tr>
            <th scope="col">Produk</th>
            <th scope="col">Stok</th>
            <th scope="col">Harga Satuan</th>
            <th scope="col">Qty</th>
            <th scope="col">Subtotal</th>
            <th scope="col">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, idx) in enrichedRows" :key="idx">
            <td>
              <select
                v-model="cartRows[idx].product_id"
                :aria-label="`Produk baris ${idx + 1}`"
                required
              >
                <option value="" disabled>Pilih Produk</option>
                <option v-for="product in products" :key="product.id" :value="product.id">
                  {{ product.sku }} - {{ product.name }}
                </option>
              </select>
            </td>
            <td>{{ item.product ? item.product.stock : '-' }}</td>
            <td>Rp {{ item.unitPrice.toLocaleString('id-ID') }}</td>
            <td>
              <input
                v-model.number="cartRows[idx].quantity"
                type="number"
                min="1"
                :aria-label="`Jumlah baris ${idx + 1}`"
                required
                style="width: 80px;"
              />
              <small v-if="item.exceedsStock" class="error">Melebihi stok!</small>
            </td>
            <td>Rp {{ item.subtotal.toLocaleString('id-ID') }}</td>
            <td>
              <button
                type="button"
                :disabled="cartRows.length === 1 || submitting"
                @click="removeRow(idx)"
              >
                Hapus
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <div class="actions">
        <button type="button" :disabled="submitting" @click="addRow">+ Tambah Item</button>
        <div class="total-box">
          Total Keseluruhan: <strong>Rp {{ grandTotal.toLocaleString('id-ID') }}</strong>
        </div>
        <button type="submit" :disabled="submitting || loading || hasStockError">
          {{ submitting ? 'Menyimpan...' : 'Simpan Transaksi' }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 14px;
}
th,
td {
  border: 1px solid #cbd5e1;
  padding: 8px;
  text-align: left;
}
select,
input,
button {
  padding: 6px 8px;
}
.actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.total-box {
  font-size: 1.1rem;
}
.success {
  color: #15803d;
}
.error {
  color: #b91c1c;
  display: block;
}
.muted {
  color: #64748b;
}
</style>
