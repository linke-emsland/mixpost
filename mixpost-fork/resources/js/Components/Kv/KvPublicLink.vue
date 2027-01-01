<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland: read-only public link to this post (no login; guests can read comments, not write them).
import { onMounted, ref } from 'vue'
import { useKvPost, copyText } from '@/Composables/useKv'
import useNotifications from '@/Composables/useNotifications'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'

const kv = useKvPost()
const { notify } = useNotifications()

const url = ref(null)
const busy = ref(false)
const copied = ref(false)

const errorText = e => e.response?.data?.message || e.message

onMounted(async () => {
  if (!kv?.postId) return
  try {
    const { data } = await axios.get(route('kv.posts.public', { post: kv.postId }))
    url.value = data.url
  } catch (e) {
    // the post works without this – stay quiet
  }
})

const create = async () => {
  busy.value = true
  try {
    const { data } = await axios.post(route('kv.posts.public.create', { post: kv.postId }))
    url.value = data.url
    await copy()
  } catch (e) {
    notify('error', errorText(e))
  } finally {
    busy.value = false
  }
}

const copy = async () => {
  copied.value = await copyText(url.value)
  if (copied.value) setTimeout(() => (copied.value = false), 2000)
}

const turnOff = async () => {
  if (!confirm(t('Turn off the public link? Anyone who has it will no longer see the post. You can create a new one later.'))) return
  busy.value = true
  try {
    await axios.delete(route('kv.posts.public.delete', { post: kv.postId }))
    url.value = null
    notify('success', 'Public link turned off.')
  } catch (e) {
    notify('error', errorText(e))
  } finally {
    busy.value = false
  }
}
</script>
<template>
  <div>
    <div class="text-xs font-medium text-fg-neutral-secondary mb-xs">
      Public link
      <span class="font-normal">(view only – no login, guests can read comments but not write)</span>
    </div>

    <div v-if="!kv?.postId" class="text-sm text-fg-neutral-secondary">Available once the post is saved.</div>

    <div v-else-if="!url" class="flex flex-wrap items-center gap-xs">
      <SecondaryButton size="sm" :is-loading="busy" :disabled="busy" @click="create">Create public link</SecondaryButton>
      <span class="text-xs text-fg-neutral-secondary">Anyone with the link can see text, images, date and comments.</span>
    </div>

    <div v-else class="flex flex-col sm:flex-row sm:items-center gap-xs">
      <input
        :value="url"
        readonly
        class="grow min-w-0 rounded-default border border-border bg-container-neutral px-s py-1.5 text-sm"
        aria-label="Public link"
        @focus="$event.target.select()"
      />
      <div class="flex items-center gap-xxs shrink-0">
        <SecondaryButton size="sm" @click="copy">{{ copied ? 'Copied ✓' : 'Copy' }}</SecondaryButton>
        <a :href="url" target="_blank" rel="noopener noreferrer" class="text-sm text-primary-600 hover:underline px-xs">Open</a>
        <TertiaryButton size="sm" class="text-fg-error!" :disabled="busy" @click="turnOff">Turn off</TertiaryButton>
      </div>
    </div>
  </div>
</template>
