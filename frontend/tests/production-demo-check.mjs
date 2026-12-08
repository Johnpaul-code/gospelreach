import { readdir, readFile } from 'node:fs/promises'
import assert from 'node:assert/strict'

const assets = await readdir('dist/assets')
const scripts = await Promise.all(assets.filter(name => name.endsWith('.js')).map(name => readFile(`dist/assets/${name}`, 'utf8')))
for (const text of ['/preview-dashboard', '/preview-onboarding', 'Preview Dashboard', 'Hope Community Church (Demo)', 'Read-only demo', 'Read-only onboarding preview']) {
  assert.ok(scripts.every(script => !script.includes(text)), `Development preview leaked into production build: ${text}`)
}
console.log('Development dashboard preview is absent from the production build.')
