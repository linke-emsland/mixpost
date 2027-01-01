// KV Emsland: date-fns mit deutscher Schreibweise. Das Vite-Plugin kv-sprache.js leitet alle
// Importe von "date-fns" hierher um; auf Englisch bleibt alles wie bei Mixpost.
import { format as originalFormat } from 'date-fns'
import de from 'date-fns/locale/de'
import { istDeutsch } from './sprache'

export * from 'date-fns'

// Englische Muster in deutsche Reihenfolge und 24 Stunden bringen
const deutsch = muster =>
  muster
    .replace(/MMMM do/g, 'd. MMMM')
    .replace(/MMM do/g, 'd. MMM')
    .replace(/MMMM d(?!o)/g, 'd. MMMM')
    .replace(/MMM d(?!o)/g, 'd. MMM')
    .replace(/h:mm ?aaa?/g, 'HH:mm')
    .replace(/kk:mm/g, 'HH:mm')

export const format = (datum, muster, optionen = {}) => {
  if (!istDeutsch() || !/MMM|E|P|a|o|kk|h/.test(muster)) {
    return originalFormat(datum, muster, optionen)
  }

  return originalFormat(datum, deutsch(muster), { locale: de, ...optionen })
}
