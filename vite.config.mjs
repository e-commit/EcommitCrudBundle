import Symfony from '@symfony/reprise/vite'
import { defineConfig } from 'vite'

// Build of the test app with Symfony Reprise (see the CI)
export default defineConfig({
  input: {
    app: './tests/Functional/App/assets/js/app.js'
  },
  plugins: [
    Symfony({
      outputPath: 'tests/Functional/App/public/build',
      publicPath: '/build'
    })
  ]
})
