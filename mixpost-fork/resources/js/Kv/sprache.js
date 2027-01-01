// KV Emsland: Sprache der Oberfläche. Die Texte im Code bleiben Englisch (wie bei Mixpost),
// die deutsche Fassung steht in de.js. Was dort fehlt, erscheint auf Englisch.
//
// In Vorlagen setzt das Vite-Plugin kv-sprache.js die Übersetzung beim Bauen selbst ein,
// im Skript schreibt man t('Text') bzw. t('Hallo {name}', { name }).
import { ref } from 'vue'
import de from './de.js'

export const sprache = ref('de')

export const setzeSprache = wert => {
  sprache.value = wert === 'en' ? 'en' : 'de'
  document.documentElement.lang = sprache.value
}

export const t = (text, werte = null) => {
  let ergebnis = text

  if (sprache.value === 'de' && typeof text === 'string') {
    if (de[text] !== undefined) {
      ergebnis = de[text]
    } else {
      // Meldungen mit Zahlen, z. B. "3 posts deleted": Zahl heraus, Text nachschlagen
      const zahl = text.match(/^(\d+) (.+)$/)
      if (zahl && de['{n} ' + zahl[2]] !== undefined) ergebnis = de['{n} ' + zahl[2]].replace('{n}', zahl[1])
    }
  }

  if (werte) {
    ergebnis = String(ergebnis).replace(/\{(\w+)\}/g, (ganz, name) => (name in werte ? werte[name] : ganz))
  }

  return ergebnis
}

export const istDeutsch = () => sprache.value === 'de'
