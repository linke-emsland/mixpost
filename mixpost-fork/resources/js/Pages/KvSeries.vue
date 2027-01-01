<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland: posts that come back regularly, e.g. "every 25th: dates for Lingen for next month".
// Mixpost creates the posts some weeks ahead; their sharepics come from the calendar tool.
import { computed, reactive, ref } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Input from '@/Components/Form/Input.vue'
import Select from '@/Components/Form/Select.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DialogModal from '@/Components/Modal/DialogModal.vue'
import ProfilePicker from '@/Components/Kv/ProfilePicker.vue'
import useNotifications from '@/Composables/useNotifications'

const props = defineProps({
  series: { type: Array, required: true },
  tags: { type: Array, required: true },
  bereiche: { type: Object, required: true },
  standard_vorwarnung: { type: Number, default: 60 }
})

const { notify } = useNotifications()

const WEEKDAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']

const empty = () => ({
  id: null,
  name: '',
  titel_vorlage: '{name} – {zeitraum}',
  profile: [],
  tags: [],
  bereich: 'lingen',
  format: 'feed',
  zeitraum: 'monat',
  bezug: 'naechster',
  rhythmus: 'monatlich',
  wochentag: 1,
  monatstag: 25,
  uhrzeit: '18:00',
  vorwarnung_minuten: null,
  vorlauf_tage: 35,
  aktiv: true
})

const form = reactive(empty())
const open = ref(false)
const saving = ref(false)

// Reminder in hours in the form, minutes on the server
const reminderHours = computed({
  get: () => (form.vorwarnung_minuten === null || form.vorwarnung_minuten === '' ? '' : form.vorwarnung_minuten / 60),
  set: value => (form.vorwarnung_minuten = value === '' || value === null ? null : Math.round(Number(value) * 60))
})

const startNew = () => {
  Object.assign(form, empty())
  open.value = true
}

const startEdit = item => {
  Object.assign(form, empty(), JSON.parse(JSON.stringify(item)))
  form.format = form.format || 'feed'
  open.value = true
}

const save = () => {
  saving.value = true
  const data = { ...form }
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      open.value = false
      notify('success', 'Saved. The posts for the next weeks have been created.')
    },
    onError: errors => notify('error', errors),
    onFinish: () => (saving.value = false)
  }

  form.id ? router.put(route('kv.series.update', { serie: form.id }), data, options) : router.post(route('kv.series.store'), data, options)
}

const toggleActive = item => {
  router.put(route('kv.series.update', { serie: item.id }), { ...item, aktiv: !item.aktiv }, { preserveScroll: true })
}

const remove = item => {
  if (confirm(t('Delete "{name}"? Future posts that nobody has touched yet are deleted too.', { name: item.name }))) {
    router.delete(route('kv.series.delete', { serie: item.id }), { preserveScroll: true })
  }
}

const toggleTag = id => {
  const i = form.tags.indexOf(id)
  i > -1 ? form.tags.splice(i, 1) : form.tags.push(id)
}

const rhythmText = item =>
  item.rhythmus === 'woechentlich'
    ? t('Every {day}, {time}', { day: t(WEEKDAYS[item.wochentag - 1]), time: item.uhrzeit })
    : t('Every month on the {day}, {time}', { day: item.monatstag === 0 ? t('last day') : item.monatstag + '.', time: item.uhrzeit })

const periodText = item =>
  `${t((item.bezug === 'naechster' ? 'next ' : 'current ') + (item.zeitraum === 'woche' ? 'week' : 'month'))} · ${props.bereiche[item.bereich] || item.bereich}${item.format === 'story' ? ' · Story' : ''}`

