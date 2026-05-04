<script setup>
import LoadingSpinner from './LoadingSpinner.vue';

defineProps({
  user: {
    type: Object,
    default: null,
  },
  busy: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['logout']);
</script>

<template>
  <aside class="flex min-h-full flex-col rounded-2xl border border-slate-200 bg-white/90 shadow-lg backdrop-blur">
    <div class="p-4">
      <nav>
        <div class="rounded-xl bg-slate-900 p-3 text-sm font-medium text-white shadow-sm">
          Dashboard
        </div>
      </nav>
    </div>

    <footer class="lg:mt-auto">
      <hr class="border-[#c2c2c2]">
      <div class="text-center mt-4">
        <p class="mt-1 break-all text-sm font-semibold text-slate-800">{{ user?.email || '-' }}</p>
      </div>

      <div class="p-2">
        <button
            :disabled="busy"
            @click="$emit('logout')"
            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 px-3 py-2 bg-slate-900 p-3 text-sm font-medium text-white transition hover:bg-slate-900/90 disabled:opacity-50"
        >
            <LoadingSpinner v-if="busy" color="text-white" />
            <span>{{ busy ? 'Logging out...' : 'Logout' }}</span>
        </button>
      </div>
    </footer>
  </aside>
</template>
