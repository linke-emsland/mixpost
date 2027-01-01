<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland: the post's due date (Mixpost's scheduled time of a draft). Reminders go out before it.
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { format, parseISO } from 'date-fns'
import useSettings from '@/Composables/useSettings'
import PickTime from '@/Components/Package/PickTime.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import CalendarIcon from '@/Icons/CalendarMini.vue'
import XIcon from '@/Icons/XMarkMini.vue'

const props = defineProps({
  form: { type: Object, required: true },
  disabled: { type: Boolean, default: false },
  // The post's own reminder time (recurring posts / API); null = the first profile's, else the default
  reminderOverride: { type: Number, default: null }
})

const page = usePage()

const reminderMinutes = computed(() => {
  if (props.reminderOverride !== null && props.reminderOverride !== undefined) return props.reminderOverride
  const main = (page.props.kv?.profiles || []).find(p => p.id === props.form.profiles?.[0])
  if (main && main.reminder_minutes !== null && main.reminder_minutes !== undefined) return main.reminder_minutes
  return page.props.kv?.reminder_default ?? 60
})

const reminderText = computed(() => {
  const m = reminderMinutes.value
  if (!m) return t('The group gets a message at this time.')
  const lead = m < 60 ? `${m} min` : `${Number.isInteger(m / 60) ? m / 60 : (m / 60).toFixed(1)} h`
  return t('The group gets a reminder {lead} before and a message at this time.', { lead })
})

const picker = ref(false)
const { timeFormat, weekStartsOn } = useSettings()

const label = computed(() => {
  if (props.form.date && props.form.time) {
    return format(new Date(parseISO(props.form.date + ' ' + props.form.time)), `EEE, MMM do, ${timeFormat === 24 ? 'kk:mm' : 'h:mmaaa'}`, {
      weekStartsOn
    })
  }

  return null
})

const clear = () => {
  props.form.date = ''
  props.form.time = ''
}
</script>
<template>
  <div>
    <div class="text-xs font-medium text-fg-neutral-secondary mb-xs">Due date</div>
    <div class="flex items-center gap-xs">
      <SecondaryButton size="md" class="normal-case!" :disabled="disabled" @click="picker = true">
        <template #icon>
          <CalendarIcon />
        </template>
        {{ label || 'Pick a date' }}
      </SecondaryButton>
      <PureButton v-if="label && !disabled" v-tooltip="'Remove due date'" aria-label="Remove due date" @click="clear">
        <template #icon>
          <XIcon />
        </template>
      </PureButton>
      <span class="text-xs text-fg-neutral-secondary">
        {{ label ? reminderText : 'Without a date there are no reminders.' }}
      </span>
    </div>

    <PickTime
      :show="picker"
      :date="form.date"
      :time="form.time"
      :is-submit-active="!disabled"
      @close="picker = false"
      @update="
        form.date = $event.date;
        form.time = $event.time
      "
    />
  </div>
</template>
