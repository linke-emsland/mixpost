<script setup>
import { t } from '@/Kv/sprache'
// KV Emsland: rough preview of the post on Instagram and Facebook – not pixel-perfect,
// just enough to see roughly how it will look and where the caption gets cut off.
import { computed, ref } from 'vue'
import { htmlToText } from '@/Composables/useKv'

const props = defineProps({
  body: { type: String, default: '' },
  media: { type: Array, default: () => [] },
  profile: { type: Object, default: null }, // main profile
  format: { type: String, default: 'feed' } // feed | story | reel
})

const vertical = computed(() => props.format === 'story' || props.format === 'reel')
// Areas Instagram covers in stories/reels (profile name on top, reply box / caption and buttons below)
const showSafe = ref(true)

// Approximate values: Instagram shows ~125 characters before "… more" in the feed,
// Facebook a bit more on mobile. Captions on Instagram can have at most 2,200 characters and – since Dec 2025 – 5 hashtags.
const IG_CUT = 125
const FB_CUT = 250
const IG_MAX = 2200
const IG_MAX_HASHTAGS = 5

const text = computed(() => htmlToText(props.body))
const hashtags = computed(() => (text.value.match(/#[\p{L}\p{N}_]+/gu) || []).length)
const handle = computed(() => props.profile?.handle || 'your.profile')
const pageName = computed(() => props.profile?.name || t('Your page'))

const view = ref('instagram')
const slide = ref(0)
const igOpen = ref(false)
const fbOpen = ref(false)

const current = computed(() => props.media[Math.min(slide.value, Math.max(props.media.length - 1, 0))])

const cut = (value, length) => {
  if (value.length <= length) {
    return { short: value, cut: false }
  }

  return { short: value.slice(0, length).trimEnd(), cut: true }
}

const ig = computed(() => cut(text.value, IG_CUT))
const fb = computed(() => cut(text.value, FB_CUT))

const move = step => {
  const total = props.media.length
  if (total) {
    slide.value = (slide.value + step + total) % total
  }
}

// Swipe on touch screens
let startX = null
const touchStart = e => (startX = e.touches[0].clientX)
const touchEnd = e => {
  if (startX === null) return
  const dx = e.changedTouches[0].clientX - startX
  if (Math.abs(dx) > 40) {
    view.value = dx < 0 ? 'facebook' : 'instagram'
  }
  startX = null
}
</script>
<template>
  <div>
    <div class="flex items-center justify-between mb-xs">
      <div class="text-xs font-medium text-fg-neutral-secondary">Preview (approximate)</div>
      <label v-if="vertical" class="inline-flex items-center gap-xxs text-xs text-fg-neutral-secondary cursor-pointer">
        <input v-model="showSafe" type="checkbox" class="accent-primary-500" />
        Show covered areas
      </label>
      <div v-else class="inline-flex rounded-full border border-border p-0.5 text-xs">
        <button
          v-for="item in ['instagram', 'facebook']"
          :key="item"
          type="button"
          class="rounded-full px-s py-0.5 capitalize cursor-pointer"
          :class="view === item ? 'bg-primary-500 text-white' : 'text-fg-neutral-secondary'"
          @click="view = item"
        >
          {{ item }}
        </button>
      </div>
    </div>

    <div class="flex justify-center" @touchstart.passive="touchStart" @touchend.passive="touchEnd">
      <!-- Story / Reel: upright 9:16 frame -->
      <div
        v-if="vertical"
        class="relative w-full max-w-[280px] aspect-[9/16] overflow-hidden rounded-[18px] bg-black text-white text-[12px] shadow-sm"
      >
        <template v-if="current">
          <video v-if="current.is_video" :src="current.url" class="absolute inset-0 size-full object-cover" muted playsinline />
          <img v-else :src="current.url || current.thumb_url" :alt="current.name" class="absolute inset-0 size-full object-cover" />
        </template>
        <div v-else class="absolute inset-0 flex items-center justify-center text-neutral-400">
          {{ format === 'reel' ? 'No video yet' : 'No image yet' }}
        </div>

        <!-- covered areas -->
        <template v-if="showSafe">
          <div class="absolute inset-x-0 top-0 h-[14%] bg-red-500/25 border-b border-dashed border-red-400" />
          <div class="absolute inset-x-0 bottom-0 bg-red-500/25 border-t border-dashed border-red-400" :class="format === 'reel' ? 'h-[25%]' : 'h-[18%]'" />
          <div v-if="format === 'reel'" class="absolute right-0 top-[40%] bottom-[25%] w-[16%] bg-red-500/25 border-l border-dashed border-red-400" />
        </template>

        <!-- Story chrome -->
        <template v-if="format === 'story'">
          <div class="absolute inset-x-2 top-2 flex gap-0.5">
            <span
              v-for="(item, index) in Math.max(media.length, 1)"
              :key="index"
              class="h-0.5 grow rounded-full"
              :class="index <= slide ? 'bg-white' : 'bg-white/40'"
            />
          </div>
          <div class="absolute left-2 top-4 flex items-center gap-1.5">
            <span class="size-6 rounded-full border border-white/70 bg-white/20" />
            <span class="font-semibold drop-shadow">{{ handle }}</span>
          </div>
          <div class="absolute inset-x-2 bottom-3 flex items-center gap-2">
            <span class="grow rounded-full border border-white/70 px-3 py-1.5 text-white/80">Send message</span>
            <span>♡</span><span>➤</span>
          </div>
          <template v-if="media.length > 1">
            <button type="button" class="absolute left-0 top-[20%] bottom-[20%] w-1/3 cursor-pointer" aria-label="Previous story" @click="move(-1)" />
            <button type="button" class="absolute right-0 top-[20%] bottom-[20%] w-1/3 cursor-pointer" aria-label="Next story" @click="move(1)" />
          </template>
        </template>

        <!-- Reel chrome -->
        <template v-else>
          <div class="absolute right-2 bottom-[27%] flex flex-col items-center gap-3 text-base drop-shadow"><span>♡</span><span>💬</span><span>➤</span></div>
          <div class="absolute left-3 right-[18%] bottom-4 drop-shadow">
            <div class="flex items-center gap-1.5 mb-1">
              <span class="size-6 rounded-full border border-white/70 bg-white/20" />
              <span class="font-semibold">{{ handle }}</span>
            </div>
            <div class="line-clamp-2 break-words">{{ text || 'No caption yet' }}</div>
          </div>
        </template>
      </div>

      <!-- Instagram -->
      <div
        v-else-if="view === 'instagram'"
        class="w-full max-w-[360px] rounded-default border border-border bg-white text-[13px] text-black shadow-sm"
      >
        <div class="flex items-center gap-xs px-s py-xs">
          <div class="size-7 rounded-full bg-gradient-to-tr from-yellow-400 via-pink-500 to-purple-600 p-[2px]">
            <div class="size-full rounded-full bg-white" />
          </div>
          <span class="font-semibold">{{ handle }}</span>
          <span class="ml-auto text-lg leading-none">···</span>
        </div>

        <div class="relative aspect-[4/5] bg-neutral-100">
          <template v-if="current">
            <video v-if="current.is_video" :src="current.url" class="size-full object-cover" muted />
            <img v-else :src="current.url || current.thumb_url" :alt="current.name" class="size-full object-cover" />
          </template>
          <div v-else class="flex size-full items-center justify-center text-neutral-400">No image yet</div>

          <template v-if="media.length > 1">
            <span class="absolute right-xs top-xs rounded-full bg-black/60 px-1.5 text-[11px] text-white"
              >{{ slide + 1 }}/{{ media.length }}</span
            >
            <button type="button" class="absolute left-1 top-1/2 -translate-y-1/2 size-6 rounded-full bg-white/80 cursor-pointer" @click="move(-1)">‹</button>
            <button type="button" class="absolute right-1 top-1/2 -translate-y-1/2 size-6 rounded-full bg-white/80 cursor-pointer" @click="move(1)">›</button>
          </template>
        </div>

        <div class="flex items-center gap-s px-s pt-xs text-lg">
          <span>♡</span><span>💬</span><span>➤</span><span class="ml-auto">🔖</span>
        </div>
        <div v-if="media.length > 1" class="flex justify-center gap-1 pt-1">
          <span
            v-for="(item, index) in media"
            :key="item.id"
            class="size-1.5 rounded-full"
            :class="index === slide ? 'bg-blue-500' : 'bg-neutral-300'"
          />
        </div>

        <div class="px-s pb-s pt-xs whitespace-pre-wrap break-words">
          <span class="font-semibold">{{ handle }}</span>
          {{ ' ' }}<template v-if="!text"><span class="text-neutral-400">No caption yet</span></template>
          <template v-else-if="igOpen || !ig.cut">{{ text }}</template>
          <template v-else
            >{{ ig.short }}… <button type="button" class="text-neutral-500 cursor-pointer" @click="igOpen = true">more</button></template
          >
        </div>
      </div>

      <!-- Facebook -->
      <div
        v-else
        class="w-full max-w-[360px] rounded-default border border-border bg-white text-[14px] text-black shadow-sm"
      >
        <div class="flex items-center gap-xs px-s py-xs">
          <div class="size-9 rounded-full bg-[#1877f2]" />
          <div>
            <div class="font-semibold leading-tight">{{ pageName }}</div>
            <div class="text-[12px] text-neutral-500">Just now · 🌐</div>
          </div>
        </div>
        <div class="px-s pb-xs whitespace-pre-wrap break-words">
          <template v-if="!text"><span class="text-neutral-400">No text yet</span></template>
          <template v-else-if="fbOpen || !fb.cut">{{ text }}</template>
          <template v-else
            >{{ fb.short }}… <button type="button" class="font-semibold text-neutral-600 cursor-pointer" @click="fbOpen = true">See more</button></template
          >
        </div>
        <div v-if="media.length" class="grid gap-0.5" :class="media.length > 1 ? 'grid-cols-2' : 'grid-cols-1'">
          <div
            v-for="(item, index) in media.slice(0, 4)"
            :key="item.id"
            class="relative bg-neutral-100"
            :class="media.length === 1 ? 'aspect-[4/5]' : 'aspect-square'"
          >
            <img :src="item.thumb_url || item.url" :alt="item.name" class="size-full object-cover" />
            <div
              v-if="index === 3 && media.length > 4"
              class="absolute inset-0 flex items-center justify-center bg-black/50 text-2xl font-semibold text-white"
            >
              +{{ media.length - 4 }}
            </div>
          </div>
        </div>
        <div class="flex justify-around border-t border-neutral-200 py-xs text-[13px] text-neutral-600">
          <span>👍 Like</span><span>💬 Comment</span><span>↗ Share</span>
        </div>
      </div>
    </div>

    <div v-if="format === 'story'" class="mt-xs text-center text-xs text-fg-neutral-secondary">
      Stories have no caption.<template v-if="media.length > 1"> {{ media.length }} stories – tap left/right to flip.</template>
    </div>
    <div v-else class="mt-xs flex flex-wrap justify-center gap-x-m gap-y-xxs text-xs text-fg-neutral-secondary">
      <span :class="{ 'text-fg-error font-semibold': text.length > IG_MAX }">{{ text.length }} / {{ IG_MAX }} characters</span>
      <span v-if="format === 'reel'">Reels show about 2 lines of caption</span>
      <span v-else>Instagram shows ~{{ IG_CUT }} before "more"</span>
      <span :class="{ 'text-fg-error font-semibold': hashtags > IG_MAX_HASHTAGS }">{{ hashtags }} / {{ IG_MAX_HASHTAGS }} hashtags</span>
    </div>
  </div>
</template>
