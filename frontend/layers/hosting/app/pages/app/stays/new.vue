<script setup lang="ts">
definePageMeta({ needs: 'pets.manage' })
const route = useRoute()
const slug = String(route.query.host ?? '')
const { t } = useI18n()
const { me } = useSession()
const { syp, day } = useFormat()
const localePath = useLocalePath()
const host = useQuery(() => openApi.host(slug), { client: true, when: () => !!slug })
const pets = useQuery(() => ownerPets, { client: true, query: () => ({ per_page: 50 }) })
const choices = computed(() => (pets.data.value ?? []).map(one => ({ value: one.id, label: one.name, icon: one.species.icon, media: one.photo })))
const form = useForm({
  to: () => hostingApi.ask,
  initial: () => ({
    pet_id: String(route.query.pet ?? '') || null,
    host_id: null as string | null,
    starts_on: '',
    ends_on: '',
    message: '',
    price_per_day: null as number | null,
    governorate_id: me.value?.address.governorate?.id ?? null,
    city_id: me.value?.address.city?.id ?? null,
  }),
  required: ['pet_id', 'starts_on', 'ends_on'],
})
const { values } = form
watch(host.data, now => now && Object.assign(values, { host_id: now.id, price_per_day: now.price_per_day }), { immediate: true })
watch(pets.data, now => now?.length === 1 && !values.pet_id && form.change('pet_id', now[0]!.id), { immediate: true })
if (!slug) form.require('governorate_id', true)

async function save() {
  const answer = await form.submit({
    title: slug ? t('stay.ask_ask', { name: host.data.value!.person.name }) : t('stay.call_ask'),
    body: `${day(values.starts_on)} – ${day(values.ends_on)}`,
    yes: t('common.yes_send'),
    icon: 'house-heart',
  })
  if (answer) await navigateTo(localePath(`/app/stays/${answer.data.id}`))
}
usePageSeo(() => ({ title: t(slug ? 'stay.ask' : 'stay.call'), hidden: true }))
</script>

<template>
  <UiSheet
    :title="slug ? $t('stay.ask_of', { name: host.data.value?.person.name ?? '' }) : $t('stay.call')"
    :sub="$t(slug ? 'stay.ask_sub' : 'stay.call_sub')"
    icon="house-heart"
    wide
    :back="slug ? `/hosts/${slug}` : '/hosts'"
  >
    <UiAsync
      :loading="host.loading.value || pets.loading.value"
      :error="host.error.value ?? pets.error.value"
      :empty="pets.data.value?.length === 0"
      icon="paw-print"
      :title="$t('stay.no_pets')"
      @retry="host.refresh(); pets.refresh()"
    >
      <template #empty>
        <UiButton
          to="/app/pets/new"
          icon="plus"
        >
          {{ $t('nav.add') }}
        </UiButton>
      </template>
      <UiForm
        :form="form"
        @submit="save"
      >
        <UiChoice
          name="pet_id"
          :columns="3"
          :wide="6"
          :label="$t('stay.which_pet')"
          :choices="choices"
        />
        <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
          <UiText
            name="starts_on"
            type="date"
            icon="calendar-check"
            :min="dayFrom()"
            :label="$t('stay.starts_on')"
          />
          <UiText
            name="ends_on"
            type="date"
            icon="calendar-days"
            :min="values.starts_on || dayFrom()"
            :label="$t('stay.ends_on')"
          />
          <template v-if="!slug">
            <UiSelect
              name="governorate_id"
              list="governorates"
              icon="map"
              :label="$t('place.governorate')"
            />
            <UiSelect
              name="city_id"
              list="cities"
              icon="building-2"
              :parent="values.governorate_id"
              needs-parent
              :label="$t('place.city')"
            />
          </template>
        </div>
        <UiText
          name="price_per_day"
          type="number"
          mode="numeric"
          icon="banknote"
          :label="$t('stay.price')"
          :hint="host.data.value?.price_per_day ? $t('stay.price_of_host', { price: syp(host.data.value.price_per_day) }) : $t('stay.price_hint')"
        />
        <UiArea
          name="message"
          :rows="3"
          :length="500"
          :label="$t('stay.message')"
          :placeholder="$t('stay.message_hint')"
        />
        <UiActions
          icon="send"
          :ready="form.ready.value"
          :label="$t('common.send')"
        />
      </UiForm>
    </UiAsync>
  </UiSheet>
</template>
