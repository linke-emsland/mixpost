<script setup>
// KV Emsland: Pop-ups mit Neuigkeiten. Jede Person sieht jedes Pop-up einmal, nach langer Pause
// höchstens die drei neuesten (entscheidet der Server). "Verstanden" markiert alle als gesehen.
import { computed, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import DialogModal from '@/Components/Modal/DialogModal.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import KvPopupText from '@/Components/Kv/KvPopupText.vue'

const props = defineProps({
  // Vorschau in der Admin-Konsole: zeigt genau diese, ohne etwas zu speichern
  preview: { type: Array, default: null }
})

const emit = defineEmits(['close'])

const erledigt = ref(new Set())
const index = ref(0)

const liste = computed(() =>
  props.preview ?? (usePage().props.kv?.popups || []).filter(p => !erledigt.value.has(p.id))
)

watch(
  () => liste.value.map(p => p.id).join(','),
  () => {
    if (index.value >= liste.value.length) index.value = 0
  }
)

const aktuell = computed(() => liste.value[index.value] || null)
const letztes = computed(() => index.value >= liste.value.length - 1)

const schliessen = () => {
  if (props.preview) {
    index.value = 0
    emit('close')
    return
  }

  const ids = liste.value.map(p => p.id)
  ids.forEach(id => erledigt.value.add(id))
  erledigt.value = new Set(erledigt.value)
  index.value = 0
  axios.post(route('kv.popups.seen')).catch(() => {})
}
</script>
<template>
  <DialogModal :show="!!aktuell" max-width="md" :closeable="true" @close="schliessen">
    <template #header>
      <span class="flex items-center gap-xs">
        <span aria-hidden="true">📣</span>
        <span>{{ aktuell?.title }}</span>
      </span>
    </template>
    <template #body>
      <KvPopupText :text="aktuell?.text || ''" />
      <div v-if="liste.length > 1" class="mt-m text-xs text-fg-neutral-secondary">
        {{ $t('{n} of {total}', { n: index + 1, total: liste.length }) }}
      </div>
    </template>
    <template #footer>
      <TertiaryButton v-if="index > 0" @click="index--">Back</TertiaryButton>
      <PrimaryButton v-if="!letztes" class="ml-xs" @click="index++">Next</PrimaryButton>
      <PrimaryButton v-else class="ml-xs" @click="schliessen">Got it</PrimaryButton>
    </template>
  </DialogModal>
</template>
