<script setup lang="ts">
const slug = String(useRoute().params.slug)
const { t } = useI18n()
const { area, syp, join } = useFormat()
const { me } = useSession()
const { data: row, loading, error, refresh } = useQuery(() => openApi.host(slug), { vital: true })
const { options: species } = useOptions(() => 'species')
const TABS = [['about', 'house-heart'], ['ratings', 'star'], ['card', 'contact']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`profile.${key}`) })))
const mine = computed(() => row.value?.person.id === me.value?.id)
const price = computed(() => !row.value ? '' : row.value.price_per_day === null ? t('host.free') : t('host.per_day', { price: syp(row.value.price_per_day) }))
const taken = computed(() => species.value.filter(one => row.value?.species.includes(one.value)))
const facts = computed(() => row.value
  ? [
      { label: t('host.price'), value: price.value, icon: 'banknote' },
      { label: t('host.max_pets'), value: row.value.max_pets, icon: 'paw-print' },
      { label: t('host.species'), value: taken.value.length ? join(taken.value.map(one => one.label)) : t('host.any_species'), icon: 'cat' },
      { label: t('profile.area'), value: area(row.value.address), icon: 'map-pin' },
    ]
  : [])
usePageSeo(() => row.value && {
  title: t('host.title_of', { name: row.value.person.name }),
  description: row.value.about ?? join([t('host.title'), area(row.value.address), price.value]),
  image: row.value.photos[0]?.url ?? row.value.person.avatar?.url,
  type: 'profile',
  within: { label: t('host.title'), path: '/hosts' },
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
        :name="row.person.name"
        :sub="[$t('host.one'), area(row.address)].filter(Boolean).join(' · ')"
        :media="row.person.avatar"
        :cover="row.photos[0]"
        icon="house-heart"
      >
        <template #tags>
          <RatingStars :rating="row.rating" />
          <UiTag
            :tone="row.is_open ? 'mint' : 'soft'"
            :icon="row.is_open ? 'house-heart' : 'lock'"
          >
            {{ $t(row.is_open ? 'host.open' : 'host.closed') }}
          </UiTag>
          <UiTag icon="banknote">
            {{ price }}
          </UiTag>
        </template>
        <UiButton
          v-if="mine"
          to="/app/stays/home"
          icon="pencil"
        >
          {{ $t('common.edit') }}
        </UiButton>
        <template v-else>
          <UiButton
            v-if="row.is_open"
            :to="`/app/stays/new?host=${row.person.slug}`"
            tone="mint"
            icon="calendar-plus"
          >
            {{ $t('stay.ask') }}
          </UiButton>
          <SocialMessageButton
            v-if="row.takes_messages"
            :person-id="row.person.id"
            :name="row.person.name"
          />
        </template>
        <SocialShareButton :title="row.person.name" />
      </DirectoryHead>
      <UiPanel>
        <UiTabs
          v-model="tab"
          :tabs="tabs"
          :label="row.person.name"
        />
        <template v-if="tab === 'about'">
          <p
            v-if="row.about"
            class="max-w-3xl whitespace-pre-line text-lg"
            dir="auto"
          >
            {{ row.about }}
          </p>
          <UiFacts :facts="facts" />
          <ul
            v-if="row.comforts.length"
            class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3"
          >
            <li
              v-for="([key, icon]) in COMFORTS.filter(([one]) => row!.comforts.includes(one))"
              :key="key"
              class="flex items-center gap-3 rounded-2xl bg-page p-3 font-bold"
            >
              <UiIcon
                :name="icon"
                :size="32"
                class="text-brand"
              />{{ $t(`mark.${key}`) }}
            </li>
          </ul>
          <div
            v-if="row.photos.length > 1"
            class="grid grid-cols-2 gap-2.5 md:grid-cols-4"
          >
            <a
              v-for="photo in row.photos"
              :key="photo.id"
              :href="photo.url"
              target="_blank"
              rel="noopener"
            ><img
              :src="photo.thumb_url ?? photo.url"
              :alt="$t('host.photo_of', { name: row.person.name })"
              width="320"
              height="240"
              loading="lazy"
              class="h-40 w-full rounded-2xl"
            ></a>
          </div>
        </template>
        <RatingList
          v-else-if="tab === 'ratings'"
          :id="row.id"
          kind="host"
          :answers="mine"
        />
        <CardBusiness
          v-else
          :name="row.person.name"
          :title="$t('host.one')"
          :path="`/hosts/${row.person.slug}`"
          icon="house-heart"
          :media="row.person.avatar"
          :area="area(row.address)"
        />
      </UiPanel>
    </template>
  </UiAsync>
</template>
