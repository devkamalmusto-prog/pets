<script setup lang="ts">
defineProps<{ faqs: { question: string, answer: string }[] }>()
</script>

<template>
  <section
    v-if="faqs.length"
    class="flex flex-col gap-5"
  >
    <h2 class="text-3xl md:text-4xl">
      {{ $t('home.faq') }}
    </h2>
    <div class="grid items-start gap-2.5 md:grid-cols-2 md:gap-4">
      <details
        v-for="faq in faqs"
        :key="faq.question"
        name="faq"
        class="group rounded-tile bg-card px-5 line-inset"
      >
        <summary class="flex min-h-16 list-none items-center justify-between gap-3 py-3 text-lg font-bold">
          {{ faq.question }}
          <UiIcon
            name="chevron-down"
            :size="28"
            class="text-brand transition-transform group-open:rotate-180"
          />
        </summary>
        <p class="pb-5 text-mute">
          {{ faq.answer }}
        </p>
      </details>
    </div>
  </section>
</template>
