<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import AppSidebar from '../components/AppSidebar.vue';
import LoadingSpinner from '../components/LoadingSpinner.vue';
import api, { authHeaders, clearToken, getToken } from '../lib/api';

const user = ref(null);
const products = ref([]);
const cart = reactive({});

const initialLoading = ref(true);
const loading = reactive({
  products: false,
  order: false,
  logout: false,
});

const notice = reactive({
  type: '',
  message: '',
});

let noticeTimeoutId = null;

const cartItems = computed(() =>
  products.value
    .map((p) => ({ ...p, quantity: Number(cart[p.id] || 0) }))
    .filter((item) => item.quantity > 0)
);

const cartTotal = computed(() =>
  cartItems.value.reduce((sum, item) => sum + Number(item.price) * item.quantity, 0)
);

const invalidItems = computed(() =>
  cartItems.value.filter((item) => item.quantity > Number(item.stock))
);

function setNotice(type, message) {
  if (noticeTimeoutId) {
    clearTimeout(noticeTimeoutId);
    noticeTimeoutId = null;
  }

  notice.type = type;
  notice.message = message;

  if (type === 'success' && message) {
    noticeTimeoutId = window.setTimeout(() => {
      clearNotice();
    }, 3000);
  }
}

function clearNotice() {
  if (noticeTimeoutId) {
    clearTimeout(noticeTimeoutId);
    noticeTimeoutId = null;
  }

  notice.type = '';
  notice.message = '';
}

function redirectToLogin() {
  window.location.href = '/login';
}

async function fetchMe() {
  const token = getToken();
  if (!token) {
    redirectToLogin();
    return;
  }

  try {
    const { data } = await api.get('/me', { headers: authHeaders() });
    user.value = data;
  } catch (_) {
    clearToken();
    redirectToLogin();
  }
}

async function fetchProducts() {
  loading.products = true;
  clearNotice();

  try {
    const { data } = await api.get('/products', { headers: authHeaders() });
    products.value = data;

    products.value.forEach((product) => {
      if (cart[product.id] == null) {
        cart[product.id] = 0;
      }
    });
  } catch (error) {
    setNotice('error', error?.response?.data?.message || 'Could not load products.');
  } finally {
    loading.products = false;
  }
}

function adjustQty(productId) {
  const product = products.value.find((p) => p.id === productId);
  const qty = Number(cart[productId] ?? 0);
  const normalizedQty = Number.isNaN(qty) ? 0 : Math.max(0, Math.floor(qty));

  if (!product) {
    cart[productId] = normalizedQty;
    return;
  }

  cart[productId] = normalizedQty;

  if (normalizedQty > Number(product.stock)) {
    setNotice('error', `Insufficient stock for product '${product.name}'.`);
    return;
  }
}

function validateProductQty(productId) {
  adjustQty(productId);
}

async function placeOrder() {
  if (cartItems.value.length === 0) {
    setNotice('error', 'Select at least one product before placing an order.');
    return;
  }

  if (invalidItems.value.length > 0) {
    const message = invalidItems.value
      .map(
        (item) =>
          `Insufficient stock for product '${item.name}' (requested ${item.quantity}, available ${item.stock}).`
      )
      .join(' ');

    setNotice('error', message);
    return;
  }

  loading.order = true;
  clearNotice();

  try {
    const { data } = await api.post(
      '/orders',
      {
        items: cartItems.value.map((item) => ({
          product_id: item.id,
          quantity: item.quantity,
        })),
      },
      { headers: authHeaders() }
    );

    Object.keys(cart).forEach((key) => delete cart[key]);
    await fetchProducts();
    setNotice('success', data?.message || 'order placed successfully');
  } catch (error) {
    setNotice(
      'error',
      error?.response?.data?.errors?.items?.[0] ||
        error?.response?.data?.message ||
        'Order failed. Please try again.'
    );
  } finally {
    loading.order = false;
  }
}

async function logout() {
  loading.logout = true;

  try {
    await api.post('/logout', {}, { headers: authHeaders() });
  } catch (_) {
    // Ignore API failure and clear local auth state anyway.
  } finally {
    clearToken();
    redirectToLogin();
  }
}

