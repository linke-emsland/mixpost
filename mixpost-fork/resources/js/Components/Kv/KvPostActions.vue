<script setup>
// KV Emsland: replaces "Schedule". Share now = copy caption, then open the system share dialog
// ("Teilen in …") with all images, so the post goes out from the phone/PC directly to Instagram.
import { computed, onUnmounted, ref, watch } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import { debounce } from 'lodash'
import { copyText, htmlToText, useKvPost } from '@/Composables/useKv'
import useNotifications from '@/Composables/useNotifications'
import DialogModal from '@/Components/Modal/DialogModal.vue'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'
import SecondaryButton from '@/Components/Button/SecondaryButton.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import PaperAirplaneIcon from '@/Icons/PaperAirplaneMini.vue'
import TrashIcon from '@/Icons/Trash.vue'
import ConfirmationModal from '@/Components/Modal/ConfirmationModal.vue'
import DangerButton from '@/Components/Button/DangerButton.vue'
import { t } from '@/Kv/sprache'

const props = defineProps({
  form: { type: Object, required: true },
  body: { type: String, default: '' },
  media: { type: Array, default: () => [] },
  calendarUrl: { type: String, default: null }, // event/recurring posts: sharepics come from the calendar tool
  calendarPost: { type: Boolean, default: false }
})

const kv = useKvPost()
const { notify } = useNotifications()

const allProfiles = computed(() => usePage().props.kv?.profiles ?? [])
const selectedProfiles = computed(() =>
  props.form.profiles.map(id => allProfiles.value.find(p => p.id === id)).filter(Boolean)
)
const collaborators = computed(() => selectedProfiles.value.slice(1))

const saved = computed(() => !!kv?.postId)

/* ---------- Files are prepared in advance, so the share dialog may open right after the click ---------- */
let files = []
let filesKey = ''

const loadFiles = async () => {
  const key = props.media.map(m => m.id).join(',')
  if (key === filesKey) return

  try {
    files = await Promise.all(
      props.media.map(async m => {
        const response = await fetch(m.url, { credentials: 'same-origin' })
        const blob = await response.blob()
        return new File([blob], m.name || 'image', { type: m.mime_type || blob.type })
      })
    )
    filesKey = key
  } catch (e) {
    files = []
    filesKey = ''
  }
}

const prepareFiles = debounce(loadFiles, 500)

watch(() => props.media.map(m => m.id).join(','), prepareFiles, { immediate: true })
onUnmounted(() => prepareFiles.cancel())

/* ---------- Share now ---------- */
const collabDialog = ref(false)
const postedDialog = ref(false)
const sharing = ref(false)

const openCalendar = () => {
  window.open(props.calendarUrl, '_blank', 'noopener')
}

const shareNow = () => {
  if (props.calendarPost) {
    if (!props.calendarUrl) {
      notify('error', 'Enter the event first.')
      return
    }

    if (collaborators.value.length) {
      collabDialog.value = true
      return
    }

    openCalendar()
    return
  }

  if (collaborators.value.length) {
    collabDialog.value = true
    return
  }

  share()
}

const share = async () => {
  collabDialog.value = false

  if (props.calendarPost) {
    openCalendar()
    return
  }

  if (!window.isSecureContext || !navigator.share) {
    notify(
      'error',
      '"Share now" needs https:// (or localhost) and a browser with a share dialog (Chrome/Edge on Windows, phones). The caption has been copied – download the images from the media library.'
    )
    await copyText(htmlToText(props.body))
    return
  }

  sharing.value = true

  try {
    if (filesKey !== props.media.map(m => m.id).join(',')) {
      prepareFiles.cancel()
      await loadFiles()
    }

    const copied = await copyText(htmlToText(props.body))
    const data = files.length ? { files } : { text: htmlToText(props.body) }

    if (navigator.canShare && !navigator.canShare(data)) {
      notify('error', 'This browser cannot share these files. Please download them from the media library.')
      return
    }

    await navigator.share(data)
    notify('success', copied ? 'Shared. The caption is on the clipboard – paste it into Instagram.' : 'Shared.')

    if (saved.value && !kv.posted) {
      postedDialog.value = true
    }
  } catch (e) {
    if (e.name === 'AbortError') {
      notify('warning', 'Sharing cancelled. The caption is still on the clipboard.')
    } else if (e.name === 'NotAllowedError') {
      notify('error', 'The browser blocked the share dialog. Please click "Share now" again.')
    } else {
      notify('error', t('Sharing failed: {error}', { error: e.message }))
    }
  } finally {
    sharing.value = false
  }
}

const copyCaption = async () => {
  notify(await copyText(htmlToText(props.body)) ? 'success' : 'error', 'Caption copied.')
}

/* ---------- Posted ---------- */
const togglePosted = async value => {
  try {
    await kv.setPosted(value)
    postedDialog.value = false
    // Status changed (Published locks the editor) – reload the post
    router.reload()
  } catch (e) {
    notify('error', e)
  }
}

/* ---------- Delete ---------- */
const deleteDialog = ref(false)
const deleting = ref(false)

const deletePost = () => {
  deleting.value = true
  router.delete(route('kv.posts.delete', { post: kv.postId }), {
    onFinish: () => {
      deleting.value = false
      deleteDialog.value = false
    }
  })
}

/* ---------- Update group ---------- */
const groupDialog = ref(false)
const note = ref('')
const notifying = ref(false)

