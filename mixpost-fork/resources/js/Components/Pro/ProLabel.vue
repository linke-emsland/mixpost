<script setup>
import LockClosed from "../../Icons/LockClosed.vue";
import LockOpen from "../../Icons/LockOpen.vue";
import ProStar from "../../Icons/ProStar.vue";

defineProps({
    withTitle: {
        type: Boolean,
        default: true
    },
    paddingClass: {
        type: String,
        default: 'py-[1px] px-1.5'
    },
    name: {
        type: String,
        default: 'Pro'
    },
    icon: {
        type: String,
        default: 'star'
    }
})
</script>
<!-- KV Emsland: Pro ads removed -->
<template>
  <span v-if="false" />
</template>
