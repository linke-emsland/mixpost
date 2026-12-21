<script setup>
import { computed } from 'vue'
import useHiddenForDays from '@/Composables/useHiddenForDays'
import Panel from '@/Components/Surface/Panel.vue'
import PureButton from '@/Components/Button/PureButton.vue'
import ProLabel from '@/Components/Pro/ProLabel.vue'
import UpgradePro from '@/Components/Pro/UpgradePro.vue'
import ProStar from '@/Icons/ProStar.vue'
import CheckIcon from '@/Icons/Check.vue'
import ArrowTopRightIcon from '@/Icons/ArrowTopRightOnSquareMini.vue'
import { UPSELL_CAMPAIGN, upsellUrl } from '@/Constants/Upsell'
import BestTime from './ProPreview/BestTime.vue'
import WeeklyRecap from './ProPreview/WeeklyRecap.vue'
import ReusePost from './ProPreview/ReusePost.vue'

const props = defineProps({
  // Posts published over the last year, so the pitch can start from the user's own work.
  publishedCount: {
    type: Number,
    default: null
  }
})

// Hidden per browser for a month.
const { isHidden, hide } = useHiddenForDays('mixpost-home-pro-hidden-until', 30)

const pitch = computed(() => {
  const count = props.publishedCount

  if (count) {
    const posts = count === 1 ? '1 post' : `${count} posts`

    return `You published ${posts} this year. Pro shows which ones worked best and when to post the next.`
  }

  return 'Pro shows which posts work best and when your audience is listening.'
})

const previews = [
  { title: 'Best time to post', component: BestTime },
  { title: 'Weekly recap', component: WeeklyRecap },
  { title: 'Reuse a winner', component: ReusePost }
]

const PLACEMENT = 'home_card'

const cloudUrl = upsellUrl(UPSELL_CAMPAIGN.TRY_CLOUD, PLACEMENT)

const benefits = [
  'Publish to Instagram, LinkedIn, TikTok and YouTube',
  'AI Assistant to write and polish your posts',
  'Connect Claude or ChatGPT and schedule posts straight from chat'
]
</script>
<!-- KV Emsland: Pro ads removed -->
<template>
  <span v-if="false" />
</template>
