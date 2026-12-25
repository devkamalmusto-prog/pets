export default defineNuxtConfig({
  i18n: {
    vueI18n: 'i18n.config.ts',
    locales: [
      { code: 'ar', file: 'ar.json' },
      { code: 'en', file: 'en.json' },
    ],
  },
})
