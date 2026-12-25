<script setup lang="ts">
const question = useOpenQuestion()
const busy = ref(false)
const TONES = { brand: 'brand', mint: 'mint', red: 'red', amber: 'amber' } as const

const open = computed({
  get: () => !!question.value,
  set: (stay) => { if (!stay) answer(false) },
})

async function answer(agreed: boolean) {
  const asked = question.value
  if (!asked || busy.value) return
  if (agreed) {
    busy.value = true
    await asked.run().finally(() => busy.value = false)
  }
  question.value = null
  asked.settle(agreed)
}
</script>

<template>
  <UiDialog
    v-model="open"
    plain
    :locked="busy"
    :title="question?.title ?? ''"
  >
    <div
      v-if="question"
      class="flex flex-col items-center gap-3.5 pt-2 text-center"
    >
      <UiWell
        :icon="question.icon"
        :size="92"
        :tone="TONES[question.tone ?? 'mint']"
      />
      <h2 class="text-[1.5625rem]">
        {{ question.title }}
      </h2>
      <p
        v-if="question.body"
        class="text-mute"
      >
        {{ question.body }}
      </p>
      <div class="mt-1 grid w-full grid-cols-2 gap-2.5">
        <UiButton
          size="lg"
          :tone="question.tone === 'red' ? 'red' : 'mint'"
          :busy="busy"
          @click="answer(true)"
        >
          {{ question.yes }}
        </UiButton>
        <UiButton
          size="lg"
          tone="soft"
          autofocus
          :disabled="busy"
          @click="answer(false)"
        >
          {{ $t('common.cancel') }}
        </UiButton>
      </div>
    </div>
  </UiDialog>
</template>
