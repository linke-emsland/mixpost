import { t } from '@/Kv/sprache'
// KV Emsland: hints for images and videos depending on the Instagram format (feed / story / reel).
// The server reads size, JPEG quality and colour profile once on upload (media.kv);
// for videos without that data the browser reads the size from the video itself.
import { computed, reactive, unref } from 'vue'

export const FORMATS = {
  feed: {
    label: 'Feed',
    help: 'Image or carousel',
    recommend: '1440 × 1800 px (4:5), JPEG 90 %, sRGB'
  },
  story: {
    label: 'Story',
    help: 'Every image or video becomes its own story · no caption',
    recommend: '1080 × 1920 px (9:16), JPEG 90 %, sRGB'
  },
  reel: {
    label: 'Reel',
    help: 'Exactly one video',
    recommend: 'one video, 1080 × 1920 px (9:16)'
  }
}

const FEED_MIN_RATIO = 4 / 5 // tallest feed post
const FEED_MAX_RATIO = 1.91 // widest feed post
const VERTICAL = 9 / 16 // stories and reels

// Sizes of videos read in the browser (no ffprobe on the server)
const probed = reactive({})
const probing = new Set()

const probe = item => {
  if (typeof document === 'undefined' || probing.has(item.id) || !item.url) return
  probing.add(item.id)
  const video = document.createElement('video')
  video.preload = 'metadata'
  video.muted = true
  video.onloadedmetadata = () => {
    probed[item.id] = { breite: video.videoWidth, hoehe: video.videoHeight, dauer: video.duration, art: 'video' }
    video.removeAttribute('src')
    video.load()
  }
  video.src = item.url
}

export const facts = item => {
  if (item?.kv?.breite) return item.kv
  if (item?.is_video) {
    if (probed[item.id]) return probed[item.id]
    probe(item)
  }
  return null
}

const px = f => `${f.breite} × ${f.hoehe} px`

const commonImageChecks = f => {
  const out = []
  if (f.qualitaet && f.qualitaet < 85) {
    out.push({
      level: 'warn',
      text: t('Already compressed (JPEG ~{q} %) – Instagram compresses it again. Export as JPEG with 90 %.', { q: f.qualitaet })
    })
  }
  if (f.profil && !/srgb/i.test(f.profil)) {
    out.push({
      level: 'warn',
      text: t('Colour profile “{p}” – Instagram converts to sRGB, colours may look dull. Export as sRGB.', { p: f.profil })
    })
  }
  if (f.format === 'png') {
    out.push({
      level: 'info',
      text: t('PNG – Instagram turns it into a JPEG anyway. JPEG 90 % keeps the file small (max. 5 MB).')
    })
  }
  return out
}

const verticalChecks = (f, what) => {
  const out = []
  const ratio = f.breite / f.hoehe
  if (Math.abs(ratio - VERTICAL) / VERTICAL > 0.03) {
    out.push({
      level: 'warn',
      text: t('{size} is not 9:16 – Instagram adds bars or crops the {what}. Export at 1080 × 1920 px.', { size: px(f), what: { story: 'Story', reel: 'Reel' }[what] || what })
    })
  }
  if (f.breite < 1080) {
    out.push({
      level: 'warn',
      text: t('Only {w} px wide – Instagram scales the {what} up, which makes it blurry. Use 1080 × 1920 px.', { w: f.breite, what: { story: 'Story', reel: 'Reel' }[what] || what })
    })
  }
  return out
}

/** Hints for one item at position `index` of the post. */
export const checkItem = (item, index, list, format) => {
  const f = facts(item)
  const video = item.is_video
  const out = []

  if (format === 'reel' && !video) {
    out.push({ level: 'warn', text: t('Reels are videos – this image will not be part of the reel.') })
    return out
  }

  if (!f) return out

  if (format === 'story') {
    out.push(...verticalChecks(f, 'story'))
  } else if (format === 'reel') {
    out.push(...verticalChecks(f, 'reel'))
  } else {
    const ratio = f.breite / f.hoehe
    if (!video && f.breite < 1440) {
      out.push({
        level: 'warn',
        text: t('Only {size} – Instagram scales feed images up to 1440 px wide, which makes edges blurry and pixelated. Export at 1440 × 1800 px.', { size: px(f) })
      })
    }
    if (video && f.breite < 1080) {
      out.push({ level: 'warn', text: t('Only {w} px wide – the video will look blurry. Use at least 1080 px.', { w: f.breite }) })
    }
    if (ratio < FEED_MIN_RATIO * 0.99) {
      out.push({ level: 'warn', text: t('{size} is taller than 4:5 – Instagram crops it to 4:5 in the feed.', { size: px(f) }) })
    } else if (ratio > FEED_MAX_RATIO * 1.01) {
      out.push({ level: 'warn', text: t('{size} is wider than 1.91:1 – Instagram crops it in the feed.', { size: px(f) }) })
    }
    if (index > 0) {
      const first = facts(list[0])
      if (first?.breite) {
        const r0 = first.breite / first.hoehe
        if (Math.abs(ratio - r0) / r0 > 0.02) {
          out.push({
            level: 'warn',
            text: t('Different shape than item 1 – Instagram crops every slide of a carousel to the shape of the first one.')
          })
        }
      }
    }
  }

  if (!video) out.push(...commonImageChecks(f))

  return out
}

/** Hints for all items plus a summary for the post. */
export default function useMediaChecks(media, format) {
  return computed(() => {
    const list = unref(media) || []
    const fmt = unref(format) || 'feed'
    const perItem = {}
    let flagged = 0

    list.forEach((item, index) => {
      const hints = checkItem(item, index, list, fmt)
      perItem[item.id] = hints
      if (hints.some(h => h.level === 'warn')) flagged++
    })

    const postHints = []
    const videos = list.filter(item => item.is_video).length
    if (fmt === 'reel' && list.length && (videos !== 1 || list.length !== 1)) {
      postHints.push(t('A reel needs exactly one video.'))
    }
    if (fmt === 'feed' && list.length > 20) {
      postHints.push(t('A carousel can have at most 20 items.'))
    }

    return {
      perItem,
      flagged,
      postHints,
      recommend: FORMATS[fmt]?.recommend || FORMATS.feed.recommend,
      show: flagged > 0 || postHints.length > 0
    }
  })
}

/** Tooltip content (HTML, escaped) for a list of hints. */
export const hintTooltip = hints => {
  const esc = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c])
  return {
    content: hints.map(h => `${h.level === 'warn' ? '⚠' : 'ℹ'} ${esc(h.text)}`).join('<br><br>'),
    html: true
  }
}
