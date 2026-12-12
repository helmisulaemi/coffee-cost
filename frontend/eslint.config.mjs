// @ts-check
import withNuxt from './.nuxt/eslint.config.mjs'

export default withNuxt({
  rules: {
    'better-tailwindcss/no-unknown-classes': 'off',
    '@stylistic/max-statements-per-line': 'off',
    'vue/max-attributes-per-line': 'off'
  }
})
