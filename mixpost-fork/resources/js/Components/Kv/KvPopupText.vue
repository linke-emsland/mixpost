<script setup>
// KV Emsland: Text eines Pop-ups – Absätze, Zeilenumbrüche, **fett** und Links, sonst nur Text.
import { computed } from 'vue'

const props = defineProps({ text: { type: String, default: '' } })

const escape = s => s.replace(/[&<>"']/g, z => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[z])

const html = computed(() =>
  props.text
    .trim()
    .split(/\n\s*\n/)
    .map(absatz =>
      '<p>' +
      escape(absatz)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/(https?:\/\/[^\s<]+[^\s<.,;:!?)])/g, '<a href="$1" target="_blank" rel="noopener" class="text-primary-600 underline">$1</a>')
        .replace(/\n/g, '<br>') +
      '</p>'
    )
    .join('')
)
</script>
<template>
  <!-- eslint-disable-next-line vue/no-v-html -->
  <div class="kv-popup-text text-sm leading-relaxed" v-html="html" />
</template>
<style scoped>
.kv-popup-text :deep(p + p) {
  margin-top: 0.75em;
}
</style>
