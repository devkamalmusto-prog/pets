import withNuxt from './.nuxt/eslint.config.mjs'

export default withNuxt({
  rules: {
    'vue/multi-word-component-names': 'off',
    // The layout spaces a page's blocks. A wrapper around them would only add an element, and no page is animated.
    'vue/no-multiple-template-root': 'off',
    'vue/no-v-html': 'error',
  },
})
