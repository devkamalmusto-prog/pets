<script setup lang="ts">
/** One message to everyone, or to the people of a role or a governorate. */
definePageMeta({ needs: 'messaging.manage' })
const { t, locales } = useI18n()
const { number } = useFormat()
const localePath = useLocalePath()

const form = useForm({
  to: () => adminApi.broadcasts,
  initial: () => ({ text: {} as Record<string, string>, link: '', role_id: null as string | null, governorate_id: null as string | null, push: true, mail: false }),
  required: ['text'],
})
const audience = useQuery(() => adminApi.audience, { client: true, query: () => ({ role_id: form.values.role_id, governorate_id: form.values.governorate_id }) })
const people = computed(() => audience.data.value?.people ?? null)
const written = computed(() => !!form.values.text.ar?.trim())
const write = (language: string, text: unknown) => form.change('text', { ...form.values.text, [language]: String(text ?? '') })

async function send() {
  const n = number(people.value ?? 0)
  if (await form.submit({ title: t('messaging.send_ask', { n }), body: form.values.text.ar, yes: t('messaging.send_yes'), icon: 'megaphone' })) await navigateTo(localePath('/admin/messaging'))
}

usePageSeo(() => ({ title: t('messaging.new'), hidden: true }))
</script>

<template>
  <div class="mx-auto flex w-full max-w-4xl flex-col gap-4">
    <UiPageHead
      :title="$t('messaging.new')"
      :sub="$t('messaging.new_sub')"
      icon="megaphone"
      back="/admin/messaging"
    />
    <UiPanel>
      <UiForm
        :form="form"
        @submit="send"
      >
        <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
          <UiArea
            v-for="language in locales"
            :key="language.code"
            :model-value="form.values.text[language.code] ?? ''"
            icon="languages"
            :rows="4"
            :length="300"
            :label="`${$t('messaging.text')} (${language.name})`"
            @update:model-value="write(language.code, $event)"
          />
          <UiSelect
            name="role_id"
            icon="users"
            :options="audience.data.value?.roles ?? []"
            :label="$t('messaging.role')"
            :placeholder="$t('messaging.everyone')"
          />
          <UiSelect
            name="governorate_id"
            icon="map-pin"
            list="governorates"
            :label="$t('messaging.place')"
            :placeholder="$t('messaging.everywhere')"
          />
          <UiText
            name="link"
            icon="link"
            ltr
            class="md:col-span-2"
            :label="$t('messaging.link')"
            :hint="$t('messaging.link_hint')"
          />
          <UiToggle
            name="push"
            icon="bell-ring"
            :label="$t('messaging.also_push')"
          />
          <UiToggle
            name="mail"
            icon="mail"
            :label="$t('messaging.also_mail')"
          />
        </div>
        <p
          v-if="people !== null"
          aria-live="polite"
          class="flex items-center gap-3 rounded-tile bg-page p-4 text-lg font-bold"
        >
          <UiIcon
            name="users"
            :size="34"
            class="text-brand"
          />
          {{ $t('messaging.will_reach', { n: number(people) }, people) }}
        </p>
        <UiActions
          icon="send"
          :ready="form.ready.value && written && !!people"
          :label="$t('messaging.send')"
        />
      </UiForm>
    </UiPanel>
  </div>
</template>
