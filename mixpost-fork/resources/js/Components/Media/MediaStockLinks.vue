<script setup>
// KV Emsland: instead of a built-in stock search, big buttons to the image sources we use.
// Download the image there, then upload it under "Uploads".
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'

defineProps({
  columns: { type: Number, default: 3 }
})

const links = computed(() => usePage().props.kv?.stock_links ?? [])

const colors = {
  Unsplash: 'bg-black text-white',
  Pexels: 'bg-[#05a081] text-white',
  Lissi: 'bg-[#e3000f] text-white'
}

// The media pages expect these from every source
const selected = ref([])
const deselectAll = () => (selected.value = [])
const removeItems = () => {}

defineExpose({ selected, deselectAll, removeItems })
</script>
<template>
  <div>
    <p class="text-sm text-fg-neutral-secondary mb-base">
      Find an image there, download it and add it under <strong>Uploads</strong>.
    </p>
    <div class="grid gap-base sm:grid-cols-3">
      <a
        v-for="link in links"
        :key="link.name"
        :href="link.url"
        target="_blank"
        rel="noopener"
        class="group flex flex-col items-center justify-center gap-s rounded-default border border-border bg-surface p-l text-center transition-shadow hover:shadow-md"
      >
        <span
          class="flex size-16 items-center justify-center rounded-default text-2xl font-black"
          :class="colors[link.name] || 'bg-primary-500 text-white'"
          >{{ link.name.charAt(0) }}</span
        >
        <span class="text-base font-semibold">{{ link.name }}</span>
        <span class="text-xs text-fg-neutral-secondary">{{ link.description }}</span>
        <span class="text-xs text-primary-600 group-hover:underline">Open ↗</span>
      </a>
    </div>
  </div>
</template>
