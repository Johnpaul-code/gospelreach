import { test, expect } from '@playwright/test'

const base = 'http://127.0.0.1:5173'
for (const [name, viewport] of Object.entries({ desktop: { width: 1440, height: 900 }, tablet: { width: 768, height: 1024 }, mobile: { width: 390, height: 844 } })) {
  test(`${name}: responsive authentication UI and feedback`, async ({ page }, testInfo) => {
    await page.setViewportSize(viewport)
    const errors = []
    page.on('pageerror', error => errors.push(error.message))
    await page.goto(`${base}/register`)
    await expect(page.getByRole('heading', { name: 'Create your workspace' })).toBeVisible()
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    if (name !== 'tablet') await page.screenshot({ path: testInfo.outputPath(`auth-register-${name}.png`), fullPage: true })
    await page.getByRole('button', { name: 'Create account' }).click()
    await expect(page.getByText('Enter your full name.')).toBeVisible()
    await expect(page.getByLabel('Full name')).toHaveAttribute('aria-invalid', 'true')
    await page.goto(`${base}/login`)
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible()
    if (name !== 'tablet') await page.screenshot({ path: testInfo.outputPath(`auth-login-${name}.png`), fullPage: true })
    await page.getByLabel('Email', { exact: true }).fill('person@example.com')
    await page.getByLabel('Password', { exact: true }).fill('wrongpassword')
    await page.getByRole('button', { name: 'Show passwords' }).click()
    await expect(page.getByLabel('Password', { exact: true })).toHaveAttribute('type', 'text')
    await page.route('**/api/login', route => route.fulfill({ status: 422, contentType: 'application/json', body: JSON.stringify({ message: 'The provided credentials are incorrect.' }) }))
    await page.getByRole('button', { name: 'Log in' }).click()
    await expect(page.getByRole('alert')).toContainText('The provided credentials are incorrect.')
    await page.getByRole('link', { name: 'Forgot password?' }).click()
    await expect(page.getByRole('heading', { name: 'Reset your password' })).toBeVisible()
    for (const path of ['/forgot-password', '/reset-password', '/email-verified']) {
      await page.goto(`${base}${path}`)
      await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
      await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    }
    expect(errors).toEqual([])
  })
}
