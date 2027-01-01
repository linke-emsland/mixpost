// KV Emsland: Vite-Plugin, das beim Bauen feste englische Texte in Vue-Vorlagen durch
// $t('…') ersetzt, sofern es dafür eine deutsche Fassung in resources/js/Kv/de.js gibt.
// So bleiben die Mixpost-Dateien fast unverändert und lassen sich leichter aktualisieren.
//
// Ersetzt werden
//   - reiner Text zwischen Tags:                 <span>Share now</span>
//   - feste Attribute:                           placeholder="Search labels"
//   - Zeichenketten in Ausdrücken und {{ }}:     v-tooltip="'Delete'", {{ ok ? 'Saved' : 'Error' }}
//     (nicht bei Vergleichen wie === 'draft', nicht in @click, v-model, :key, :value)
import { parse } from '@vue/compiler-sfc'
import de from './resources/js/Kv/de.js'

const ATTRIBUTE = new Set(['placeholder', 'title', 'label', 'aria-label', 'alt', 'description', 'text'])
const OHNE = new Set(['on', 'model', 'for', 'slot', 'bind:key', 'bind:value', 'bind:class', 'bind:style', 'bind:href', 'bind:src', 'bind:url', 'bind:name', 'bind:type', 'bind:variant', 'bind:size', 'bind:id', 'bind:is', 'bind:as', 'bind:to'])

const normal = s => s.replace(/\s+/g, ' ').trim()
const entities = s =>
  s.replace(/&nbsp;/g, '\u00a0').replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/&#39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>')
const alsJs = s => "'" + s.replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '\\x22').replace(/\n/g, '\\n') + "'"

// Zeichenketten in einem Ausdruck ersetzen
const ersetzeLiterale = ausdruck =>
  ausdruck.replace(/(['"])((?:(?!\1)[^\\\n]|\\.)*)\1/g, (ganz, q, inhalt, pos, alles) => {
    const wert = inhalt.replace(/\\(.)/g, '$1')
    if (de[wert] === undefined || wert === '') return ganz
    // einzelne kleingeschriebene Wörter sind in Ausdrücken oft Werte ('week', 'main'), keine Texte
    if (/^[a-z]+$/.test(wert)) return ganz
    const davor = alles.slice(0, pos).trimEnd()
    const danach = alles.slice(pos + ganz.length).trimStart()
    if (/[=!]==?$/.test(davor) || /^[=!]==?/.test(danach) || /\[$/.test(davor) || (/^:/.test(danach) && /[{,]$/.test(davor)) || /\$t\($/.test(davor) || /\bt\($/.test(davor)) return ganz
    return '$t(' + alsJs(wert) + ')'
  })

export const uebersetzeVorlage = quelle => {
  const { descriptor } = parse(quelle)
  if (!descriptor.template || descriptor.template.lang) return null

  const aenderungen = []

  const text = knoten => {
    const roh = quelle.slice(knoten.loc.start.offset, knoten.loc.end.offset)
    const schluessel = normal(entities(roh))
    if (!schluessel || de[schluessel] === undefined) return
    const anfang = roh.length - roh.trimStart().length
    const ende = roh.length - (roh.length - roh.trimEnd().length)
    aenderungen.push([knoten.loc.start.offset + anfang, knoten.loc.start.offset + ende, '{{ $t(' + alsJs(schluessel) + ') }}'])
  }

  const ausdruck = (loc, inhalt) => {
    const neu = ersetzeLiterale(inhalt)
    if (neu !== inhalt) aenderungen.push([loc.start.offset, loc.end.offset, neu])
  }

  const geh = knoten => {
    if (knoten.type === 2) text(knoten)
    if (knoten.type === 5 && knoten.content?.loc) ausdruck(knoten.content.loc, knoten.content.loc.source)
    if (knoten.type === 1) {
      for (const p of knoten.props) {
        if (p.type === 6 && p.value && ATTRIBUTE.has(p.name) && knoten.tag !== 'slot' && knoten.tag !== 'template') {
          const schluessel = normal(entities(p.value.content))
          if (de[schluessel] !== undefined) aenderungen.push([p.loc.start.offset, p.loc.end.offset, ':' + p.name + '="$t(' + alsJs(schluessel) + ')"'])
        }
        if (p.type === 7 && p.exp?.loc) {
          const art = p.name === 'bind' && p.arg?.content ? 'bind:' + p.arg.content : p.name
          if (!OHNE.has(art) && !OHNE.has(p.name)) ausdruck(p.exp.loc, p.exp.loc.source)
        }
      }
    }
    ;(knoten.children || []).forEach(geh)
    ;(knoten.branches || []).forEach(geh)
  }

  geh(descriptor.template.ast)
  if (!aenderungen.length) return null

  aenderungen.sort((a, b) => b[0] - a[0])
  let ergebnis = quelle
  let grenze = Infinity
  for (const [von, bis, neu] of aenderungen) {
    if (bis > grenze) continue // überlappend, ältere Änderung gewinnt
    ergebnis = ergebnis.slice(0, von) + neu + ergebnis.slice(bis)
    grenze = von
  }
  return ergebnis
}

export default function kvSprache() {
  return {
    name: 'kv-sprache',
    enforce: 'pre',
    transform(code, id) {
      if (id.includes('node_modules') || !/\.(vue|js)$/.test(id.split('?')[0])) return null

      // date-fns: deutsche Datumsformate über resources/js/Kv/datum.js
      let neu = id.endsWith('/Kv/datum.js') ? code : code.replace(/(from\s*)(['"])date-fns\2/g, "$1$2@/Kv/datum.js$2")
      if (id.split('?')[0].endsWith('.vue') && !id.includes('?')) neu = uebersetzeVorlage(neu) ?? neu

      return neu !== code ? { code: neu, map: null } : null
    }
  }
}
