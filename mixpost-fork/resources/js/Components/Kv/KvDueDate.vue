<script setup>
// KV Emsland: the post's due date (Mixpost's scheduled time of a draft). Reminders go out before it.
import { computed, ref } from 'vue'
import { format, parseISO } from 'date-fns'
import useSettings from '@/Composables/useSettings'
import PickTime from '@/Components/Package/PickTime.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import CalendarIcon from '@/Icons/CalendarMini.vue'
import XIcon from '@/Icons/XMarkMini.vue'

const props = defineProps({
  form: { type: Object, required: true },
  disabled: { type: Boolean, default: false }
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
        {{ label ? 'The group gets a reminder before and at this time.' : 'Without a date there are no reminders.' }}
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
