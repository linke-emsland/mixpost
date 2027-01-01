<script setup>
// KV Emsland: Instagram format of the post. Choosing one by hand turns off the automatic switch
// (a single video becomes a reel, because Instagram shares single videos as reels).
import { computed } from 'vue'
import { FORMATS } from '@/Composables/useMediaChecks'

const props = defineProps({
  form: { type: Object, required: true },
  // Event and recurring posts get their images from the sharepic tool – no reels there
  sharepics: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  autoNote: { type: String, default: '' }
})

const options = computed(() => (props.sharepics ? ['feed', 'story'] : ['feed', 'story', 'reel']))
const current = computed(() => props.form.kv.format || 'feed')

const choose = value => {
  if (props.disabled) return
  props.form.kv.format = value
  props.form.kv.format_manual = true
}
</script>
<template>
  <div>
    <div class="text-xs font-medium text-fg-neutral-secondary mb-xs">Format</div>
    <div class="flex flex-wrap items-center gap-x-s gap-y-xs">
      <div class="inline-flex rounded-full border border-border p-0.5 text-sm" role="radiogroup" aria-label="Format">
        <button
          v-for="value in options"
          :key="value"
          type="button"
          role="radio"
          :aria-checked="current === value"
          :disabled="disabled"
          class="rounded-full px-m py-1 cursor-pointer disabled:cursor-default"
          :class="current === value ? 'bg-primary-500 text-white' : 'text-fg-neutral-secondary hover:text-fg-neutral'"
          @click="choose(value)"
        >
          {{ FORMATS[value].label }}
        </button>
      </div>
      <span class="text-xs text-fg-neutral-secondary">
        {{ $t(FORMATS[current].help) }} · {{ $t(FORMATS[current].recommend) }}
      </span>
    </div>
    <div v-if="autoNote" class="mt-xxs text-xs text-fg-neutral-secondary">{{ autoNote }}</div>
  </div>
</template>
