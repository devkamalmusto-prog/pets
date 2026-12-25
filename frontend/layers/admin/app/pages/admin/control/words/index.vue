<script setup lang="ts">
import type { Word } from '#layers/admin/shared/types/control'

/** Every text of the site, the app and the messages. Search for the words you see on a screen, and rewrite them. */
definePageMeta({ needs: 'platform.manage' })
const { t, locale } = useI18n()
const { number } = useFormat()
const wording = useQuery(() => controlApi.words, { client: true })
const words = shallowRef<Word[]>([])
watch(() => wording.data.value, async now => now && (words.value = await allWords(now)), { immediate: true })

const TABS = { ui: 'monitor-smartphone', api: 'mail', edited: 'pencil' } as const
const tab = useTab(() => Object.keys(TABS) as (keyof typeof TABS)[])
const edited = computed(() => words.value.filter(word => word.edit))
const tabs = computed(() => Object.entries(TABS).map(([key, icon]) => ({ key: key as keyof typeof TABS, icon, label: t(`control.words.${key}`), count: key === 'edited' ? edited.value.length : undefined })))

const term = ref('')
const PAGE = 20
const shown = ref(PAGE)
watch([term, tab], () => shown.value = PAGE)
const found = computed(() => {
  const pool = tab.value === 'edited' ? edited.value : words.value.filter(word => word.scope === tab.value)
  const wanted = plainText(term.value.trim())
  return wanted ? pool.filter(word => [word.key, ...Object.values(word.original), ...Object.values(word.edit ?? {})].some(text => plainText(text).includes(wanted))) : pool
})
const now = (word: Word, language: 'ar' | 'en') => word.edit?.[language] ?? word.original[language] ?? ''
const languages = computed(() => locale.value === 'en' ? ['en', 'ar'] as const : ['ar', 'en'] as const)
usePageSeo(() => ({ title: t('control.group.words'), hidden: true }))
</script>

<template>
  <UiSheet
    wide
    back="/admin/control?part=words"
    icon="type"
    :title="$t('control.group.words')"
    :sub="$t('control.about.words')"
  >
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('control.group.words')"
    />
    <AdminSearch v-model:term="term" />
    <UiAsync
      :loading="wording.loading.value || !words.length"
      :error="wording.error.value"
      :empty="!found.length"
      icon="type"
      :title="$t('common.nothing')"
      @retry="wording.refresh"
    >
      <UiRows>
        <UiRow
          v-for="word in found.slice(0, shown)"
          :key="word.scope + word.key"
          :title="now(word, languages[0])"
          :sub="now(word, languages[1])"
        >
          <template
            v-if="word.edit"
            #state
          >
            <UiTag tone="mint">
              {{ $t('control.words.rewritten') }}
            </UiTag>
          </template>
          <UiButton
            tone="ghost"
            size="sm"
            icon="pencil"
            :label="$t('common.edit')"
            :to="`/admin/control/words/edit?scope=${word.scope}&key=${encodeURIComponent(word.key)}`"
          />
        </UiRow>
      </UiRows>
      <UiButton
        v-if="found.length > shown"
        tone="soft"
        class="self-center"
        icon="chevron-down"
        @click="shown += PAGE"
      >
        {{ $t('control.words.more', { n: number(found.length - shown) }) }}
      </UiButton>
    </UiAsync>
  </UiSheet>
</template>
