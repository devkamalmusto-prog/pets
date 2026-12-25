<script setup lang="ts">
const slug = String(useRoute().params.slug)
const { t } = useI18n()
const { me } = useSession()
const { area, join } = useFormat()
const { public: { siteUrl } } = useRuntimeConfig()
const { data: row, loading, error, refresh } = useQuery(() => openApi.vet(slug), { vital: true })

const TABS = [['about', 'id-card'], ['posts', 'message-circle-heart'], ['ratings', 'star'], ['card', 'contact']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`profile.${key}`) })))
const title = computed(() => row.value ? t('directory.doctor', { name: row.value.person.name }) : '')
const facts = computed(() => row.value
  ? [
      { label: t('filters.specialty'), value: row.value.specialty?.name, icon: 'stethoscope' },
      { label: t('profile.experience'), value: row.value.experience_years ? t('time.years', { n: row.value.experience_years }, row.value.experience_years) : null, icon: 'star' },
      { label: t('profile.area'), value: area(row.value.address), icon: 'map-pin' },
    ]
  : [])
const pins = computed(() => row.value?.address.location ? [{ id: row.value.id, label: title.value, ...row.value.address.location }] : [])

usePageSeo(() => row.value && {
  title: title.value,
  description: row.value.about ?? join([row.value.specialty?.name ?? t('directory.vet'), area(row.value.address)]),
  image: row.value.person.avatar?.url,
  type: 'profile',
  within: { label: t('directory.vets_title'), path: '/vets' },
  data: { '@type': 'Person', 'name': title.value, 'jobTitle': row.value.specialty?.name ?? t('directory.vet'), 'url': `${siteUrl}/vets/${row.value.slug}`, 'telephone': row.value.phone, 'address': { '@type': 'PostalAddress', 'addressCountry': 'SY', 'addressRegion': row.value.address.governorate?.name } },
})
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <template v-if="row">
      <DirectoryHead
        :name="title"
        :sub="[row.specialty?.name ?? $t('directory.vet'), area(row.address)].filter(Boolean).join(' · ')"
        :media="row.person.avatar"
        icon="stethoscope"
      >
        <template #tags>
          <RatingStars :rating="row.rating" />
          <UiTag
            tone="mint"
            icon="badge-check"
          >
            {{ $t('profile.licensed') }}
          </UiTag>
          <UiTag
            v-if="row.followers_count"
            icon="heart"
          >
            {{ $t('profile.followers', { n: row.followers_count }, row.followers_count) }}
          </UiTag>
        </template>
        <UiButton
          v-if="row.takes_bookings"
          :to="`/app/book/vets/${row.slug}`"
          tone="mint"
          icon="calendar-plus"
        >
          {{ $t('directory.book') }}
        </UiButton>
        <UiButton
          v-if="row.phone"
          :to="`tel:${row.phone}`"
          icon="phone"
        >
          {{ $t('common.call') }}
        </UiButton>
        <SocialMessageButton
          :person-id="row.person.id"
          :name="title"
        />
        <SocialFollowButton
          :id="row.id"
          type="vet"
          :name="title"
        />
        <SocialShareButton :title="title" />
      </DirectoryHead>
      <UiPanel>
        <UiTabs
          v-model="tab"
          :tabs="tabs"
          :label="title"
        />
        <template v-if="tab === 'about'">
          <p
            v-if="row.about"
            class="max-w-3xl whitespace-pre-line text-lg"
          >
            {{ row.about }}
          </p>
          <UiFacts :facts="facts" />
          <div
            v-if="row.works_at.length"
            class="flex flex-wrap gap-2"
          >
            <UiButton
              v-for="place in row.works_at"
              :key="place.slug"
              :to="`/directory/${place.slug}`"
              tone="soft"
              icon="hospital"
            >
              {{ place.name }}
            </UiButton>
          </div>
          <UiMap
            v-if="pins.length"
            :pins="pins"
            class="h-72"
          />
        </template>
        <SocialPostList
          v-else-if="tab === 'posts'"
          :query="{ author: row.person.slug }"
        />
        <RatingList
          v-else-if="tab === 'ratings'"
          :id="row.id"
          kind="vet"
          :answers="me?.id === row.person.id"
        />
        <CardBusiness
          v-else
          :name="title"
          :title="[row.specialty?.name ?? $t('directory.vet'), row.works_at[0]?.name].filter(Boolean).join(' · ')"
          :path="`/vets/${row.slug}`"
          icon="stethoscope"
          :media="row.person.avatar"
          :phone="row.phone"
          :area="area(row.address)"
          :proof="$t('profile.licensed')"
        />
      </UiPanel>
    </template>
  </UiAsync>
</template>
