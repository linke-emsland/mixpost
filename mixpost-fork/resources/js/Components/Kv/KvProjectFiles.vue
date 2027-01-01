<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland: working files (Affinity, Photoshop, video projects …) of a post.
// They live in a shared folder of the party cloud – Mixpost only creates/lists the folder,
// upload happens in the cloud tab, download comes straight from the cloud.
import { onMounted, onUnmounted, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useKvPost, formatBytes, formatAge } from '@/Composables/useKv'
import useNotifications from '@/Composables/useNotifications'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'

const kv = useKvPost()
const { notify } = useNotifications()

const enabled = !!usePage().props.kv?.cloud
const loading = ref(false)
const opening = ref(false)
const files = ref([])
const folderLink = ref(null)
const storage = ref(null)
const error = ref(null)

const load = async () => {
  if (!enabled || !kv?.postId || loading.value) return
  loading.value = true

  try {
    const { data } = await axios.get(route('kv.posts.files', { post: kv.postId }))
    files.value = data.dateien || []
    folderLink.value = data.ordner_link
    storage.value = data.speicher
    error.value = null
  } catch (e) {
    error.value = e.response?.data?.message || e.message
  } finally {
    loading.value = false
  }
}

const upload = async () => {
  // Open the tab right away (popup blockers), then point it at the folder
  const tab = window.open('', '_blank')
  opening.value = true

  try {
    const { data } = await axios.post(route('kv.posts.files.folder', { post: kv.postId }))
    folderLink.value = data.ordner_link
    if (tab) {
      tab.opener = null
      tab.location.href = data.ordner_link
    } else {
      window.open(data.ordner_link, '_blank', 'noopener')
    }
  } catch (e) {
    tab?.close()
    notify('error', e.response?.data?.message || e.message)
  } finally {
    opening.value = false
  }
}

const remove = async file => {
  if (!confirm(t('Delete "{name}" from the cloud? This cannot be undone here.', { name: file.name }))) return

  try {
    await axios.delete(route('kv.posts.files.delete', { post: kv.postId }), { data: { pfad: file.pfad } })
    files.value = files.value.filter(f => f.pfad !== file.pfad)
  } catch (e) {
    notify('error', e.response?.data?.message || e.message)
  }
}

// Back from the cloud tab → refresh
const onVisible = () => document.visibilityState === 'visible' && load()

onMounted(() => {
  load()
  document.addEventListener('visibilitychange', onVisible)
})
onUnmounted(() => document.removeEventListener('visibilitychange', onVisible))
</script>
<template>
  <div v-if="enabled">
    <div class="flex items-center justify-between mb-xs gap-s">
      <div class="text-xs font-medium text-fg-neutral-secondary">
        Project files
        <span class="font-normal">(Affinity, Photoshop, video … – stored in the party cloud)</span>
      </div>
      <div v-if="storage?.prozent !== null && storage?.prozent !== undefined" class="text-xs" :class="storage.prozent >= 90 ? 'text-fg-error font-semibold' : 'text-fg-neutral-secondary'">
        Cloud {{ storage.prozent }} % used · {{ formatBytes(storage.frei) }} free
      </div>
    </div>

    <div v-if="!kv?.postId" class="text-sm text-fg-neutral-secondary">Available once the post is saved.</div>

    <div v-else class="rounded-default border border-border bg-surface">
      <div v-if="error" class="px-m py-s text-sm text-fg-error">{{ error }}</div>

      <ul v-if="files.length" class="divide-y divide-border">
        <li v-for="file in files" :key="file.pfad" class="group flex items-center gap-s px-m py-xs text-sm">
          <span class="grow min-w-0 truncate" :title="file.name">📄 {{ file.name }}</span>
          <span class="shrink-0 w-20 text-right text-xs text-fg-neutral-secondary">{{ formatBytes(file.groesse) }}</span>
          <span class="shrink-0 w-24 text-right text-xs text-fg-neutral-secondary">{{ formatAge(file.geaendert) }}</span>
          <a :href="file.download" class="shrink-0 text-primary-600 hover:underline text-xs" rel="noopener">Download</a>
          <button type="button" class="shrink-0 text-xs text-fg-error opacity-0 group-hover:opacity-100 cursor-pointer" @click="remove(file)">
            Delete
          </button>
        </li>
      </ul>
      <div v-else-if="!error" class="px-m py-s text-sm text-fg-neutral-secondary">
        {{ loading ? 'Loading…' : 'No project files yet.' }}
      </div>

      <div class="flex items-center gap-xs border-t border-border px-m py-xs">
        <SecondaryButton size="sm" :disabled="opening" :is-loading="opening" @click="upload">Upload files ↗</SecondaryButton>
        <TertiaryButton size="sm" :disabled="loading" @click="load">Refresh</TertiaryButton>
        <a v-if="folderLink" :href="folderLink" target="_blank" rel="noopener" class="ml-auto text-xs text-primary-600 hover:underline">Open folder ↗</a>
      </div>
    </div>
    <p class="mt-xxs text-[11px] text-fg-neutral-secondary">
      "Upload files" opens this post's folder in the cloud – drop the files there. The list updates when you come back.
    </p>
  </div>
</template>
