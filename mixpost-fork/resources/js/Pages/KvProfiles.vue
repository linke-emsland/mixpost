<script setup>
// KV Emsland: Instagram profiles and the Telegram group that gets the messages for each of them.
import { reactive, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Input from '@/Components/Form/Input.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import useNotifications from '@/Composables/useNotifications'

const props = defineProps({
  profiles: { type: Array, required: true },
  standard_gruppe: { type: String, default: '' }
})

const { notify } = useNotifications()

const editing = ref(null)
const edit = reactive({ name: '', handle: '', telegram_gruppe: '' })
const add = reactive({ name: '', handle: '', telegram_gruppe: '' })

const options = {
  preserveScroll: true,
  onError: errors => notify('error', errors)
}

const startEdit = profile => {
  editing.value = profile.id
  Object.assign(edit, { name: profile.name, handle: profile.handle, telegram_gruppe: profile.telegram_gruppe || '' })
}

const saveEdit = id => {
  router.put(route('kv.profiles.update', { profile: id }), { ...edit }, { ...options, onSuccess: () => (editing.value = null) })
}

const create = () => {
  router.post(route('kv.profiles.store'), { ...add }, {
    ...options,
    onSuccess: () => Object.assign(add, { name: '', handle: '', telegram_gruppe: '' })
  })
}

const remove = profile => {
  if (confirm(`Delete @${profile.handle}? Posts keep their text, but lose this profile.`)) {
    router.delete(route('kv.profiles.delete', { profile: profile.id }), options)
  }
}

const move = (index, step) => {
  const ids = props.profiles.map(p => p.id)
  const target = index + step
  if (target < 0 || target >= ids.length) return
  ;[ids[index], ids[target]] = [ids[target], ids[index]]
  router.post(route('kv.profiles.sort'), { ids }, options)
}
</script>
<template>
  <Head title="Profiles" />

  <div class="w-full mx-auto row-py">
    <PageHeader title="Profiles" />

    <div class="row-px max-w-[960px]">
      <p class="text-sm text-fg-neutral-secondary mb-l">
        The Instagram profiles you post for. Each post gets one or more profiles – the first one posts, the others are
        collaborators. Reminders and updates go to the Telegram group of the first profile; if it has none, to the
        default group
        <code class="rounded bg-container-neutral px-1">{{ standard_gruppe || 'KV_TELEGRAM_GRUPPE (not set)' }}</code>.
      </p>

      <div class="rounded-default border border-border bg-surface divide-y divide-border">
        <div class="hidden md:grid grid-cols-[1fr_1fr_1fr_auto] gap-s px-m py-xs text-xs font-medium text-fg-neutral-secondary">
          <span>Name</span><span>Instagram</span><span>Telegram group (chat ID)</span><span />
        </div>

        <div v-for="(profile, index) in profiles" :key="profile.id" class="px-m py-s">
          <div v-if="editing === profile.id" class="grid md:grid-cols-[1fr_1fr_1fr_auto] gap-s items-center">
            <Input v-model="edit.name" placeholder="Name" />
            <Input v-model="edit.handle" placeholder="handle" />
            <Input v-model="edit.telegram_gruppe" placeholder="empty = default group" />
            <div class="flex gap-xs">
              <PrimaryButton size="sm" @click="saveEdit(profile.id)">Save</PrimaryButton>
              <TertiaryButton size="sm" @click="editing = null">Cancel</TertiaryButton>
            </div>
          </div>

          <div v-else class="grid md:grid-cols-[1fr_1fr_1fr_auto] gap-s items-center">
            <span class="font-medium">{{ profile.name }}</span>
            <a :href="`https://www.instagram.com/${profile.handle}/`" target="_blank" rel="noopener" class="text-primary-600 hover:underline"
              >@{{ profile.handle }}</a
            >
            <span class="text-sm" :class="profile.telegram_gruppe ? '' : 'text-fg-neutral-secondary'">
              {{ profile.telegram_gruppe || 'default group' }}
            </span>
            <div class="flex items-center gap-xxs">
              <TertiaryButton size="xs" :disabled="index === 0" aria-label="Move up" @click="move(index, -1)">↑</TertiaryButton>
              <TertiaryButton size="xs" :disabled="index === profiles.length - 1" aria-label="Move down" @click="move(index, 1)">↓</TertiaryButton>
              <SecondaryButton size="xs" @click="startEdit(profile)">Edit</SecondaryButton>
              <TertiaryButton size="xs" class="text-fg-error!" @click="remove(profile)">Delete</TertiaryButton>
            </div>
          </div>
        </div>

        <form class="px-m py-s grid md:grid-cols-[1fr_1fr_1fr_auto] gap-s items-center bg-container-neutral/40" @submit.prevent="create">
          <Input v-model="add.name" placeholder="Name, e.g. Die Linke Haren" />
          <Input v-model="add.handle" placeholder="Instagram handle" />
          <Input v-model="add.telegram_gruppe" placeholder="Telegram chat ID (optional)" />
          <PrimaryButton type="submit" size="sm" :disabled="!add.name || !add.handle">Add</PrimaryButton>
        </form>
      </div>

      <p class="text-xs text-fg-neutral-secondary mt-s">
        Tip: the chat ID of a Telegram group starts with -100… – n8n shows it when the bot receives a message there.
      </p>
    </div>
  </div>
</template>
