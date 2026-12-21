<script setup>
// KV Emsland: choose the Instagram profiles of a post. The first one is the main profile
// (it posts and its Telegram group gets the reminders), the others are collaborators.
import { computed } from 'vue'
import { usePage, Link } from '@inertiajs/vue3'

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  disabled: { type: Boolean, default: false }
})

const emit = defineEmits(['update:modelValue'])

const profiles = computed(() => usePage().props.kv?.profiles ?? [])

const position = id => props.modelValue.indexOf(id)

const toggle = id => {
  if (props.disabled) {
    return
  }

  const selected = props.modelValue.slice()
  const index = selected.indexOf(id)

  if (index > -1) {
    selected.splice(index, 1)
  } else {
    selected.push(id)
  }

  emit('update:modelValue', selected)
}

const makeMain = id => {
  const selected = props.modelValue.filter(item => item !== id)
  emit('update:modelValue', [id, ...selected])
}
</script>
<template>
  <div>
    <div class="flex items-center justify-between mb-xs">
      <div class="text-xs font-medium text-fg-neutral-secondary">Profiles</div>
      <div v-if="modelValue.length > 1" class="text-xs text-fg-neutral-secondary">
        Collab · first profile posts, the others are added as collaborators
      </div>
    </div>

    <div v-if="profiles.length" class="flex flex-wrap gap-xs">
      <div
        v-for="profile in profiles"
        :key="profile.id"
        class="inline-flex items-center rounded-full border text-sm transition-colors"
        :class="
          position(profile.id) > -1
            ? 'border-primary-500 bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300'
            : 'border-border text-fg-neutral-primary hover:bg-container-neutral'
        "
      >
        <button
          type="button"
          class="px-s py-xxs cursor-pointer disabled:cursor-default"
          :disabled="disabled"
          :title="profile.name"
          @click="toggle(profile.id)"
        >
          @{{ profile.handle }}
        </button>
        <span
          v-if="position(profile.id) === 0 && modelValue.length > 1"
          class="mr-xs rounded-full bg-primary-500 px-1.5 text-[10px] font-semibold text-white"
          >main</span
        >
        <button
          v-else-if="position(profile.id) > 0 && !disabled"
          v-tooltip="'Make main profile'"
          type="button"
          class="mr-xs rounded-full px-1 text-[11px] text-primary-600 hover:bg-primary-100 cursor-pointer"
          @click="makeMain(profile.id)"
        >
          ↑
        </button>
      </div>
    </div>

    <div v-else class="text-sm text-fg-neutral-secondary">
      No profiles yet.
      <Link :href="route('kv.profiles.index')" class="text-primary-600 underline">Add profiles</Link>
    </div>
  </div>
</template>
