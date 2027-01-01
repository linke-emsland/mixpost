<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland layout: labels left · profiles, caption, due date and preview in the middle · comments right.
import { computed, onMounted, reactive, provide, ref, watch } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import { cloneDeep, debounce } from 'lodash'
import useMounted from '@/Composables/useMounted'
import usePost from '@/Composables/usePost'
import usePostVersions from '@/Composables/usePostVersions'
import useNotifications from '@/Composables/useNotifications'
import { provideKvPost, eventId, calendarUrl } from '@/Composables/useKv'
import PageHeader from '@/Components/DataDisplay/PageHeader.vue'
import PostForm from '@/Components/Post/PostForm.vue'
import TertiaryButton from '@/Components/Button/TertiaryButton.vue'
import StatusDot from '@/Components/DataDisplay/StatusDot.vue'
import PostTags from '@/Components/Post/PostTags.vue'
import PostStatus from '@/Components/Post/PostStatus.vue'
import Alert from '@/Components/Util/Alert.vue'
import PostErrors from '@/Components/Post/PostErrors.vue'
import ChatIcon from '@/Icons/ChatBubbleLeftRight.vue'
import XIcon from '@/Icons/XMarkMini.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import ProfilePicker from '@/Components/Kv/ProfilePicker.vue'
import KvDueDate from '@/Components/Kv/KvDueDate.vue'
import KvPreview from '@/Components/Kv/KvPreview.vue'
import KvComments from '@/Components/Kv/KvComments.vue'
import KvPostActions from '@/Components/Kv/KvPostActions.vue'
import KvCalendarPanel from '@/Components/Kv/KvCalendarPanel.vue'
import KvProjectFiles from '@/Components/Kv/KvProjectFiles.vue'
import KvPublicLink from '@/Components/Kv/KvPublicLink.vue'
import KvFormat from '@/Components/Kv/KvFormat.vue'
import Input from '@/Components/Form/Input.vue'
import { usePage } from '@inertiajs/vue3'

const props = defineProps(['post', 'schedule_at', 'accounts', 'prefill'])

const post = props.post ? cloneDeep(props.post) : null

const context = reactive({
  errors: {}
})

provide('postCtx', context)

const { isMounted } = useMounted()
const showComments = ref(false)
const isLoading = ref(false)
const triedToSave = ref(false)
const hasError = ref(false)

const { isInHistory, isScheduleProcessing, editAllowed } = usePost()
const { versionObject, getOriginalVersion } = usePostVersions()
const { notify } = useNotifications()

const form = useForm({
  accounts: post ? post.accounts.map(account => account.id) : [],
  profiles: post ? (post.kv_profiles || []).map(profile => profile.id) : [],
  versions: post ? post.versions : [versionObject(0, true, props.prefill.body)],
  tags: post ? post.tags : [],
  date: post ? post.scheduled_at.date : props.schedule_at.date,
  time: post ? post.scheduled_at.time : props.schedule_at.time,
  kv: {
    title: post?.kv?.title || '',
    type: post?.kv?.type || 'normal',
    event: post?.kv?.type === 'termin' ? post.kv.calendar_path || '' : '',
    format: post?.kv?.format || 'feed',
    format_manual: post?.kv?.format_manual || false
  }
})

// New post: first choose what kind of post it is
const choosing = ref(!props.post)

const choose = type => {
  choosing.value = false
  if (type !== 'normal') {
    form.kv.type = type
  }
}

const isCalendarPost = computed(() => form.kv.type === 'termin' || form.kv.type === 'serie')

const postCalendarUrl = computed(() => {
  if (form.kv.type === 'termin') {
    return calendarUrl(usePage().props.kv?.calendar?.url, eventId(form.kv.event))
  }
  return form.kv.type === 'serie' ? props.post?.kv?.calendar_url || null : null
})

// Comments, "posted" state etc. – shared with the image lightbox
const kv = provideKvPost(props.post ? props.post.id : null)

onMounted(() => {
  if (kv.postId) {
    kv.load().catch(() => {})
  }
})

const original = computed(() => getOriginalVersion(form.versions) || form.versions[0])
const body = computed(() => original.value?.content?.[0]?.body || '')
const media = computed(() => original.value?.content?.[0]?.media || [])

// Instagram shares a single video as a reel. As long as nobody chose the format by hand,
// follow the content: one video → reel; anything else that was a reel → feed.
const formatAutoNote = computed(() =>
  !form.kv.format_manual && form.kv.format === 'reel' ? t('Set automatically – Instagram shares a single video as a reel.') : ''
)
watch(
  () => media.value.map(item => `${item.id}:${item.is_video ? 1 : 0}`).join(','),
  () => {
    if (form.kv.format_manual || isCalendarPost.value || !editAllowed.value) return
    const singleVideo = media.value.length === 1 && media.value[0].is_video
    if (singleVideo && form.kv.format !== 'reel') form.kv.format = 'reel'
    else if (!singleVideo && form.kv.format === 'reel') form.kv.format = 'feed'
  }
)

