<script setup>
import { ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import useNotifications from '@/Composables/useNotifications'
import useAppearance from '@/Composables/useAppearance'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import Radio from '@/Components/Form/Radio.vue'
import Label from '@/Components/Form/Label.vue'
import Select from '@/Components/Form/Select.vue'
import Error from '@/Components/Form/Error.vue'
import HorizontalGroup from '@/Components/Layout/HorizontalGroup.vue'
import ProLabel from '@/Components/Pro/ProLabel.vue'
import UpgradePro from '@/Components/Pro/UpgradePro.vue'

const props = defineProps({
  form: {
    type: Object,
    required: true
  },
  timezoneList: {
    type: Object,
    required: true
  }
})

const { notify } = useNotifications()
const { setPreference } = useAppearance()

const APPEARANCES = [
  { value: 'light', label: 'Light' },
  { value: 'dark', label: 'Dark' },
  { value: 'system', label: 'System' }
]

// KV Emsland: Sprache der Oberfläche, gilt sofort und nur für dich
const language = ref(usePage().props.kv?.locale || 'de')
const saveLanguage = value => {
  language.value = value
  router.post(route('kv.language'), { sprache: value }, {
    preserveScroll: true,
    onSuccess: () => notify('success', 'Language changed')
  })
}

const save = () => {
  props.form.put(route('mixpost.profile.updatePreferences'), {
    preserveScroll: true,
    onSuccess() {
      setPreference(props.form.appearance)
      notify('success', 'Preferences have been updated')
    }
  })
}
</script>
<template>
  <div>
    <Error v-for="(error, key) in form.errors" :key="key" :message="error" class="mb-xs" />

    <HorizontalGroup>
      <template #title>Language</template>
      <template #description>Only for you. Applies right away.</template>

      <div class="flex flex-wrap items-center gap-base">
        <Label wraps-control>
          <Radio :checked="language" value="de" @update:checked="saveLanguage('de')" />
          Deutsch
        </Label>
        <Label wraps-control>
          <Radio :checked="language" value="en" @update:checked="saveLanguage('en')" />
          English
        </Label>
      </div>
    </HorizontalGroup>

    <HorizontalGroup class="mt-base">
      <template #title>Timezone</template>

      <div>
        <Select v-model="form.timezone">
          <optgroup v-for="(list, groupName) in timezoneList" :key="groupName" :label="groupName">
            <option
              v-for="(timezoneName, timezoneCode) in list"
              :key="timezoneCode"
              :value="timezoneCode"
            >
              {{ timezoneName }}
            </option>
          </optgroup>
        </Select>
      </div>
    </HorizontalGroup>

    <HorizontalGroup class="mt-base">
      <template #title>Time format</template>

      <div class="flex flex-wrap items-center gap-base">
        <Label wraps-control>
          <Radio v-model:checked="form.time_format" :value="12" />
          12 hour
        </Label>
        <Label wraps-control>
          <Radio v-model:checked="form.time_format" :value="24" />
          24 hour
        </Label>
      </div>
    </HorizontalGroup>

    <HorizontalGroup class="mt-base">
      <template #title>First day of week</template>

      <div class="flex flex-wrap items-center gap-base">
        <Label wraps-control>
          <Radio v-model:checked="form.week_starts_on" :value="0" />
          Sunday
        </Label>
        <Label wraps-control>
          <Radio v-model:checked="form.week_starts_on" :value="1" />
          Monday
        </Label>
      </div>
    </HorizontalGroup>

    <HorizontalGroup class="mt-base">
      <template #title>Appearance</template>
      <template #description>
        Choose light or dark mode, or switch your mode automatically based on your system settings.
      </template>

      <div class="flex flex-wrap items-center gap-base">
        <Label v-for="option in APPEARANCES" :key="option.value" wraps-control>
          <Radio v-model:checked="form.appearance" :value="option.value" />
          {{ $t(option.label) }}
        </Label>
      </div>
    </HorizontalGroup>

    <PrimaryButton class="mt-base" @click="save">Save</PrimaryButton>
  </div>
</template>
