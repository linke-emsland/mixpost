// KV Emsland: shared helpers for profiles, comments and "Share now".
import { inject, provide, reactive } from 'vue'

// Same conversion Mixpost uses before sending text to a network (PostContentParser::formatBody).
export const htmlToText = html => {
  if (!html) {
    return ''
  }

  let text = html
    .replace(/<div><\/div>/gi, '\n')
    .replace(/<br\s*\/?>/gi, '\n')
    .replace(/<div>/gi, '\n')
    .replace(/<\/div>/gi, '')

  if (text.startsWith('\n')) {
    text = text.slice(1)
  }

  const el = document.createElement('textarea')
  el.innerHTML = text.replace(/<[^>]*>/g, '')

  return el.value.trim()
}

// Zetkin event ID from "32763", a Zetkin link or a calendar link (same rules as the server)
export const eventId = input => {
  const value = String(input || '').trim()
  if (!value) return null
  if (/^\d+$/.test(value)) return value
  const link = value.match(/(?:\/events?\/|\/insta\/)(\d+)/)
  if (link) return link[1]
  const numbers = value.match(/\d{3,}/g)
  return numbers && numbers.length === 1 ? numbers[0] : null
}

export const calendarUrl = (base, path) => {
  base = String(base || '').replace(/\/$/, '')
  return base && path ? `${base}/insta/${path}` : null
}

export const formatBytes = bytes => {
  if (bytes === null || bytes === undefined) return '–'
  const units = ['B', 'KB', 'MB', 'GB', 'TB']
  let i = 0
  let value = Number(bytes)
  while (value >= 1024 && i < units.length - 1) {
    value /= 1024
    i++
  }
  return `${value.toLocaleString('de-DE', { maximumFractionDigits: i > 1 ? 1 : 0 })} ${units[i]}`
}

export const formatAge = iso => {
  if (!iso) return '–'
  const days = Math.floor((Date.now() - new Date(iso).getTime()) / 86400000)
  if (days < 1) return 'today'
  if (days === 1) return 'yesterday'
  if (days < 60) return `${days} days ago`
  return `${Math.round(days / 30)} months ago`
}

export const copyText = async text => {
  if (!text) {
    return false
  }

  try {
    await navigator.clipboard.writeText(text)
    return true
  } catch (e) {
    const el = document.createElement('textarea')
    el.value = text
    el.style.position = 'fixed'
    el.style.opacity = '0'
    document.body.appendChild(el)
    el.select()
    const ok = document.execCommand('copy')
    el.remove()
    return ok
  }
}

// Comments + posted state of one post, shared by the side panel and the image lightbox.
const KEY = Symbol('kvPost')

export const provideKvPost = postId => {
  const state = reactive({
    postId,
    loaded: false,
    comments: [],
    posted: false,
    postedBy: null,
    n8nActive: false,

    async load() {
      if (!state.postId) {
        return
      }

      const { data } = await axios.get(route('kv.posts.show', { post: state.postId }))
      state.comments = data.kommentare
      state.posted = data.gepostet
      state.postedBy = data.gepostet_von
      state.n8nActive = data.n8n_aktiv
      state.loaded = true
    },

    async addComment(text, mediaId = null, toGroup = false) {
      const { data } = await axios.post(route('kv.posts.comments.store', { post: state.postId }), {
        text,
        media_id: mediaId,
        gruppe: toGroup
      })
      state.comments.push(data.kommentar)
      return data
    },

    async removeComment(id) {
      await axios.delete(route('kv.posts.comments.delete', { post: state.postId, kommentar: id }))
      state.comments = state.comments.filter(c => c.id !== id)
    },

    async setPosted(value) {
      const { data } = await axios.post(route('kv.posts.posted', { post: state.postId }), {
        gepostet: value
      })
      state.posted = data.gepostet
      state.postedBy = data.gepostet_von ?? null
    },

    async notifyGroup(note) {
      const { data } = await axios.post(route('kv.posts.notify', { post: state.postId }), { notiz: note })
      return data
    }
  })

  provide(KEY, state)

  return state
}

export const useKvPost = () => inject(KEY, null)
