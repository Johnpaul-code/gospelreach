import { test, expect } from '@playwright/test'

const email = 'browser-test@example.com'
const base = 'http://127.0.0.1:5173'

async function linkFromMailbox(request, subject, path) {
  let messageId
  await expect.poll(async () => {
    const data = await (await request.get('http://127.0.0.1:8025/api/v1/messages')).json()
    const message = data.messages?.find(item => item.Subject.includes(subject) && item.To?.some(to => to.Address === email))
    messageId = message?.ID
    return Boolean(messageId)
  }, { timeout: 15000 }).toBe(true)
  const message = await (await request.get(`http://127.0.0.1:8025/api/v1/message/${messageId}`)).json()
  const links = [...message.HTML.matchAll(/href="([^"]+)"/g)].map(match => match[1].replaceAll('&amp;', '&'))
  const link = links.find(url => url.includes(path))
  expect(link).toBeTruthy()
  return link
}

test('register, verify, update profile, log out, recover, reset and log in', async ({ page, request }) => {
  test.setTimeout(120000)
  page.on('request', request => { if (request.url().includes('/api/forgot-password')) console.log('Recovery request started') })
  page.on('requestfailed', request => { if (request.url().includes('/api/forgot-password')) console.log('Recovery request failed:', request.failure()?.errorText) })
  page.on('pageerror', error => console.log('Browser error:', error.message))
  await page.goto(`${base}/register`)
  await page.getByLabel('Full name').fill('Browser User')
  await page.getByLabel('Email', { exact: true }).fill(email)
  await page.getByLabel('Church name').fill('Browser Church')
  await page.getByLabel('Country').fill('Nigeria')
  await page.getByLabel('Password', { exact: true }).fill('password123')
  await page.getByLabel('Confirm password').fill('password123')
  await page.getByLabel('I accept the terms of service.').check()
  await page.getByRole('button', {name: 'Create account'}).click()
  await expect(page.getByText('Welcome, Browser User.')).toBeVisible()
  await expect(page.getByText('Verify your email to access your church workspace.')).toBeVisible()
  const verify = await linkFromMailbox(request, 'Verify Email Address', '/api/email/verify/')
  await page.goto(verify)
  await expect(page.getByRole('heading', {name:'Email verified'})).toBeVisible()
  await page.getByRole('link', {name:'Workspace'}).click()
  await expect(page.getByText('Welcome, Browser User.')).toBeVisible()
  await expect(page.getByText('Verify your email to access your church workspace.')).toHaveCount(0)
  await page.getByRole('link', {name:'Manage profile'}).click()
  await page.getByLabel('Full name').fill('Updated User')
  await page.getByLabel('Current password').fill('password123')
  await page.getByRole('button', {name:'Save profile'}).click()
  await expect(page.getByText('Profile updated.')).toBeVisible()
  await page.getByRole('link', {name:'Back to workspace'}).click()
  await expect(page.getByText('Welcome, Updated User.')).toBeVisible()
  await page.getByRole('button', {name:'Log out'}).click()
  await expect(page.getByRole('heading', {name:'Welcome back'})).toBeVisible()
  await page.getByRole('link', {name:'Forgot password?'}).click()
  await page.getByLabel('Email').fill(email)
  console.log('Recovery form validity:', await page.locator('main form').evaluate(form => ({valid: form.checkValidity(), fields: [...form.elements].map(x => ({type:x.type, valid:x.validity?.valid, message:x.validationMessage, disabled:x.disabled}))})))
  const recoveryResponse = page.waitForResponse(response => response.url().includes('/api/forgot-password'), {timeout: 10000})
  await page.getByRole('button', {name:'Send reset link'}).click()
  const recovery = await recoveryResponse
  console.log('Recovery HTTP status:', recovery.status())
  try {
    await expect(page.getByText('If an account exists, a reset link has been sent.')).toBeVisible()
  } catch (error) {
    console.log('Recovery screen:', await page.locator('main').innerText())
    console.log('Recovery button disabled:', await page.getByRole('button', {name:'Send reset link'}).isDisabled())
    throw error
  }
  const reset = await linkFromMailbox(request, 'Reset Password', '/reset-password?')
  await page.goto(reset)
  await page.getByLabel('New password').fill('newpassword123')
  await page.getByLabel('Confirm password').fill('newpassword123')
  await page.getByRole('button', {name:'Reset password'}).click()
  await expect(page.getByText('Password reset. Please log in.')).toBeVisible()
  await page.getByRole('link', {name:'Back to login'}).click()
  await page.getByLabel('Email', {exact:true}).fill(email)
  await page.getByLabel('Password', {exact:true}).fill('newpassword123')
  await page.getByRole('button', {name:'Log in'}).click()
  await expect(page.getByText('Welcome, Updated User.')).toBeVisible()
})
