<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland: comments on a post. Without mediaId: all comments (image ones marked "Image n").
// With mediaId: only the comments on that image (used next to the enlarged image).
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useKvPost } from '@/Composables/useKv'
import useNotifications from '@/Composables/useNotifications'
import PrimaryButton from '@/Components/Button/PrimaryButton.vue'

const props = defineProps({
  media: { type: Array, default: () => [] }, // the post's media, for "Image n"
  mediaId: { type: Number, default: null },
  compact: { type: Boolean, default: false }
})

const kv = useKvPost()
const { notify } = useNotifications()

const text = ref('')
const toGroup = ref(false)
const sending = ref(false)
const list = ref(null)

// "Image 2" – or, once the image is gone, "Image 2 (removed) · bild-2.jpg" (number/name as last known)
const imageLabel = comment => {
  const index = props.media.findIndex(item => Number(item.id) === Number(comment.media_id))
  if (index > -1) return t('Image {n}', { n: index + 1 })
  const label = comment.media_nr ? t('Image {n} (removed)', { n: comment.media_nr }) : t('Image (removed)')
  return comment.media_name ? `${label} · ${comment.media_name}` : label
}

const comments = computed(() => {
  if (!kv) {
    return []
  }

  return props.mediaId === null
    ? kv.comments
    : kv.comments.filter(c => Number(c.media_id) === Number(props.mediaId))
})

const scrollDown = () => nextTick(() => list.value && (list.value.scrollTop = list.value.scrollHeight))

watch(() => comments.value.length, scrollDown)

const send = async () => {
  if (!text.value.trim() || sending.value) {
    return
  }

  sending.value = true

  try {
    const result = await kv.addComment(text.value.trim(), props.mediaId, toGroup.value)
    text.value = ''

    if (toGroup.value && result.gesendet === false) {
      notify('error', 'Saved, but not sent to the group (n8n not reachable).')
    }

    toGroup.value = false
  } catch (e) {
    notify('error', e)
  } finally {
    sending.value = false
  }
}

const remove = async comment => {
  if (!confirm(t('Delete this comment?'))) {
    return
  }

  try {
    await kv.removeComment(comment.id)
  } catch (e) {
    notify('error', e)
  }
}

// New comments from others show up without a reload.
let timer = null

onMounted(() => {
  scrollDown()

  if (!props.compact && kv) {
    timer = setInterval(() => {
      if (document.visibilityState === 'visible') {
        kv.load().catch(() => {})
      }
    }, 30000)
  }
})

onUnmounted(() => clearInterval(timer))
</script>
<template>
  <div class="flex flex-col min-h-0 h-full">
    <div v-if="!kv || !kv.postId" class="text-sm text-fg-neutral-secondary">
      Comments are available once the post is saved. Start writing and it saves itself.
    </div>

    <template v-else>
      <div ref="list" class="grow min-h-0 overflow-y-auto flex flex-col gap-s pr-xs">
        <div v-if="!comments.length" class="text-sm text-fg-neutral-secondary">
          {{ mediaId === null ? 'No comments yet.' : 'No comments on this image yet.' }}
        </div>

        <div
          v-for="comment in comments"
          :key="comment.id"
          class="group rounded-default border border-border bg-surface px-s py-xs"
        >
          <div class="flex items-center gap-xs text-xs text-fg-neutral-secondary">
            <span class="font-semibold text-fg-neutral-primary">{{ comment.name }}</span>
            <span>{{ comment.zeit }}</span>
            <span
              v-if="mediaId === null && comment.media_id"
              class="min-w-0 truncate rounded-full bg-container-neutral px-1.5 py-px text-[11px] font-medium"
              :title="imageLabel(comment)"
              >{{ imageLabel(comment) }}</span
            >
            <button
              v-if="comment.eigener"
              type="button"
              class="ml-auto opacity-0 group-hover:opacity-100 text-fg-error cursor-pointer"
              @click="remove(comment)"
            >
              Delete
            </button>
          </div>
          <div class="mt-xxs text-sm whitespace-pre-wrap break-words">{{ comment.text }}</div>
        </div>
      </div>

      <form class="shrink-0 pt-s pb-[env(safe-area-inset-bottom)] flex flex-col gap-xs" @submit.prevent="send">
        <textarea
          v-model="text"
          rows="3"
          maxlength="2000"
          :placeholder="mediaId === null ? 'Comment on the post…' : 'Comment on this image…'"
          class="w-full rounded-default border border-border bg-surface px-s py-xs text-sm focus:border-primary-500 focus:ring-primary-500"
          @keydown.enter.ctrl.prevent="send"
          @keydown.enter.meta.prevent="send"
        />
        <div class="flex items-center justify-between gap-xs">
          <label
            v-if="kv.n8nActive"
            class="inline-flex items-center gap-xs text-xs text-fg-neutral-secondary cursor-pointer"
          >
            <input v-model="toGroup" type="checkbox" class="rounded border-border text-primary-500" />
            Also send to the group
          </label>
          <span v-else />
          <PrimaryButton type="submit" size="sm" :disabled="!text.trim() || sending" :is-loading="sending">
            Comment
          </PrimaryButton>
        </div>
      </form>
    </template>
  </div>
</template>
