<script setup>
// KV Emsland · Admin-Konsole → Pop-ups. Jede Person sieht jedes aktive Pop-up einmal beim nächsten Öffnen.
import { reactive, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/Admin.vue'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Input from '@/Components/Form/Input.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import KvPopups from '@/Components/Kv/KvPopups.vue'
import KvPopupText from '@/Components/Kv/KvPopupText.vue'
import useNotifications from '@/Composables/useNotifications'
import { t } from '@/Kv/sprache'

defineOptions({ layout: AdminLayout })

defineProps({
  popups: { type: Array, required: true }
})

const { notify } = useNotifications()

const leer = () => ({ title: '', text: '', active: true })
const neu = reactive(leer())
const editing = ref(null)
const edit = reactive(leer())
const preview = ref(null)

const options = {
  preserveScroll: true,
  onError: errors => notify('error', errors)
}

const create = () => {
  router.post(route('kv.popups.store'), { ...neu }, {
    ...options,
    onSuccess: () => {
      Object.assign(neu, leer())
      notify('success', 'Pop-up saved. Everyone sees it the next time they open Mixpost.')
    }
  })
}

const startEdit = popup => {
  editing.value = popup.id
  Object.assign(edit, { title: popup.title, text: popup.text, active: popup.active })
}

const saveEdit = id => {
  router.put(route('kv.popups.update', { popup: id }), { ...edit }, { ...options, onSuccess: () => (editing.value = null) })
}

const toggle = popup => {
  router.put(route('kv.popups.update', { popup: popup.id }), { title: popup.title, text: popup.text, active: !popup.active }, options)
}

const remove = popup => {
  if (confirm(t('Delete the pop-up "{title}"?', { title: popup.title }))) {
    router.delete(route('kv.popups.delete', { popup: popup.id }), options)
  }
}
</script>
<template>
  <Head title="Pop-ups" />

  <div class="w-full mx-auto row-py">
    <PageHeader title="Pop-ups" />

    <div class="row-px max-w-[960px]">
      <p class="text-sm text-fg-neutral-secondary mb-l">
        Everyone sees each active pop-up once, the next time they open Mixpost. Someone who has not been here for a long time only gets the three newest. New users only get pop-ups created after their account.
      </p>

      <form class="rounded-default border border-border bg-surface p-m flex flex-col gap-s mb-l" @submit.prevent="create">
        <div class="text-sm font-medium">New pop-up</div>
        <Input v-model="neu.title" maxlength="160" placeholder="Title, e.g. Stories: set the right tick" />
        <textarea
          v-model="neu.text"
          rows="4"
          maxlength="3000"
          placeholder="Text. Empty line = new paragraph, **bold**, links are clickable."
          class="w-full rounded-default border border-border bg-surface px-s py-xs text-sm"
        />
        <div class="flex flex-wrap items-center gap-xs">
          <PrimaryButton type="submit" size="sm" :disabled="!neu.title.trim() || !neu.text.trim()">Publish</PrimaryButton>
          <SecondaryButton size="sm" :disabled="!neu.title.trim() || !neu.text.trim()" @click="preview = [{ id: 0, ...neu }]">Preview</SecondaryButton>
        </div>
      </form>

      <div v-if="!popups.length" class="text-sm text-fg-neutral-secondary">No pop-ups yet.</div>

      <div class="flex flex-col gap-s">
        <div
          v-for="popup in popups"
          :key="popup.id"
          class="rounded-default border border-border bg-surface p-m"
          :class="{ 'opacity-60': !popup.active }"
        >
          <template v-if="editing === popup.id">
            <div class="flex flex-col gap-s">
              <Input v-model="edit.title" maxlength="160" />
              <textarea
                v-model="edit.text"
                rows="5"
                maxlength="3000"
                class="w-full rounded-default border border-border bg-surface px-s py-xs text-sm"
              />
              <div class="flex gap-xs">
                <PrimaryButton size="sm" :disabled="!edit.title.trim() || !edit.text.trim()" @click="saveEdit(popup.id)">Save</PrimaryButton>
                <TertiaryButton size="sm" @click="editing = null">Cancel</TertiaryButton>
              </div>
            </div>
          </template>

          <template v-else>
            <div class="flex flex-wrap items-start gap-s">
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-xs mb-xxs">
                  <span class="font-semibold">{{ popup.title }}</span>
                  <span
                    class="rounded-full px-1.5 text-[11px]"
                    :class="popup.source === 'update' ? 'bg-primary-500/15 text-primary-600' : 'bg-container-neutral text-fg-neutral-secondary'"
                    >{{ popup.source === 'update' ? 'Update' : 'Own' }}</span
                  >
                  <span v-if="!popup.active" class="rounded-full bg-container-warning px-1.5 text-[11px] text-fg-warning">Off</span>
                  <span class="text-xs text-fg-neutral-secondary">{{ popup.date }}</span>
                </div>
                <KvPopupText :text="popup.text" class="text-fg-neutral-secondary" />
                <div class="mt-s text-xs text-fg-neutral-secondary">
                  <span
                    v-tooltip="popup.seen.length ? popup.seen.join(', ') : ''"
                    class="underline decoration-dotted"
                    >{{ $t('Seen by {n} of {total}', { n: popup.seen.length, total: popup.seen.length + popup.not_seen.length }) }}</span
                  >
                  <span v-if="popup.not_seen.length"> · {{ $t('Not yet: {names}', { names: popup.not_seen.join(', ') }) }}</span>
                </div>
              </div>
              <div class="flex flex-wrap items-center gap-xxs">
                <TertiaryButton size="xs" @click="preview = [popup]">Preview</TertiaryButton>
                <SecondaryButton size="xs" @click="startEdit(popup)">Edit</SecondaryButton>
                <TertiaryButton size="xs" @click="toggle(popup)">{{ popup.active ? 'Turn off' : 'Turn on' }}</TertiaryButton>
                <TertiaryButton size="xs" class="text-fg-error!" @click="remove(popup)">Delete</TertiaryButton>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>
  </div>

  <KvPopups v-if="preview" :preview="preview" @close="preview = null" />
</template>
