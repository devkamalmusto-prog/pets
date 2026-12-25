<script setup lang="ts">
import type { Spoken, Word } from '#layers/admin/shared/types/control'

/** One text in both languages, beside the original it started as. */
const props = defineProps<{ word: Word }>()
const emit = defineEmits<{ saved: [] }>()
const { t, locales } = useI18n()
const setup = useSetup()

const now = (code: string) => props.word.edit?.[code as 'ar'] ?? props.word.original[code as 'ar'] ?? ''
const form = useForm<{ value: Spoken }>({
  to: () => controlApi.words,
  method: 'put',
  initial: () => ({ value: { ar: now('ar'), en: now('en') } }),
  // A text left as it was, or emptied, is no change of its own.
  shape: ({ value }) => ({
    scope: props.word.scope,
    key: props.word.key,
    value: Object.fromEntries(Object.entries(value).map(([code, text]) => [code, text.trim() && text !== props.word.original[code as 'ar'] ? text : null])),
  }),
})
const text = (code: string) => form.values.value[code as 'ar'] ?? ''
const write = (code: string, next: unknown) => form.change('value', { ...form.values.value, [code]: String(next ?? '') })

const places = computed(() => placesIn(Object.values(props.word.original).join(' ')))
const strange = computed(() => placesIn(Object.values(form.values.value).join(' ')).filter(place => !places.value.includes(place)))
const counted = computed(() => props.word.scope === 'ui' && Object.values(props.word.original).some(one => one.includes(' | ')))
const original = (code: string) => text(code) !== (props.word.original[code as 'ar'] ?? '')

async function save() {
  if (!await form.submit({ title: t('control.words.save_ask'), body: t('control.save_body'), yes: t('common.yes_save'), icon: 'type' })) return
  await setup.reload()
  emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <div class="grid gap-4 md:grid-cols-2">
      <div
        v-for="language in locales"
        :key="language.code"
        class="flex flex-col items-start gap-2"
      >
        <UiArea
          class="w-full"
          :model-value="text(language.code)"
          icon="languages"
          :rows="5"
          :length="2000"
          :label="language.name"
          @update:model-value="write(language.code, $event)"
        />
        <UiButton
          v-if="original(language.code)"
          tone="ghost"
          size="sm"
          icon="undo-2"
          @click="write(language.code, word.original[language.code] ?? '')"
        >
          {{ $t('control.words.restore') }}
        </UiButton>
      </div>
    </div>
    <p
      v-if="strange.length || form.status('value').state === 'bad'"
      role="alert"
      class="flex items-center gap-2 font-bold text-red"
    >
      <UiIcon name="circle-alert" />
      <span v-if="strange.length">{{ $t('control.words.strange') }} <bdi dir="ltr">{{ strange.join(' ') }}</bdi></span>
      <span v-else>{{ form.status('value').message }}</span>
    </p>
    <div
      v-if="places.length"
      class="flex flex-wrap items-center gap-2 text-mute"
    >
      {{ $t('control.words.places') }}
      <UiTag
        v-for="place in places"
        :key="place"
      >
        <bdi dir="ltr">{{ place }}</bdi>
      </UiTag>
    </div>
    <p
      v-if="counted"
      class="text-mute"
    >
      {{ $t('control.words.counted') }}
    </p>
    <UiActions
      icon="check"
      :ready="form.ready.value && form.dirty.value && !strange.length"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
