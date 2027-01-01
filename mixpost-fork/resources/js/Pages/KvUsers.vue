<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland · Admin Console → Users. Passwords are random and shown exactly once; afterwards nobody can see them.
import { reactive, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/Admin.vue'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import Input from '@/Components/Form/Input.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import DialogModal from '@/Components/Modal/DialogModal.vue'
import useNotifications from '@/Composables/useNotifications'
import { copyText } from '@/Composables/useKv'

defineOptions({ layout: AdminLayout })

defineProps({
  users: { type: Array, required: true }
})

const { notify } = useNotifications()

const add = reactive({ first_name: '', last_name: '', email: '' })
const busy = ref(false)

// The one-time password dialog
const shown = ref(null)
const copied = ref(false)

const loginUrl = window.location.origin

const errorText = error => {
  const data = error?.response?.data
  if (data?.errors) return Object.values(data.errors).flat().join(' ')
  return data?.message || t('Something went wrong.')
}

const reload = () => router.reload({ only: ['users'] })

const create = async () => {
  busy.value = true
  try {
    const { data } = await axios.post(route('kv.users.store'), { ...add })
    Object.assign(add, { first_name: '', last_name: '', email: '' })
    shown.value = { ...data, kind: 'new' }
    reload()
  } catch (error) {
    notify('error', errorText(error))
  } finally {
    busy.value = false
  }
}

const resetPassword = async user => {
  if (!confirm(t('Give {name} a new random password? The old one stops working right away.', { name: user.name }))) return
  try {
    const { data } = await axios.post(route('kv.users.password', { user: user.id }))
    shown.value = { ...data, kind: 'reset' }
  } catch (error) {
    notify('error', errorText(error))
  }
}

const remove = async user => {
  if (!confirm(t('Delete {name}? Their posts stay, they just can no longer log in.', { name: user.name }))) return
  try {
    await axios.delete(route('kv.users.delete', { user: user.id }))
    notify('success', `${user.name} deleted.`)
    reload()
  } catch (error) {
    notify('error', errorText(error))
  }
}

const copyLogin = async () => {
  const s = shown.value
  copied.value = await copyText(`Mixpost: ${loginUrl}\nE-Mail: ${s.email}\nPasswort: ${s.password}\n(Bitte nach dem ersten Login unter "My Settings" ändern.)`)
}

const closeShown = () => {
  shown.value = null
  copied.value = false
}
</script>
<template>
  <Head title="Users" />

  <div class="w-full mx-auto row-py">
    <PageHeader title="Users" />

    <div class="row-px max-w-[960px]">
      <p class="text-sm text-fg-neutral-secondary mb-l">
        Everyone here sees the same posts, calendar and profiles. New users get a random password that is shown
        <strong>once</strong> – pass it on personally or through a private channel, not in a group. They can change it
        under “My Settings”.
      </p>

      <div class="rounded-default border border-border bg-surface divide-y divide-border">
        <div class="hidden md:grid grid-cols-[1.2fr_1.5fr_90px_130px_210px] gap-s px-m py-xs text-xs font-medium text-fg-neutral-secondary">
          <span>Name</span><span>E-mail</span><span>Since</span><span>Last seen</span><span />
        </div>

        <div
          v-for="user in users"
          :key="user.id"
          class="px-m py-s grid md:grid-cols-[1.2fr_1.5fr_90px_130px_210px] gap-xs md:gap-s md:items-center"
        >
          <span class="font-medium flex items-center gap-xs min-w-0">
            <span class="truncate">{{ user.name }}</span>
            <span v-if="user.admin" class="shrink-0 rounded-full bg-primary-100 text-primary-700 px-xs text-xs">admin</span>
            <span v-if="user.self" class="shrink-0 text-xs text-fg-neutral-secondary">(you)</span>
          </span>
          <span class="text-sm truncate">{{ user.email }}</span>
          <span class="text-xs text-fg-neutral-secondary">{{ user.created_at }}</span>
          <span class="text-xs text-fg-neutral-secondary" :title="user.last_seen_at || ''">
            <span class="md:hidden">{{ $t('Last seen') }}: </span>{{ user.last_seen || $t('never') }}
          </span>
          <div class="flex items-center gap-xxs">
            <SecondaryButton size="xs" @click="resetPassword(user)">New password</SecondaryButton>
            <TertiaryButton v-if="!user.admin && !user.self" size="xs" class="text-fg-error!" @click="remove(user)">
              Delete
            </TertiaryButton>
          </div>
        </div>

        <form
          class="px-m py-s grid md:grid-cols-[1fr_1fr_1.4fr_auto] gap-s items-center bg-container-neutral/40"
          @submit.prevent="create"
        >
          <Input v-model="add.first_name" placeholder="First name" autocomplete="off" />
          <Input v-model="add.last_name" placeholder="Last name" autocomplete="off" />
          <Input v-model="add.email" type="email" placeholder="E-mail" autocomplete="off" />
          <PrimaryButton
            type="submit"
            size="sm"
            :is-loading="busy"
            :disabled="busy || !add.first_name.trim() || !add.last_name.trim() || !add.email.trim()"
          >
            Add user
          </PrimaryButton>
        </form>
      </div>
    </div>
  </div>

  <DialogModal :show="!!shown" max-width="md" :closeable="false" @close="closeShown">
    <template #header>{{ shown?.kind === 'new' ? 'User created' : 'New password' }}</template>
    <template #body>
      <div v-if="shown" class="flex flex-col gap-s text-sm">
        <div>
          <div class="text-xs text-fg-neutral-secondary">Name</div>
          <div class="font-medium">{{ shown.name }}</div>
        </div>
        <div>
          <div class="text-xs text-fg-neutral-secondary">E-mail</div>
          <div class="font-medium break-all">{{ shown.email }}</div>
        </div>
        <div>
          <div class="text-xs text-fg-neutral-secondary">Password</div>
          <div class="font-mono text-base font-semibold select-all break-all">{{ shown.password }}</div>
        </div>
        <div class="rounded-default bg-amber-50 text-amber-800 border border-amber-200 px-s py-xs text-xs">
          This password is shown only now. After closing this window nobody can see it again – if it gets lost, give a
          new one.
        </div>
      </div>
    </template>
    <template #footer>
      <SecondaryButton @click="copyLogin">{{ copied ? 'Copied ✓' : 'Copy login details' }}</SecondaryButton>
      <PrimaryButton @click="closeShown">Done</PrimaryButton>
    </template>
  </DialogModal>
</template>
