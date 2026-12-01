const apiUrl = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api';
const assetBaseUrl = apiUrl.replace(/\/api\/?$/, '');

const imagesBySku = {
  'PRD-001': 'prd-001.jpg',
  'PRD-002': 'prd-002.jpg',
  'PRD-003': 'prd-003.jpg',
  'PRD-004': 'prd-004.jpg',
  'PRD-005': 'prd-005.jpg',
};

const imagesByName = {
  'Air Mineral Botol 600ml': 'prd-001.jpg',
  'Kopi Susu Kaleng 240ml': 'prd-002.jpg',
  'Roti Coklat Kemasan': 'prd-003.jpg',
  'Keripik Kentang Original': 'prd-004.jpg',
  'Pulpen Hitam Gel': 'prd-005.jpg',
};

export const defaultProductImage = `${assetBaseUrl}/image/default.jpg`;

export const productImageUrl = (product) => {
  const storedImage = String(product?.image || '').trim();

  if (storedImage) {
    if (/^https?:\/\//i.test(storedImage)) {
      return storedImage;
    }

    return `${assetBaseUrl}/${storedImage.replace(/^\/+/, '')}`;
  }

  const sku = String(product?.sku || '').trim().toUpperCase();
  const name = String(product?.name || '').trim();
  const filename = imagesBySku[sku] || imagesByName[name] || 'default.jpg';
  return `${assetBaseUrl}/image/${filename}`;
};

export const handleProductImageError = (event) => {
  const image = event.target;
  if (!image || image.dataset.fallbackApplied === 'true') {
    return;
  }
  image.dataset.fallbackApplied = 'true';
  image.src = defaultProductImage;
};
