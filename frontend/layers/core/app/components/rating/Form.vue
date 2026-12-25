<script setup lang="ts">
import type { Endpoint } from '#layers/core/shared/types/api'
import type { Rating } from '#layers/core/shared/types/ratings'

/** Stars and a few words about a visit or a stay. The same form changes them later. */
const props = defineProps<{ to: Endpoint<Rating>, mine?: Rating | null, name: string }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({
  to: () => props.to,
  method: 'put',
  initial: () => ({ stars: props.mine?.stars ?? null as number | null, words: props.mine?.words ?? '' }),
  required: ['stars'],
})
async function save() {
  if (await form.submit({ title: t('rating.ask', { name: props.name }), body: t('rating.public'), yes: t('rating.yes'), icon: 'star' })) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <div
      role="radiogroup"
      :aria-label="$t('rating.yours')"
      class="flex justify-center gap-1 rounded-2xl bg-page py-3"
    >
      <button
        v-for="n in 5"
        :key="n"
        type="button"
        role="radio"
        :aria-checked="form.values.stars === n"
        :aria-label="$t('rating.stars', { n }, n)"
        class="rounded-xl p-1.5 hover:bg-well"
        @click="form.change('stars', n)"
      >
        <UiIcon
          name="star"
          :size="42"
          :class="n <= (form.values.stars ?? 0) ? 'text-amber [&_*]:fill-amber' : 'text-edge'"
        />
      </button>
    </div>
    <UiArea
      name="words"
      :rows="3"
      :length="600"
      :label="$t('rating.words')"
      :placeholder="$t('rating.words_hint')"
    />
    <UiActions
      icon="star"
      :ready="form.ready.value"
      :label="$t(mine ? 'rating.change' : 'rating.send')"
    />
  </UiForm>
</template>
