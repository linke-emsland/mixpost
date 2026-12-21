<script setup>
// KV Emsland: one caption for all profiles – no social accounts, no per-account versions.
import { computed } from 'vue'
import usePost from '@/Composables/usePost'
import usePostVersions from '@/Composables/usePostVersions'
import useEditor from '@/Composables/useEditor'
import Editor from '@/Components/Package/Editor.vue'
import EmojiPicker from '@/Components/Package/EmojiPicker.vue'
import PostMedia from '@/Components/Post/PostMedia.vue'
import Flex from '../Layout/Flex.vue'
import { htmlToText } from '@/Composables/useKv'

const props = defineProps({
  form: {
    required: true,
    type: Object
  }
})

const { editAllowed } = usePost()
const { getOriginalVersion } = usePostVersions()

const original = computed(() => getOriginalVersion(props.form.versions) || props.form.versions[0])
const content = computed(() => original.value.content)

const updateContent = (contentIndex, key, value) => {
  original.value.content[contentIndex][key] = value
}

const length = body => htmlToText(body).length

const { insertEmoji, focusEditor } = useEditor()
</script>
<template>
  <div class="flex flex-col gap-xs">
    <template v-for="(item, index) in content" :key="index">
      <Editor
        id="postEditor"
        :value="item.body"
        :editable="editAllowed"
        @update="updateContent(index, 'body', $event)"
      >
        <template #default>
          <PostMedia
            :media="item.media"
            @insert="updateContent(index, 'media', [...item.media, ...$event])"
          />

          <Flex :responsive="false" class="relative justify-between border-t border-border pt-xs mt-m">
            <div v-if="!editAllowed" class="top-0 left-0 absolute w-full h-full z-10"></div>

            <Flex :responsive="false" gap="gap-0">
              <EmojiPicker
                @selected="insertEmoji({ editorId: 'postEditor', emoji: $event })"
                @close="focusEditor({ editorId: 'postEditor' })"
              />
            </Flex>

            <div class="text-xs text-fg-neutral-secondary">{{ length(item.body) }} / 2200</div>
          </Flex>
        </template>
      </Editor>
    </template>
  </div>
</template>
