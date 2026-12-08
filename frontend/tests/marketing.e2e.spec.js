import { test, expect } from '@playwright/test'

const base = 'http://127.0.0.1:5173'

for (const [name, viewport] of Object.entries({ desktop: { width: 1440, height: 900 }, tablet: { width: 768, height: 1024 }, mobile: { width: 390, height: 844 } })) {
  test(`${name}: marketing pages and calls to action`, async ({ page }, testInfo) => {
    await page.setViewportSize(viewport)
    const errors = []
    page.on('pageerror', error => errors.push(error.message))
    await page.goto(base)
    await expect(page.getByRole('heading', { level: 1 })).toContainText('wider reach')
    await expect(page.getByText('Illustrative preview', { exact: false }).first()).toBeVisible()
    for (const section of ['features', 'how-it-works', 'pricing']) await expect(page.locator(`#${section}`)).toBeVisible()
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
    if (name !== 'tablet') await page.screenshot({ path: testInfo.outputPath(`gospelreach-${name}.png`), fullPage: true })
    if (name !== 'desktop') {
      await page.getByRole('button', { name: 'Open menu' }).click()
      await expect(page.getByRole('navigation', { name: 'Mobile navigation' })).toBeVisible()
      await page.getByRole('navigation', { name: 'Mobile navigation' }).getByRole('link', { name: 'Pricing' }).click()
    } else {
      await page.getByRole('navigation', { name: 'Main navigation' }).getByRole('link', { name: 'Pricing' }).click()
    }
    await expect(page).toHaveURL(/\/pricing$/)
    await expect(page.getByRole('heading', { level: 1 })).toContainText('plan for every stage')
    await page.goto(base)
    await page.getByRole('link', { name: 'Get started free' }).first().click()
    await expect(page).toHaveURL(/\/register$/)
    await expect(page.getByRole('heading', { name: 'Create your workspace' })).toBeVisible()
    for (const path of ['/features', '/how-it-works', '/pricing', '/about', '/privacy', '/terms', '/login']) {
      await page.goto(`${base}${path}`)
      await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
      await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
    }
    expect(errors).toEqual([])
  })
}
