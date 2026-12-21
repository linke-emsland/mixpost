<script setup>
import UpgradePro from './UpgradePro.vue'
import SecondaryButton from '../Button/SecondaryButton.vue'
import ProStar from '../../Icons/ProStar.vue'
import ChevronRightIcon from '../../Icons/ChevronRightMini.vue'

// The one place a page names what Pro adds to it, instead of a locked button for every feature.
// Each row opens the upgrade modal on that feature; the button at the end opens it on all of them.
defineProps({
  groups: {
    type: Array,
    required: true
  },
  placement: {
    type: String,
    required: true
  },
  // A narrow column has room for the names, not for what each one does.
  compact: {
    type: Boolean,
    default: false
  },
  // A full-width page lays the rows out in two columns and the networks in one line.
  wide: {
    type: Boolean,
    default: false
  },
  // Off where the page already titles the section.
  withHeading: {
    type: Boolean,
    default: true
  }
})
</script>
<!-- KV Emsland: Pro ads removed -->
<template>
  <span v-if="false" />
</template>
