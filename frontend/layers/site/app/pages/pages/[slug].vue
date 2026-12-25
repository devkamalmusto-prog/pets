<script setup lang="ts">
const slug = String(useRoute().params.slug)
const { date } = useFormat()
const { data: page, loading, error, refresh } = useQuery(() => openApi.page(slug), { vital: true })
usePageSeo(() => page.value && { title: page.value.title, description: page.value.summary ?? page.value.body.slice(0, 160), type: 'article' })
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <article
      v-if="page"
      class="mx-auto flex w-full max-w-3xl flex-col gap-4 py-4"
    >
      <h1 class="text-3xl md:text-5xl">
        {{ page.title }}
      </h1>
      <p class="text-mute">
        {{ date(page.updated_at) }}
      </p>
      <p class="whitespace-pre-line text-lg leading-relaxed">
        {{ page.body }}
      </p>
    </article>
  </UiAsync>
</template>
