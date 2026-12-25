<script setup lang="ts">
definePageMeta({ needs: 'medical.sign' })
const { t } = useI18n()
const localePath = useLocalePath()
const form = useForm({ to: () => vetApi.open, initial: () => ({ code: String(useRoute().query.code ?? ''), pin: '' }), required: ['code', 'pin'] })
async function enter() {
  const answer = await form.submit(null)
  if (answer) await navigateTo(localePath(`/vet/pets/${answer.data.pet_id}`))
}
usePageSeo(() => ({ title: t('vet.open_file'), hidden: true }))
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-4">
    <UiPageHead
      :title="$t('vet.open_file')"
      :sub="$t('vet.open_sub')"
      icon="key-round"
    />
    <UiPanel>
      <UiForm
        :form="form"
        @submit="enter"
      >
        <UiText
          name="code"
          icon="qr-code"
          ltr
          autocomplete="off"
          :length="8"
          :label="$t('pet.code')"
          :hint="$t('vet.code_hint')"
        />
        <UiText
          name="pin"
          icon="key-round"
          mode="numeric"
          ltr
          autocomplete="off"
          :length="6"
          :label="$t('vet.pin')"
          :hint="$t('vet.pin_hint')"
        />
        <UiButton
          type="submit"
          size="lg"
          icon="key-round"
          :disabled="!form.ready.value"
          :busy="form.busy.value"
        >
          {{ $t('vet.open_file') }}
        </UiButton>
      </UiForm>
    </UiPanel>
  </div>
</template>
