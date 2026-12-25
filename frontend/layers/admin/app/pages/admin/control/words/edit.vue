<script setup lang="ts">
import type { Word } from '#layers/admin/shared/types/control'

definePageMeta({ needs: 'platform.manage' })
const { t } = useI18n()
const { query } = useRoute()
const wording = useQuery(() => controlApi.words, { client: true })
const word = shallowRef<Word | null>()
watch(() => wording.data.value, async now => now && (word.value = (await allWords(now)).find(one => one.scope === query.scope && one.key === query.key) ?? null), { immediate: true })
const leave = useLeave()
usePageSeo(() => ({ title: t('control.group.words'), hidden: true }))
</script>

<template>
  <UiSheet
    wide
    back="/admin/control/words"
    icon="type"
    :title="$t('control.words.edit')"
    :sub="word?.original.ar"
  >
    <UiAsync
      :loading="wording.loading.value || word === undefined"
      :error="wording.error.value"
      :empty="word === null"
      icon="type"
      :title="$t('common.nothing')"
      @retry="wording.refresh"
    >
      <AdminWordForm
        v-if="word"
        :word="word"
        @saved="leave('/admin/control/words')"
      />
    </UiAsync>
  </UiSheet>
</template>