const notifyGroup = async () => {
  notifying.value = true

  try {
    const data = await kv.notifyGroup(note.value.trim())
    notify('success', data.message)
    note.value = ''
    groupDialog.value = false
  } catch (e) {
    notify('error', e.response?.data?.message || e.message)
  } finally {
    notifying.value = false
  }
}
</script>
<template>
  <div class="w-full flex items-center border-t border-border">
    <!-- Short labels on phones, so the four buttons fit in one row -->
    <div class="w-full px-s sm:px-base h-nav flex items-center justify-end gap-xxs sm:gap-xs whitespace-nowrap">
      <div
        v-if="kv?.posted"
        class="mr-auto min-w-0 truncate text-sm text-fg-success font-medium"
        :title="kv.postedBy ? t('Posted by {name}', { name: kv.postedBy }) : t('Posted')"
      >
        ✓<span class="hidden md:inline"> {{ kv.postedBy ? t('Posted by {name}', { name: kv.postedBy }) : t('Posted') }}</span>
      </div>

      <TertiaryButton
        v-if="saved"
        v-tooltip="'Delete post'"
        size="md"
        class="px-2.5! text-fg-error!"
        :class="{ 'mr-auto': !kv?.posted }"
        aria-label="Delete post"
        @click="deleteDialog = true"
      >
        <TrashIcon />
      </TertiaryButton>

      <TertiaryButton v-if="saved && kv.n8nActive" size="md" class="px-2.5! sm:px-4!" @click="groupDialog = true">
        <span class="sm:hidden">Group</span><span class="hidden sm:inline">Update group</span>
      </TertiaryButton>

      <template v-if="saved">
        <SecondaryButton v-if="!kv.posted" size="md" class="px-2.5! sm:px-4!" @click="togglePosted(true)">
          <span class="sm:hidden">Posted</span><span class="hidden sm:inline">Mark as posted</span>
        </SecondaryButton>
        <SecondaryButton v-else size="md" class="px-2.5! sm:px-4!" @click="togglePosted(false)">Not posted</SecondaryButton>
      </template>

      <SecondaryButton v-if="!calendarPost" size="md" class="px-2.5! sm:px-4!" :disabled="!body" @click="copyCaption">
        <span class="sm:hidden">Copy</span><span class="hidden sm:inline">Copy caption</span>
      </SecondaryButton>

      <PrimaryButton
        size="md"
        class="px-2.5! sm:px-4!"
        :disabled="sharing || (calendarPost ? !calendarUrl : !body && !media.length)"
        :is-loading="sharing"
        @click="shareNow"
      >
        <template #icon>
          <PaperAirplaneIcon />
        </template>
        <span class="sm:hidden">Share</span><span class="hidden sm:inline">Share now</span>
      </PrimaryButton>
    </div>

    <DialogModal :show="collabDialog" max-width="md" @close="collabDialog = false">
      <template #header>Collab planned</template>
      <template #body>
        <p class="text-sm">
          Post from <strong>@{{ selectedProfiles[0]?.handle }}</strong> and invite these profiles as collaborators
          in Instagram:
        </p>
        <ul class="mt-s flex flex-wrap gap-xs">
          <li
            v-for="profile in collaborators"
            :key="profile.id"
            class="rounded-full bg-primary-50 px-s py-xxs text-sm font-medium text-primary-700"
          >
            @{{ profile.handle }}
          </li>
        </ul>
        <p class="mt-s text-xs text-fg-neutral-secondary">
          {{ calendarPost ? 'After "OK" the calendar tool opens in a new tab.' : 'After "OK" the caption is copied and the share dialog opens.' }}
        </p>
      </template>
      <template #footer>
        <TertiaryButton @click="collabDialog = false">Cancel</TertiaryButton>
        <PrimaryButton class="ml-xs" @click="share">OK</PrimaryButton>
      </template>
    </DialogModal>

    <DialogModal :show="postedDialog" max-width="sm" @close="postedDialog = false">
      <template #header>Is it online?</template>
      <template #body>
        <p class="text-sm">Mark the post as posted, so nobody gets reminded about it anymore.</p>
      </template>
      <template #footer>
        <TertiaryButton @click="postedDialog = false">Not yet</TertiaryButton>
        <PrimaryButton class="ml-xs" @click="togglePosted(true)">Mark as posted</PrimaryButton>
      </template>
    </DialogModal>

    <ConfirmationModal :show="deleteDialog" variant="danger" @close="deleteDialog = false">
      <template #header>Delete post</template>
      <template #body>Are you sure you want to delete this post?</template>
      <template #footer>
        <TertiaryButton @click="deleteDialog = false">Cancel</TertiaryButton>
        <DangerButton class="ml-xs" :is-loading="deleting" :disabled="deleting" @click="deletePost">Delete</DangerButton>
      </template>
    </ConfirmationModal>

    <DialogModal :show="groupDialog" max-width="md" @close="groupDialog = false">
      <template #header>Update group</template>
      <template #body>
        <p class="text-sm mb-s">
          <template v-if="selectedProfiles[0]">
            Sends a message with the link to this post to the Telegram group of
            <strong>@{{ selectedProfiles[0].handle }}</strong>.
          </template>
          <template v-else>Sends a message with the link to this post to the social media group.</template>
        </p>
        <textarea
          v-model="note"
          rows="3"
          maxlength="1000"
          placeholder="What's new? (optional) – e.g. images are uploaded, please have a look"
          class="w-full rounded-default border border-border bg-surface px-s py-xs text-sm"
        />
      </template>
      <template #footer>
        <TertiaryButton @click="groupDialog = false">Cancel</TertiaryButton>
        <PrimaryButton class="ml-xs" :disabled="notifying" :is-loading="notifying" @click="notifyGroup">
          Send
        </PrimaryButton>
      </template>
    </DialogModal>
  </div>
</template>
