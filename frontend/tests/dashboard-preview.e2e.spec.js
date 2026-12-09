import { test, expect } from '@playwright/test'

const base = 'http://127.0.0.1:5173'
for (const [device, viewport] of Object.entries({ desktop: { width: 1440, height: 900 }, mobile: { width: 390, height: 844 } })) {
  test(`${device}: read-only dashboard preview is isolated from real accounts`, async ({ page }, testInfo) => {
    await page.setViewportSize(viewport)
    const calls = []
    page.on('request', request => { if (new URL(request.url()).pathname.startsWith('/api/')) calls.push(request.method()) })
    await page.goto(`${base}/login`)
    await expect(page.getByRole('link', { name: /Preview Dashboard/ })).toBeVisible()
    await page.evaluate(() => sessionStorage.setItem('gospelreach_session', 'test-sentinel-not-a-token'))
    await page.getByRole('link', { name: /Preview Dashboard/ }).click()
    await expect(page).toHaveURL(/\/preview-dashboard$/)
    await expect(page.getByText('Read-only demo · Fictional sample data · No account or changes are saved.', { exact: false })).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Welcome, Demo User.' })).toBeVisible()
    await expect(page.getByText('Hope Community Church (Demo)').first()).toBeVisible()
    await expect(page.getByRole('link', { name: 'Manage profile' })).toHaveCount(0)
    await expect(page.getByRole('link', { name: 'User profile' })).toHaveCount(0)
    await expect(page.getByRole('button', { name: 'Log out' })).toHaveCount(0)
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    if (device === 'mobile') {
      await page.getByRole('button', { name: 'Open navigation' }).click()
      await expect(page.getByRole('navigation', { name: 'Workspace navigation' })).toBeVisible()
      await page.getByRole('button', { name: 'Close navigation' }).click()
    } else {
      await page.getByRole('button', { name: 'Collapse sidebar' }).click()
      await page.getByRole('button', { name: 'Expand sidebar' }).click()
    }
    await page.screenshot({ path: testInfo.outputPath(`preview-dashboard-${device}.png`), fullPage: true, animations: 'disabled' })
    expect(calls).toEqual([])
    expect(await page.evaluate(() => sessionStorage.getItem('gospelreach_session'))).toBe('test-sentinel-not-a-token')
    await page.evaluate(() => sessionStorage.removeItem('gospelreach_session'))
    await page.goto(`${base}/dashboard`)
    await expect(page).toHaveURL(/\/login$/)
  })
}

for (const [device, viewport] of Object.entries({ desktop: { width: 1440, height: 900 }, mobile: { width: 390, height: 844 } })) {
  test(`${device}: review server opens actual dashboard and read-only onboarding`, async ({ page }, testInfo) => {
    const apiRequests = []
    page.on('request', request => { if (new URL(request.url()).pathname.startsWith('/api/')) apiRequests.push(request.method()) })
    await page.setViewportSize(viewport)
    await page.addInitScript(() => sessionStorage.setItem('gospelreach_session', 'fake-sentinel-not-a-token'))
    await page.goto('http://127.0.0.1:5174/')
    await expect(page.getByRole('heading', { name: 'Welcome, Demo User.' })).toBeVisible()
    await expect(page.getByText('Read-only demo', { exact: false })).toBeVisible()
    await expect(page.getByText('Recent activity')).toBeVisible()
    if (device === 'mobile') {
      await page.getByRole('button', { name: 'Open navigation' }).click()
      await expect(page.getByRole('navigation', { name: 'Workspace navigation' })).toBeVisible()
      await expect(page.getByRole('link', { name: 'Content — sign in to use' })).toBeVisible()
      await expect(page.getByRole('link', { name: 'Content — sign in to use' })).toHaveAttribute('href', '/login')
      await page.getByRole('button', { name: 'Close navigation' }).click()
    } else {
      await expect(page.getByRole('navigation', { name: 'Workspace navigation' })).toBeVisible()
      await expect(page.getByRole('link', { name: 'Content — sign in to use' })).toBeVisible()
      await expect(page.getByRole('link', { name: 'Content — sign in to use' })).toHaveAttribute('href', '/login')
    }
    await page.screenshot({ path: testInfo.outputPath(`preview-review-dashboard-${device}.png`), fullPage: true, animations: 'disabled' })
    await page.getByRole('link', { name: 'Preview church onboarding' }).click()
    await expect(page).toHaveURL(/\/preview-onboarding$/)
    await expect(page.getByRole('heading', { name: 'Tell us about your church' })).toBeVisible()
    await expect(page.getByText('Read-only onboarding preview', { exact: false })).toBeVisible()
    await expect(page.getByLabel('Church name')).toHaveValue('Hope Community Church (Demo)')
    await expect(page.getByLabel('Church name')).toBeDisabled()
    await expect(page.getByRole('combobox', { name: 'Country' })).toBeDisabled()
    await expect(page.getByLabel('Church logo')).toBeDisabled()
    await expect(page.getByRole('button', { name: 'Review details' })).toBeDisabled()
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    await page.screenshot({ path: testInfo.outputPath(`preview-onboarding-${device}.png`), fullPage: true, animations: 'disabled' })
    expect(apiRequests).toEqual([])
    expect(await page.evaluate(() => sessionStorage.getItem('gospelreach_session'))).toBe('fake-sentinel-not-a-token')
    await page.getByRole('link', { name: 'Back to dashboard preview' }).click()
    await expect(page.getByRole('heading', { name: 'Welcome, Demo User.' })).toBeVisible()
    expect(apiRequests).toEqual([])
  })
}

test('preview Content explains sign-in and opens login without API access', async ({ page }) => {
  const calls = []
  page.on('request', request => { if (new URL(request.url()).pathname.startsWith('/api/')) calls.push(request.method()) })
  await page.goto(`${base}/preview-dashboard`)
  await expect(page.getByText('Sign in to use Content and Community Discovery in your workspace.', { exact: false })).toBeVisible()
  await page.getByRole('link', { name: 'Content — sign in to use' }).click()
  await expect(page).toHaveURL(/\/login$/)
  expect(calls).toEqual([])
  await page.goto(`${base}/dashboard/content`)
  await expect(page).toHaveURL(/\/login$/)
})