const store = data => {
  router.post(route('mixpost.posts.store'), data, {
    onSuccess() {
      triedToSave.value = true
      // After redirect to the edit mode, it's necessary to track the tag changes
      watchTags()
    }
  })
}

const update = data => {
  isLoading.value = true

  axios
    .put(route('mixpost.posts.update', { post: props.post.id }), data)
    .then(() => {
      hasError.value = false
    })
    .catch(error => {
      if (error.response.status !== 422) {
        notify('error', error.response.data.message)
        hasError.value = true
        return
      }

      const validationErrors = error.response.data.errors

      const mustRefreshPage =
        validationErrors.hasOwnProperty('in_history') || validationErrors.hasOwnProperty('publishing')

      if (!mustRefreshPage) {
        notify('error', validationErrors)
        hasError.value = true
      }

      if (mustRefreshPage) {
        router.visit(route('mixpost.posts.edit', { post: props.post.id }))
      }
    })
    .finally(() => {
      triedToSave.value = true
      isLoading.value = false
    })
}

const save = () => {
  const data = {
    accounts: form.accounts.slice(0),
    profiles: form.profiles.slice(0),
    versions: form.versions.map(version => {
      return {
        account_id: version.account_id,
        is_original: version.is_original,
        content: version.content.map(item => {
          return {
            body: item.body,
            media: item.media.map(itemMedia => itemMedia.id)
          }
        })
      }
    }),
    tags: form.tags.map(tag => tag.id),
    date: form.date,
    time: form.time,
    kv: {
      title: form.kv.title,
      type: form.kv.type === 'serie' ? null : form.kv.type,
      event: form.kv.event,
      format: form.kv.format,
      format_manual: form.kv.format_manual
    }
  }

  if (!props.post) {
    store(data)
  }

  if (props.post) {
    update(data)
  }
}

const watchTags = () => {
  watch(
    () => props.post.tags,
    val => {
      form.tags = val
    }
  )
}

if (props.post) {
  watchTags()
}

