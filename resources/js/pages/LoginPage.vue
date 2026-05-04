<script setup>
import { reactive, ref } from 'vue';
import LoadingSpinner from '../components/LoadingSpinner.vue';
import api, { setToken } from '../lib/api';

const loading = ref(false);
const formError = ref('');
const successMsg = ref('');
const logoUrl = '/image/nordic.jpg';
const showPassword = ref(false);
const fieldErrors = reactive({
  email: '',
  password: '',
  credentials: '',
});

const form = reactive({
  email: '',
  password: '',
});

async function submitLogin() {
  loading.value = true;
  formError.value = '';
  successMsg.value = '';
  fieldErrors.email = '';
  fieldErrors.password = '';
  fieldErrors.credentials = '';

  try {
    const { data } = await api.post('/login', {
      email: form.email,
      password: form.password,
    });

    setToken(data.token);
    successMsg.value = data?.message || 'Login Successfully';

    setTimeout(() => {
      window.location.href = '/dashboard';
    }, 900);
  } catch (error) {
    const emailError = error?.response?.data?.errors?.email?.[0] || '';
    const passwordError = error?.response?.data?.errors?.password?.[0] || '';

    if (
      emailError === 'Your email and password are wrong.' &&
      passwordError === 'Your email and password are wrong.'
    ) {
      fieldErrors.credentials = 'Your email and password are wrong.';
      fieldErrors.email = '';
      fieldErrors.password = '';
    } else {
      fieldErrors.email = emailError;
      fieldErrors.password = passwordError;
    }

    if (!fieldErrors.email && !fieldErrors.password && !fieldErrors.credentials) {
      formError.value =
        error?.response?.data?.message ||
        'Login failed. Please check your credentials.';
    }
  } finally {
    loading.value = false;
  }
}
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
        v-if="successMsg"
        class="fixed left-1/2 top-6 z-50 w-[min(90vw,28rem)] -translate-x-1/2 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-center text-sm font-medium text-emerald-700 shadow-lg"
        role="status"
      >
        {{ successMsg }}
      </div>
    </transition>

    <div class="mx-auto flex min-h-screen max-w-7xl items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
      <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white/85 p-8 shadow-xl backdrop-blur">
        <div class="flex justify-center items-center">
            <img :src="logoUrl" alt="logo" class="h-16 w-16 object-cover" />
        </div>
        <div
          v-if="formError"
          class="mt-6 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          {{ formError }}
        </div>

        

        <form class="mt-6 space-y-4" @submit.prevent="submitLogin">
          <div>
            <label class="mb-1 flex items-center justify-between gap-2 text-sm font-medium">
              <span class="text-slate-700">Email</span>
              <span v-if="fieldErrors.credentials" class="text-xs font-medium text-rose-600">
                {{ fieldErrors.credentials }}
              </span>
            </label>
            <input
              v-model="form.email"
              type="email"
              required
              autocomplete="email"
              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none ring-cyan-500 transition focus:ring-2"
              placeholder="test@example.com"
            />
            <p v-if="fieldErrors.email" class="mt-1 text-xs font-medium text-rose-600">
              {{ fieldErrors.email }}
            </p>
          </div>

          <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
            <div class="relative">
              <input
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                required
                autocomplete="current-password"
                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 pr-11 text-sm outline-none ring-cyan-500 transition focus:ring-2"
                placeholder="password"
              />

              <button
                type="button"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 transition hover:text-slate-700"
                @click="showPassword = !showPassword"
              >
                <svg
                  v-if="showPassword"
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  class="h-5 w-5"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M10.58 10.58A2 2 0 0012 14a2 2 0 001.42-.58" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A9.77 9.77 0 0112 4.8c5.05 0 8.27 4.4 9 5.47a.91.91 0 010 .96 14.68 14.68 0 01-4.24 4.26" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6.61 6.62A14.42 14.42 0 003 10.27a.91.91 0 000 .96C3.73 12.3 6.95 16.7 12 16.7c1.68 0 3.16-.49 4.47-1.2" />
                </svg>

                <svg
                  v-else
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  class="h-5 w-5"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.46 12.27C3.73 10.2 6.95 5.8 12 5.8s8.27 4.4 9.54 6.47a.91.91 0 010 .96C20.27 15.3 17.05 19.7 12 19.7s-8.27-4.4-9.54-6.47a.91.91 0 010-.96z" />
                  <circle cx="12" cy="12.75" r="3" />
                </svg>
              </button>
            </div>
            <p v-if="fieldErrors.password" class="mt-1 text-xs font-medium text-rose-600">
              {{ fieldErrors.password }}
            </p>
          </div>

          <button
            :disabled="loading"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl  px-4 py-2.5 bg-slate-900 hover:bg-slate-900/90 p-3 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-60"
          >
            <LoadingSpinner v-if="loading" color="text-white" />
            <span>{{ loading ? 'Logging in...' : 'Log In' }}</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</template>