const profileHandles = ids => {
  const all = usePage().props.kv?.profiles || []
  return ids.map(id => all.find(p => p.id === id)).filter(Boolean).map(p => '@' + p.handle).join(', ')
}
</script>
<template>
  <Head title="Recurring posts" />

  <div class="w-full mx-auto row-py">
    <PageHeader title="Recurring posts">
      <template #afterTitle>
        <PrimaryButton size="sm" class="ml-m" @click="startNew">New recurring post</PrimaryButton>
      </template>
    </PageHeader>

    <div class="row-px max-w-[1000px]">
      <p class="text-sm text-fg-neutral-secondary mb-l">
        Set it up once – Mixpost creates the posts for the coming weeks, with title, profiles, labels and due date.
        The sharepics come from the calendar tool; reminders go out like for every other post.
      </p>

      <div v-if="!series.length" class="rounded-default border border-dashed border-border p-l text-center text-sm text-fg-neutral-secondary">
        No recurring posts yet.
      </div>

      <div class="grid gap-base">
        <div
          v-for="item in series"
          :key="item.id"
          class="rounded-default border border-border bg-surface p-m"
          :class="{ 'opacity-60': !item.aktiv }"
        >
          <div class="flex flex-wrap items-start gap-s">
            <div class="grow min-w-0">
              <div class="font-semibold">
                {{ item.name }}
                <span v-if="!item.aktiv" class="ml-xs rounded-full bg-container-neutral px-1.5 text-[11px] font-medium">paused</span>
              </div>
              <div class="text-sm text-fg-neutral-secondary">{{ rhythmText(item) }} · sharepics for the {{ periodText(item) }}</div>
              <div v-if="item.profile.length" class="text-sm text-fg-neutral-secondary">{{ profileHandles(item.profile) }}</div>
            </div>
            <div class="flex gap-xxs">
              <SecondaryButton size="xs" @click="startEdit(item)">Edit</SecondaryButton>
              <TertiaryButton size="xs" @click="toggleActive(item)">{{ item.aktiv ? 'Pause' : 'Resume' }}</TertiaryButton>
              <TertiaryButton size="xs" class="text-fg-error!" @click="remove(item)">Delete</TertiaryButton>
            </div>
          </div>

          <div v-if="item.vorschau.length" class="mt-s border-t border-border pt-s">
            <div class="text-xs font-medium text-fg-neutral-secondary mb-xxs">Next dates</div>
            <ul class="text-sm space-y-0.5">
              <li v-for="next in item.vorschau" :key="next.datum" class="flex flex-wrap gap-x-s">
                <span class="w-48 shrink-0 text-fg-neutral-secondary">{{ next.datum }}</span>
                <span class="font-medium">{{ next.titel }}</span>
                <a :href="next.url" target="_blank" rel="noopener" class="text-primary-600 hover:underline">sharepics ↗</a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>

  <DialogModal :show="open" max-width="2xl" @close="open = false">
    <template #header>{{ form.id ? 'Edit recurring post' : 'New recurring post' }}</template>
    <template #body>
      <div class="grid gap-m">
        <div class="grid gap-s sm:grid-cols-2">
          <label class="block">
            <span class="text-xs font-medium text-fg-neutral-secondary">Name</span>
            <Input v-model="form.name" placeholder="e.g. Dates Lingen" class="w-full mt-xxs" />
          </label>
          <label class="block">
            <span class="text-xs font-medium text-fg-neutral-secondary">Post title</span>
            <Input v-model="form.titel_vorlage" class="w-full mt-xxs" />
            <span class="text-[11px] text-fg-neutral-secondary">{name} {bereich} {zeitraum} {datum}</span>
          </label>
        </div>

        <div>
          <div class="text-xs font-medium text-fg-neutral-secondary mb-xxs">When</div>
          <div class="flex flex-wrap items-center gap-s">
            <Select v-model="form.rhythmus" class="w-40">
              <option value="monatlich">Every month</option>
              <option value="woechentlich">Every week</option>
            </Select>
            <Select v-if="form.rhythmus === 'woechentlich'" v-model.number="form.wochentag" class="w-40">
              <option v-for="(day, i) in WEEKDAYS" :key="day" :value="i + 1">{{ $t('on {day}', { day: $t(day) }) }}</option>
            </Select>
            <Select v-else v-model.number="form.monatstag" class="w-40">
              <option v-for="d in 28" :key="d" :value="d">on the {{ d }}.</option>
              <option :value="0">on the last day</option>
            </Select>
            <span class="text-sm">at</span>
            <Input v-model="form.uhrzeit" type="time" class="w-32" />
          </div>
        </div>

        <div>
          <div class="text-xs font-medium text-fg-neutral-secondary mb-xxs">Sharepics for</div>
          <div class="flex flex-wrap items-center gap-s">
            <Select v-model="form.bereich" class="w-52">
              <option v-for="(name, value) in bereiche" :key="value" :value="value">{{ name }}</option>
            </Select>
            <Select v-model="form.bezug" class="w-36">
              <option value="naechster">next</option>
              <option value="aktuell">current</option>
            </Select>
            <Select v-model="form.zeitraum" class="w-32">
              <option value="monat">month</option>
              <option value="woche">week</option>
            </Select>
            <Select v-model="form.format" class="w-28" aria-label="Format">
              <option value="feed">Feed</option>
              <option value="story">Story</option>
            </Select>
          </div>
        </div>

        <ProfilePicker v-model="form.profile" />

        <div v-if="tags.length">
          <div class="text-xs font-medium text-fg-neutral-secondary mb-xxs">Labels</div>
          <div class="flex flex-wrap gap-xs">
            <button
              v-for="tag in tags"
              :key="tag.id"
              type="button"
              class="rounded-full border px-s py-px text-sm cursor-pointer"
              :class="form.tags.includes(tag.id) ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-border'"
              @click="toggleTag(tag.id)"
            >
              <span class="inline-block size-2 rounded-full mr-xxs" :style="{ background: '#' + tag.hex_color }" />{{ tag.name }}
            </button>
          </div>
        </div>

        <div class="grid gap-s sm:grid-cols-2">
          <label class="block">
            <span class="text-xs font-medium text-fg-neutral-secondary">Reminder (hours before)</span>
            <Input v-model="reminderHours" type="number" min="0" step="0.5" :placeholder="t('default {hours}', { hours: standard_vorwarnung / 60 + ' h' })" class="w-full mt-xxs" />
          </label>
          <label class="block">
            <span class="text-xs font-medium text-fg-neutral-secondary">Create posts how many days ahead</span>
            <Input v-model.number="form.vorlauf_tage" type="number" min="1" max="120" class="w-full mt-xxs" />
          </label>
        </div>
      </div>
    </template>
    <template #footer>
      <TertiaryButton @click="open = false">Cancel</TertiaryButton>
      <PrimaryButton class="ml-xs" :disabled="!form.name || saving" :is-loading="saving" @click="save">Save</PrimaryButton>
    </template>
  </DialogModal>
</template>
