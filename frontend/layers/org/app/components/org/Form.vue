<script setup lang="ts">
import type { ManagedOrganization, OrganizationKind } from '#layers/core/shared/types/directory'

/** Registering takes three steps. Editing shows the same fields without the kind and the first address. */
const props = defineProps<{ organization?: ManagedOrganization | null }>()
const emit = defineEmits<{ saved: [row: ManagedOrganization] }>()
const { t } = useI18n()
const one = props.organization
const LICENSED: OrganizationKind[] = ['clinic', 'pharmacy']

const form = useForm({
  to: () => one ? orgApi.one(one.id) : orgApi.create,
  method: one ? 'patch' : 'post',
  initial: () => ({
    kind: one?.kind ?? null as OrganizationKind | null,
    name: one?.name ?? '',
    about: one?.about ?? '',
    phone: one?.phone ?? '',
    whatsapp: one?.whatsapp ?? '',
    email: one?.email ?? '',
    website: one?.website ?? '',
    license_number: one?.license_number ?? '',
    license_id: one?.license?.id ?? null as string | null,
    logo_id: one?.logo?.id ?? null as string | null,
    cover_id: one?.cover?.id ?? null as string | null,
    services: one?.services ?? [] as string[],
    is_emergency: one?.is_emergency ?? false,
    ...addressFields(null),
  }),
  required: one ? ['name', 'phone'] : ['kind', 'name', 'phone', 'governorate_id'],
  shape: ({ kind, governorate_id, city_id, district, address, location, ...values }) => one ? values : { ...values, kind, governorate_id, city_id, district, address, location },
})
const { values } = form
watch(() => values.kind, kind => !one && form.require('license_number', !!kind && LICENSED.includes(kind)), { immediate: true })

const PARTS = [['org.step_who', 'building-2'], ['org.step_reach', 'phone'], ['org.step_proof', 'badge-check']] as const
const steps = computed(() => PARTS.map(([key, icon]) => ({ label: t(key), icon })))
const FIELDS = [['kind', 'name', 'logo_id'], ['phone', 'whatsapp', 'email', 'website', 'governorate_id', 'city_id'], ['license_number', 'license_id', 'services']]
const at = ref(0)
const shows = (part: number) => !!one || at.value === part

async function next() {
  if (!one && at.value < 2) return void at.value++
  const answer = await form.submit({ title: t(one ? 'org.save_ask' : 'org.create_ask', { name: values.name }), body: t(one ? 'org.save_body' : 'org.create_body'), yes: t(one ? 'common.yes_save' : 'common.yes_send'), icon: 'building-2' })
  if (answer) emit('saved', answer.data)
}
</script>

<template>
  <UiSteps
    v-if="!one"
    :steps="steps"
    :at="at"
  />
  <UiForm
    :form="form"
    @submit="next"
  >
    <template v-if="shows(0)">
      <UiChoice
        v-if="!one"
        name="kind"
        :columns="2"
        :wide="8"
        :label="$t('org.kind')"
        :choices="choicesOf(ORGANIZATION_KINDS, kind => $t(`directory.kind.${kind}`))"
      />
      <div class="grid gap-x-6 gap-y-1.5 md:grid-cols-2">
        <UiText
          name="name"
          icon="building-2"
          :length="120"
          :label="$t('org.name')"
        />
        <UiText
          v-if="one"
          :model-value="one.slug"
          icon="lock"
          ltr
          disabled
          :label="$t('org.slug')"
          :hint="$t('org.slug_hint')"
        />
        <UiPhoto
          name="logo_id"
          collection="organization"
          :current="one?.logo"
          :label="$t('org.logo')"
        />
        <UiPhoto
          name="cover_id"
          collection="organization"
          icon="image"
          wide
          :current="one?.cover"
          :label="$t('org.cover')"
        />
      </div>
      <UiArea
        name="about"
        :rows="3"
        :length="1500"
        :label="$t('profile.about')"
      />
    </template>
    <div
      v-if="shows(1)"
      class="grid gap-x-6 gap-y-1.5 md:grid-cols-2"
    >
      <UiText
        name="phone"
        type="tel"
        icon="phone"
        :label="$t('org.phone')"
      />
      <UiText
        name="whatsapp"
        type="tel"
        icon="message-circle"
        :label="$t('profile.whatsapp')"
      />
      <UiText
        name="email"
        type="email"
        icon="mail"
        :label="$t('org.email')"
      />
      <UiText
        name="website"
        type="url"
        icon="globe"
        ltr
        :label="$t('profile.website')"
        placeholder="https://"
      />
    </div>
    <UiPlace
      v-if="!one && at === 1"
      pin
    />
    <template v-if="shows(2)">
      <div class="grid gap-x-6 gap-y-1.5 md:grid-cols-2">
        <UiText
          name="license_number"
          icon="badge-check"
          ltr
          :length="60"
          :label="$t('org.license')"
          :hint="one ? $t('org.license_hint') : undefined"
        />
        <UiSelect
          name="services"
          list="services"
          multiple
          icon="list-checks"
          :label="$t('org.services')"
        />
        <UiPhoto
          name="license_id"
          collection="license"
          icon="file-badge"
          :current="one?.license"
          :label="$t('org.license_photo')"
        />
      </div>
      <UiToggle
        name="is_emergency"
        icon="ambulance"
        :label="$t('org.emergency')"
      />
    </template>
    <div class="flex gap-2 md:justify-end">
      <UiButton
        v-if="!one && at > 0"
        tone="line"
        size="lg"
        @click="at--"
      >
        {{ $t('common.back') }}
      </UiButton>
      <UiButton
        type="submit"
        size="lg"
        class="flex-1 md:min-w-60 md:flex-none"
        :icon="one ? 'check' : at === 2 ? 'send' : undefined"
        :disabled="one ? !form.ready.value || !form.dirty.value : at === 2 ? !form.ready.value : !form.stepReady(FIELDS[at]!)"
      >
        {{ $t(one ? 'common.save' : at === 2 ? 'common.send' : 'common.next') }}
      </UiButton>
    </div>
  </UiForm>
</template>
