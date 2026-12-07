import { h } from 'vue'
import DefaultTheme from 'vitepress/theme'
import HeroCodeWindow from './HeroCodeWindow.vue'
import './custom.css'

export default {
  extends: DefaultTheme,
  Layout() {
    return h(DefaultTheme.Layout, null, {
      'home-hero-image': () => h(HeroCodeWindow),
    })
  },
}