watch(
  form,
  debounce(() => {
    if (editAllowed.value) {
      save()
    }
  }, 300)
)
</script>
<template>
  <Head title="Your post" />

  <div class="flex flex-col grow h-full overflow-y-auto">
    <div class="flex flex-row h-full overflow-y-auto">
      <div class="w-full h-full flex flex-col overflow-x-hidden overflow-y-auto">
        <div class="flex flex-col h-full">
          <PostErrors />

          <div class="grow min-h-0 overflow-y-auto">
            <PageHeader :title="form.kv.title || 'Your post'">
              <template #afterTitle>
                <div v-if="$page.props.post" class="shrink-0 flex items-center">
                  <PostStatus :value="$page.props.post.status" />
                  <div
                    class="flex items-center text-sm font-medium"
                    :class="{ 'ml-s': triedToSave || hasError }"
                  >
                    <StatusDot
                      :variant="hasError ? 'error' : 'success'"
                      :class="{ hidden: !triedToSave, 'animate-ping': isLoading }"
                      class="mr-xxs"
                    />
                    <div v-if="!hasError && triedToSave" class="hidden sm:block">Saved</div>
                    <div v-if="hasError"><span class="sm:hidden">Error</span><span class="hidden sm:inline">Error on saving</span></div>
                  </div>
                </div>
              </template>
            </PageHeader>

            <div class="w-full row-px row-py">
              <Alert v-if="isInHistory" :closeable="false" class="mb-base">
                This post is marked as posted. Click "Not posted" below to edit it again.
              </Alert>

              <Alert v-if="isScheduleProcessing" :closeable="false" variant="warning" class="mb-base">
                This post is being published, check back shortly!
              </Alert>

              <!-- New post: what kind? -->
              <div v-if="choosing" class="mx-auto max-w-[760px] py-l">
                <div class="text-lg font-semibold mb-m">What do you want to create?</div>
                <div class="grid gap-base sm:grid-cols-2">
                  <button
                    type="button"
                    class="text-left rounded-default border border-border bg-surface p-l hover:border-primary-500 hover:shadow-md transition cursor-pointer"
                    @click="choose('normal')"
                  >
                    <div class="text-2xl mb-s">✍️</div>
                    <div class="font-semibold">Regular post</div>
                    <div class="text-sm text-fg-neutral-secondary mt-xxs">Write a caption, add images, plan a date.</div>
                  </button>
                  <button
                    type="button"
                    class="text-left rounded-default border border-border bg-surface p-l hover:border-primary-500 hover:shadow-md transition cursor-pointer"
                    @click="choose('termin')"
                  >
                    <div class="text-2xl mb-s">📅</div>
                    <div class="font-semibold">Event post</div>
                    <div class="text-sm text-fg-neutral-secondary mt-xxs">
                      A post about one event from Zetkin – the sharepics come from the calendar tool.
                    </div>
                  </button>
                </div>
                <p class="text-xs text-fg-neutral-secondary mt-m">
                  Posts that come back regularly (e.g. the monthly dates for Lingen) are set up under
                  <a :href="route('kv.series.index')" class="text-primary-600 underline">Recurring posts</a>.
                </p>
              </div>

              <div v-else class="mx-auto max-w-[1100px] grid gap-l xl:grid-cols-[200px_minmax(0,1fr)]">
                <!-- Labels -->
                <aside class="order-2 xl:order-1">
                  <div class="text-xs font-medium text-fg-neutral-secondary mb-xs">Labels</div>
                  <PostTags :items="form.tags" @update="form.tags = $event" />
                </aside>

                <!-- Post -->
                <section class="order-1 xl:order-2 flex flex-col gap-l min-w-0">
                  <div>
                    <div class="text-xs font-medium text-fg-neutral-secondary mb-xs">Title (internal, not posted)</div>
                    <Input
                      v-model="form.kv.title"
                      :disabled="!editAllowed"
                      maxlength="160"
                      placeholder="e.g. Genoss*innen-Abend January"
                      class="w-full"
                    />
                  </div>

                  <ProfilePicker v-model="form.profiles" :disabled="!editAllowed" />

                  <KvFormat :form="form" :sharepics="isCalendarPost" :disabled="!editAllowed" :auto-note="formatAutoNote" />

                  <template v-if="isCalendarPost">
                    <KvDueDate :form="form" :disabled="!editAllowed" :reminder-override="post?.kv?.reminder_minutes ?? null" />

                    <KvCalendarPanel
                      :form="form"
                      :type="form.kv.type"
                      :path="post?.kv?.calendar_path"
                      :series="post?.kv?.series"
                      :disabled="!editAllowed"
                    />

                    <KvPublicLink />
                  </template>

                  <template v-else>
                    <PostForm :form="form" />

                    <KvProjectFiles />

                    <KvDueDate :form="form" :disabled="!editAllowed" :reminder-override="post?.kv?.reminder_minutes ?? null" />

                    <KvPublicLink />

                    <KvPreview
                      :body="body"
                      :media="media"
                      :format="form.kv.format"
                      :profile="($page.props.kv?.profiles || []).find(p => p.id === form.profiles[0]) || null"
                    />
                  </template>
                </section>
              </div>
            </div>
          </div>

          <KvPostActions
            v-if="!choosing"
            :form="form"
            :body="body"
            :media="media"
            :calendar-url="isCalendarPost ? postCalendarUrl : null"
            :calendar-post="isCalendarPost"
            class="shrink-0"
          />
        </div>
      </div>

      <!-- Comments: column on large screens, full-screen sheet on phones -->
      <div
        :class="{
          'translate-x-0 visible': showComments,
          'translate-x-full invisible lg:visible lg:translate-x-0': !showComments
        }"
        class="fixed inset-0 lg:static lg:inset-auto w-full lg:w-[380px] lg:max-w-[40%] lg:shrink-0 lg:h-full overflow-hidden flex flex-col border-l border-border bg-surface transition-[transform,visibility] ease-in-out duration-200 z-50 lg:z-auto"
      >
        <Teleport v-if="isMounted" to="#navRightButton">
          <TertiaryButton
            aria-label="Comments"
            :aria-pressed="showComments"
            size="sm"
            class="lg:hidden relative"
            @click="showComments = !showComments"
          >
            <template #icon>
              <ChatIcon />
            </template>
            <span
              v-if="kv.comments.length"
              class="absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full bg-primary-500 text-white text-[10px] leading-4 text-center"
              >{{ kv.comments.length }}</span
            >
          </TertiaryButton>
        </Teleport>

        <div class="shrink-0 flex items-center px-m pt-m pb-s lg:h-auto h-nav lg:border-0 border-b border-border">
          <span class="text-sm lg:text-xs leading-5 font-medium lg:text-fg-neutral-secondary">
            Comments
            <span v-if="kv.comments.length">· {{ kv.comments.length }}</span>
          </span>
          <PureButton class="ml-auto lg:hidden" aria-label="Close comments" @click="showComments = false">
            <template #icon>
              <XIcon />
            </template>
          </PureButton>
        </div>
        <KvComments :media="media" class="grow min-h-0 px-m pb-m" />
      </div>
    </div>
  </div>
</template>
