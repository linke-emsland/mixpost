<script setup>
// KV Emsland: posts whose sharepics come from the calendar tool (event posts and recurring posts).
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { eventId } from '@/Composables/useKv'
import Input from '@/Components/Form/Input.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'

const props = defineProps({
  form: { type: Object, required: true },
  type: { type: String, required: true }, // termin | serie
  path: { type: String, default: null }, // fixed path for recurring posts
  series: { type: String, default: null },
  disabled: { type: Boolean, default: false }
})

const base = computed(() => (usePage().props.kv?.calendar?.url || '').replace(/\/$/, ''))

const id = computed(() => eventId(props.form.kv.event))

const url = computed(() => {
  const path = props.type === 'termin' ? id.value : props.path
  return path && base.value ? `${base.value}/insta/${path}` : null
})

const frameHeight = ref(900)

defineExpose({ url })
</script>
<template>
  <div class="flex flex-col gap-m">
    <div v-if="type === 'termin'">
      <div class="text-xs font-medium text-fg-neutral-secondary mb-xs">Event (Zetkin ID or link)</div>
      <div class="flex items-center gap-s">
        <Input v-model="form.kv.event" :disabled="disabled" placeholder="e.g. 32763 or https://app.zetkin.org/…/events/32763" class="max-w-md" />
        <span v-if="form.kv.event && !id" class="text-xs text-fg-error">No event ID found</span>
        <span v-else-if="id" class="text-xs text-fg-neutral-secondary">ID {{ id }}</span>
      </div>
    </div>

    <div v-else class="text-sm">
      <span class="rounded-full bg-container-neutral px-s py-xxs text-xs">Recurring</span>
      <span v-if="series" class="ml-xs font-medium">{{ series }}</span>
      <span class="ml-xs text-fg-neutral-secondary">· {{ path }}</span>
    </div>

    <div v-if="url">
      <div class="flex items-center justify-between mb-xs">
        <div class="text-xs font-medium text-fg-neutral-secondary">Sharepics from the calendar tool</div>
        <SecondaryButton size="sm" :href="url" native target="_blank" rel="noopener">Open in calendar tool ↗</SecondaryButton>
      </div>
      <iframe
        :src="url"
        :style="{ height: frameHeight + 'px' }"
        class="w-full rounded-default border border-border bg-white"
        allow="web-share; clipboard-write"
        loading="lazy"
        title="Calendar tool"
      />
      <p class="mt-xs text-xs text-fg-neutral-secondary">
        Share directly from here, or open the calendar tool in a new tab if the share dialog does not appear.
      </p>
    </div>
    <div v-else-if="type === 'termin'" class="text-sm text-fg-neutral-secondary">
      Enter the event to see its sharepics.
    </div>
  </div>
</template>
