<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland: tidy up the project-file cloud – see what is old or big, delete what is no longer needed.
// Nothing is deleted automatically.
import { computed, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { formatBytes, formatAge } from '@/Composables/useKv'
import useNotifications from '@/Composables/useNotifications'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'

defineProps({ columns: { type: Number, default: 5 } })

const { notify } = useNotifications()

const loading = ref(false)
const deleting = ref(false)
const data = ref(null)
const error = ref(null)
const marked = ref([])
const sort = ref('size')

const load = async () => {
  loading.value = true
  try {
    data.value = (await axios.get(route('kv.cloud.index'))).data
    error.value = null
    marked.value = []
  } catch (e) {
    error.value = e.response?.data?.message || e.message
  } finally {
    loading.value = false
  }
}

onMounted(load)

const files = computed(() => {
  const list = [...(data.value?.dateien || [])]
  if (sort.value === 'size') list.sort((a, b) => b.groesse - a.groesse)
  if (sort.value === 'age') list.sort((a, b) => new Date(a.geaendert) - new Date(b.geaendert))
  if (sort.value === 'folder') list.sort((a, b) => a.pfad.localeCompare(b.pfad))
  return list
})

const totalMarked = computed(() =>
  files.value.filter(f => marked.value.includes(f.pfad)).reduce((sum, f) => sum + f.groesse, 0)
)

const toggle = pfad => {
  const i = marked.value.indexOf(pfad)
  i > -1 ? marked.value.splice(i, 1) : marked.value.push(pfad)
}

const markOlderThan = days => {
  const limit = Date.now() - days * 86400000
  marked.value = files.value.filter(f => f.geaendert && new Date(f.geaendert).getTime() < limit).map(f => f.pfad)
}

const markBiggerThan = mb => {
  marked.value = files.value.filter(f => f.groesse > mb * 1024 * 1024).map(f => f.pfad)
}

const remove = async paths => {
  if (!paths.length) return
  if (!confirm(t('Delete {n} item(s) from the cloud? This cannot be undone here.', { n: paths.length }))) return

  deleting.value = true
  try {
    const { data: result } = await axios.delete(route('kv.cloud.delete'), { data: { pfade: paths } })
    if (result.fehler?.length) notify('error', result.fehler.join('\n'))
    else notify('success', 'Deleted.')
  } catch (e) {
    notify('error', e.response?.data?.message || e.message)
  } finally {
    deleting.value = false
    load()
  }
}

// The media page expects these from every source
const selected = ref([])
const deselectAll = () => (selected.value = [])
const removeItems = () => {}
defineExpose({ selected, deselectAll, removeItems })
</script>
<template>
  <div>
    <div v-if="data && !data.aktiv" class="text-sm text-fg-neutral-secondary">
      No cloud folder set up. Set <code>KV_CLOUD_SHARE_URL</code> in the .env file.
    </div>

    <div v-else>
      <div class="flex flex-wrap items-center gap-s mb-base">
        <div v-if="data?.speicher" class="grow min-w-[260px]">
          <div class="flex justify-between text-sm mb-xxs">
            <span class="font-medium">{{ formatBytes(data.speicher.belegt) }} used</span>
            <span class="text-fg-neutral-secondary">{{ formatBytes(data.speicher.frei) }} free</span>
          </div>
          <div class="h-2 rounded-full bg-container-neutral overflow-hidden">
            <div
              class="h-full rounded-full"
              :class="data.speicher.prozent >= 90 ? 'bg-red-500' : data.speicher.prozent >= 70 ? 'bg-amber-500' : 'bg-primary-500'"
              :style="{ width: (data.speicher.prozent || 0) + '%' }"
            />
          </div>
        </div>
        <TertiaryButton size="sm" :disabled="loading" @click="load">{{ loading ? 'Loading…' : 'Refresh' }}</TertiaryButton>
        <SecondaryButton v-if="data?.wurzel_link" size="sm" :href="data.wurzel_link" native target="_blank" rel="noopener">Open cloud ↗</SecondaryButton>
      </div>

      <div v-if="error" class="text-sm text-fg-error mb-base">{{ error }}</div>

      <div v-if="files.length" class="flex flex-wrap items-center gap-xs mb-s text-sm">
        <span class="text-fg-neutral-secondary">Sort:</span>
        <TertiaryButton size="xs" :class="{ 'font-bold!': sort === 'size' }" @click="sort = 'size'">biggest</TertiaryButton>
        <TertiaryButton size="xs" :class="{ 'font-bold!': sort === 'age' }" @click="sort = 'age'">oldest</TertiaryButton>
        <TertiaryButton size="xs" :class="{ 'font-bold!': sort === 'folder' }" @click="sort = 'folder'">folder</TertiaryButton>
        <span class="ml-m text-fg-neutral-secondary">Select:</span>
        <TertiaryButton size="xs" @click="markOlderThan(180)">older than 6 months</TertiaryButton>
        <TertiaryButton size="xs" @click="markBiggerThan(100)">bigger than 100 MB</TertiaryButton>
        <TertiaryButton v-if="marked.length" size="xs" @click="marked = []">none</TertiaryButton>
      </div>

      <div v-if="files.length" class="rounded-default border border-border bg-surface divide-y divide-border">
        <label
          v-for="file in files"
          :key="file.pfad"
          class="flex items-center gap-s px-m py-xs text-sm cursor-pointer hover:bg-container-neutral/40"
        >
          <input type="checkbox" class="rounded border-border text-primary-500" :checked="marked.includes(file.pfad)" @change="toggle(file.pfad)" />
          <span class="grow min-w-0">
            <span class="block truncate font-medium" :title="file.pfad">{{ file.name }}</span>
            <span class="block truncate text-xs text-fg-neutral-secondary">
              <Link v-if="file.beitrag" :href="route('mixpost.posts.edit', { post: file.beitrag.id })" class="hover:underline" @click.stop>{{ file.beitrag.titel }}</Link>
              <template v-else>{{ file.ordner || '/' }}</template>
            </span>
          </span>
          <span class="shrink-0 w-24 text-right" :class="file.groesse > 100 * 1024 * 1024 ? 'font-semibold' : ''">{{ formatBytes(file.groesse) }}</span>
          <span class="shrink-0 w-28 text-right text-xs text-fg-neutral-secondary">{{ formatAge(file.geaendert) }}</span>
          <a :href="file.download" class="shrink-0 text-xs text-primary-600 hover:underline" rel="noopener" @click.stop>Download</a>
        </label>
      </div>
      <div v-else-if="data && !loading" class="text-sm text-fg-neutral-secondary">The cloud folder is empty.</div>

      <div v-if="data?.leere_ordner?.length" class="mt-base text-sm">
        <span class="text-fg-neutral-secondary">{{ data.leere_ordner.length }} empty folder(s).</span>
        <TertiaryButton size="xs" :disabled="deleting" @click="remove(data.leere_ordner)">Delete empty folders</TertiaryButton>
      </div>

      <div v-if="marked.length" class="sticky bottom-0 mt-base flex items-center gap-s rounded-default border border-border bg-surface p-s shadow-lg">
        <span class="text-sm">{{ marked.length }} selected · {{ formatBytes(totalMarked) }}</span>
        <DangerButton size="sm" class="ml-auto" :disabled="deleting" :is-loading="deleting" @click="remove(marked)">Delete</DangerButton>
      </div>
    </div>
  </div>
</template>