onMounted(async () => {
  initialLoading.value = true;
  try {
    await fetchMe();
    if (user.value) {
      await fetchProducts();
    }
  } finally {
    initialLoading.value = false;
  }
});

onBeforeUnmount(() => {
  if (noticeTimeoutId) {
    clearTimeout(noticeTimeoutId);
  }
});
</script>

<template>
  <div class="min-h-screen bg-[radial-gradient(circle_at_20%_0%,#f0f9ff_0,#f8fafc_50%,#eef2ff_100%)] text-slate-900">
    <transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="-translate-y-2 opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="translate-y-0 opacity-100"
      leave-to-class="-translate-y-2 opacity-0"
    >
      <div
        v-if="notice.message"
        class="fixed left-1/2 top-6 z-50 w-[min(90vw,28rem)] -translate-x-1/2 rounded-xl border px-4 py-3 text-center text-sm font-medium shadow-lg"
        :class="notice.type === 'error'
          ? 'border-rose-300 bg-rose-50 text-rose-700'
          : 'border-emerald-300 bg-emerald-50 text-emerald-700'"
        role="status"
      >
        {{ notice.message }}
      </div>
    </transition>

    <div class="mx-auto px-4 py-8 sm:px-6 lg:px-8">
      <div class="grid min-h-[80vh] grid-cols-1 gap-4 lg:grid-cols-[20%_80%]">
        <AppSidebar :user="user" :busy="loading.logout" @logout="logout" />

        <main class="rounded-2xl border border-slate-200 bg-white/90 p-6 shadow-lg backdrop-blur">
          <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="text-md font-semibold text-[#000000]">Welcome {{ user?.name || 'User' }}</p>
            </div>

            <button
              :disabled="loading.products"
              @click="fetchProducts"
              class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 disabled:opacity-50"
            >
              <LoadingSpinner v-if="loading.products" />
              <span>{{ loading.products ? 'Refreshing...' : 'Refresh' }}</span>
            </button>
          </div>

          <div
            v-if="initialLoading || (loading.products && products.length === 0)"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
          >
            <div
              v-for="n in 6"
              :key="n"
              class="animate-pulse rounded-xl border border-slate-200 bg-slate-50 p-4"
            >
              <div class="h-4 w-2/3 rounded bg-slate-200"></div>
              <div class="mt-3 h-3 w-1/3 rounded bg-slate-200"></div>
              <div class="mt-2 h-3 w-1/4 rounded bg-slate-200"></div>
              <div class="mt-4 h-8 w-full rounded bg-slate-200"></div>
            </div>
          </div>

          <div
            v-else-if="products.length === 0"
            class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500"
          >
            No products available.
          </div>

          <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
              v-for="product in products"
              :key="product.id"
              class="rounded-xl border border-slate-200 bg-slate-50 p-4"
            >
              <div class="flex items-start justify-between gap-2">
                <h3 class="font-semibold text-slate-900">{{ product.name }}</h3>
              </div>

              <p class="mt-3 text-sm text-slate-600">Price: ${{ Number(product.price).toFixed(2) }}</p>
              <p class="text-sm text-slate-600">Stock: {{ product.stock }}</p>

              <label class="mt-4 block text-xs font-medium uppercase tracking-wide text-slate-500">Quantity</label>
              <input
                type="number"
                min="0"
                :max="product.stock"
                v-model.number="cart[product.id]"
                @change="validateProductQty(product.id)"
                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm outline-none ring-cyan-500 transition focus:ring-2"
              />
            </article>
          </div>

          <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Order summary</p>
                <p class="mt-1 text-lg font-bold">${{ cartTotal.toFixed(2) }}</p>
                <p class="text-sm text-slate-600">{{ cartItems.length }} selected item(s)</p>
              </div>

              <button
                :disabled="loading.order || cartItems.length === 0"
                @click="placeOrder"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-900/90 disabled:cursor-not-allowed disabled:opacity-50"
              >
                <LoadingSpinner v-if="loading.order" color="text-white" />
                <span>{{ loading.order ? 'Placing order...' : 'Place Order' }}</span>
              </button>
            </div>
          </div>
        </main>
      </div>
    </div>
  </div>
</template>
