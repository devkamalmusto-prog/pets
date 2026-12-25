<script setup lang="ts">
const route = useRoute()
const slug = String(route.params.slug)
const { t } = useI18n()
const { area, join } = useFormat()
const { public: { siteUrl } } = useRuntimeConfig()

const { data: row, loading, error, refresh } = useQuery(() => openApi.organization(slug), { vital: true })
const { options: services } = useOptions(() => 'services')

const TABS = [['about', 'id-card'], ['branches', 'map-pin'], ['team', 'users'], ['pets', 'paw-print'], ['posts', 'message-circle-heart'], ['ratings', 'star'], ['card', 'contact']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`profile.${key}`) })))
/** Managers answer ratings from the public page itself. */
const { me } = useSession()
const mine = computed(() => row.value?.team.some(member => member.role === 'manager' && member.person.id === me.value?.id) ?? false)
const main = computed(() => row.value?.branches.find(branch => branch.is_main) ?? row.value?.branches[0])
const offered = computed(() => services.value.filter(service => row.value?.services.includes(service.value)))

const SCHEMA = { clinic: 'VeterinaryCare', shelter: 'AnimalShelter', charity: 'NGO', pharmacy: 'Pharmacy', store: 'PetStore', hotel: 'LocalBusiness', grooming: 'LocalBusiness', training: 'LocalBusiness' }
usePageSeo(() => row.value && {
  title: row.value.name,
  description: row.value.about ?? join([t(`directory.kind.${row.value.kind}`), area(main.value?.address)]),
  image: row.value.cover?.url ?? row.value.logo?.url,
  type: 'profile',
  within: { label: t('directory.title'), path: '/directory' },
  data: {
    '@type': SCHEMA[row.value.kind],
    'name': row.value.name,
    'url': `${siteUrl}/directory/${row.value.slug}`,
    'telephone': row.value.phone,
    'image': row.value.logo?.url,
    'address': { '@type': 'PostalAddress', 'addressCountry': 'SY', 'addressRegion': main.value?.address.governorate?.name, 'addressLocality': main.value?.address.city?.name, 'streetAddress': main.value?.address.address },
    ...(row.value.rating ? { aggregateRating: { '@type': 'AggregateRating', 'ratingValue': row.value.rating.stars, 'reviewCount': row.value.rating.count } } : {}),
    ...(main.value?.address.location ? { geo: { '@type': 'GeoCoordinates', 'latitude': main.value.address.location.lat, 'longitude': main.value.address.location.lng } } : {}),
  },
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
        :name="row.name"
        :sub="[$t(`directory.kind.${row.kind}`), area(main?.address)].filter(Boolean).join(' · ')"
        :media="row.logo"
        :cover="row.cover"
        :icon="row.icon"
      >
        <template #tags>
          <RatingStars :rating="row.rating" />
          <UiTag
            v-if="row.verified"
            tone="mint"
            icon="badge-check"
          >
            {{ $t('directory.verified') }}
          </UiTag>
          <UiTag
            v-if="row.is_emergency"
            tone="red"
            icon="ambulance"
          >
            {{ $t('directory.emergency') }}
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
          :to="`/app/book/organizations/${row.slug}`"
          tone="mint"
          icon="calendar-plus"
        >
          {{ $t('directory.book') }}
        </UiButton>
        <UiButton
          :to="`tel:${row.phone}`"
          icon="phone"
        >
          {{ $t('common.call') }}
        </UiButton>
        <SocialMessageButton
          :organization-id="row.id"
          :name="row.name"
        />
        <SocialFollowButton
          :id="row.id"
          type="organization"
          :name="row.name"
        />
        <SocialShareButton :title="row.name" />
      </DirectoryHead>
      <UiPanel>
        <UiTabs
          v-model="tab"
          :tabs="tabs"
          :label="row.name"
        />
        <template v-if="tab === 'about'">
          <p
            v-if="row.about"
            class="max-w-3xl whitespace-pre-line text-lg"
          >
            {{ row.about }}
          </p>
          <ul
            v-if="offered.length"
            class="grid grid-cols-2 gap-2.5 md:grid-cols-4"
          >
            <li
              v-for="service in offered"
              :key="service.value"
              class="flex items-center gap-3 rounded-2xl bg-page p-3 font-bold"
            >
              <UiIcon
                :name="service.icon ?? 'paw-print'"
                :size="32"
                class="text-brand"
              />{{ service.label }}
            </li>
          </ul>
          <div class="flex flex-wrap gap-2">
            <UiButton
              v-if="row.whatsapp"
              :to="`https://wa.me/${row.whatsapp.replace(/\D/g, '')}`"
              tone="soft"
              icon="message-circle"
            >
              {{ $t('profile.whatsapp') }}
            </UiButton>
            <UiButton
              v-if="row.email"
              :to="`mailto:${row.email}`"
              tone="soft"
              icon="mail"
            >
              <bdi dir="ltr">{{ row.email }}</bdi>
            </UiButton>
            <UiButton
              v-if="row.website"
              :to="row.website"
              tone="soft"
              icon="globe"
            >
              {{ $t('profile.website') }}
            </UiButton>
          </div>
        </template>
        <DirectoryBranches
          v-else-if="tab === 'branches'"
          :branches="row.branches"
          :name="row.name"
        />
        <ul
          v-else-if="tab === 'team'"
          class="grid gap-3 sm:grid-cols-2 md:grid-cols-3"
        >
          <li
            v-for="member in row.team"
            :key="member.id"
            class="rounded-2xl bg-page p-3"
          >
            <SocialPersonLine
              :name="member.person.name"
              :to="`/people/${member.person.slug}`"
              :avatar="member.person.avatar"
              :sub="$t(`profile.role.${member.role}`)"
            />
          </li>
        </ul>
        <PetPublicList
          v-else-if="tab === 'pets'"
          :query="{ organization: row.slug }"
        />
        <SocialPostList
          v-else-if="tab === 'posts'"
          :query="{ organization: row.slug }"
        />
        <RatingList
          v-else-if="tab === 'ratings'"
          :id="row.id"
          kind="organization"
          :answers="mine"
        />
        <CardBusiness
          v-else
          :name="row.name"
          :title="$t(`directory.kind.${row.kind}`)"
          :path="`/directory/${row.slug}`"
          :icon="row.icon"
          :media="row.logo"
          :phone="row.phone"
          :email="row.email"
          :area="area(main?.address)"
          :proof="row.verified ? $t('directory.verified') : null"
        />
      </UiPanel>
    </template>
  </UiAsync>
</template>
