import { test, expect } from '@playwright/test'
import { randomUUID } from 'node:crypto'

const email = `browser-${randomUUID()}@example.test`
const password = `Dummy-${randomUUID()}!`
const newPassword = `Reset-${randomUUID()}!`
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
  await page.goto(`${base}/register`)
  await page.getByLabel('Full name').fill('Browser User')
  await page.getByLabel('Email', { exact: true }).fill(email)
  await page.getByLabel('Church name').fill('Browser Church')
  await page.getByRole('combobox', { name: 'Country' }).fill('Niger')
  await page.getByRole('option', { name: 'Nigeria', exact: true }).click()
  await page.getByLabel('Password', { exact: true }).fill(password)
  await page.getByLabel('Confirm password').fill(password)
  await page.getByLabel('I accept the terms of service.').check()
  const registration = page.waitForResponse(response => response.url().endsWith('/api/register') && response.request().method() === 'POST')
  await page.getByRole('button', {name: 'Create account'}).click()
  const result = await registration
  expect(result.status()).toBe(201)
  const sent = result.request().postDataJSON()
  expect(sent.name).toBe('Browser User')
  expect(sent.email).toBe(email)
  expect(sent.church_name).toBe('Browser Church')
  expect(sent.country).toBe('Nigeria')
  expect(sent.terms).toBe(true)
  expect(Object.keys(sent).sort()).toEqual(['church_name', 'country', 'email', 'name', 'password', 'password_confirmation', 'terms'].sort())
  expect((await result.json()).churches[0].country).toBe('Nigeria')
  await expect(page.getByRole('status')).toContainText('Account created successfully.')
  await expect(page.getByText('Welcome, Browser User.')).toBeVisible()
  await expect(page.getByText('Verify your email to access your church workspace.')).toBeVisible()
  const verify = await linkFromMailbox(request, 'Verify Email Address', '/api/email/verify/')
  await page.goto(verify)
  await expect(page.getByRole('heading', {name:'Email verified'})).toBeVisible()
  await page.getByRole('link', {name:'Workspace'}).click()
  await expect(page.getByText('Welcome, Browser User.')).toBeVisible()
  await expect(page.getByText('Verify your email to access your church workspace.')).toHaveCount(0)
  await page.getByRole('link', {name:'Manage profile'}).click()
  await expect(page.getByRole('heading', {name:'Your profile'})).toBeVisible()
  await page.getByLabel('Full name').fill('Updated User')
  await page.getByLabel('Current password').fill(password)
  await page.getByRole('button', {name:'Save profile'}).click()
  await expect(page.getByText('Profile updated.')).toBeVisible()
  await page.getByRole('link', {name:'Back to workspace'}).click()
  await expect(page.getByText('Welcome, Updated User.')).toBeVisible()
  await page.getByRole('button', {name:'Log out'}).click()
  await expect(page.getByRole('heading', {name:'Welcome back'})).toBeVisible()
  await page.getByRole('link', {name:'Forgot password?'}).click()
  await expect(page.getByRole('heading', {name:'Reset your password'})).toBeVisible()
  await page.getByLabel('Email').fill(email)
  await page.getByRole('button', {name:'Send reset link'}).click()
  await expect(page.getByText('If an account exists, a reset link may be sent. If it does not arrive, please try again later.')).toBeVisible()
  const reset = await linkFromMailbox(request, 'Reset Password', '/reset-password?')
  await page.goto(reset)
  await page.getByLabel('New password').fill(newPassword)
  await page.getByLabel('Confirm password').fill(newPassword)
  await page.getByRole('button', {name:'Reset password'}).click()
  await expect(page.getByText('Password reset. Please log in.')).toBeVisible()
  await page.getByRole('link', {name:'Back to login'}).click()
  await page.getByLabel('Email', {exact:true}).fill(email)
  await page.getByLabel('Password', {exact:true}).fill(newPassword)
  await page.getByRole('button', {name:'Log in'}).click()
  await expect(page.getByText('Welcome, Updated User.')).toBeVisible()
})


test('mobile registration persists selected country and sends verification email', async ({ page, request }) => {
  const mobileEmail = `mobile-${randomUUID()}@example.test`
  const mobilePassword = `Dummy-${randomUUID()}!`
  await page.setViewportSize({ width: 390, height: 844 })
  await page.goto(`${base}/register`)
  await page.getByLabel('Full name').fill('Mobile Browser User')
  await page.getByLabel('Email', { exact: true }).fill(mobileEmail)
  await page.getByLabel('Church name').fill('Mobile Browser Church')
  await page.getByRole('combobox', { name: 'Country' }).fill('Ghana')
  await page.getByRole('option', { name: 'Ghana', exact: true }).click()
  await page.getByLabel('Password', { exact: true }).fill(mobilePassword)
  await page.getByLabel('Confirm password').fill(mobilePassword)
  await page.getByLabel('I accept the terms of service.').check()
  const registration = page.waitForResponse(response => response.url().endsWith('/api/register') && response.request().method() === 'POST')
  await page.getByRole('button', { name: 'Create account' }).click()
  const response = await registration
  expect(response.status()).toBe(201)
  expect(response.request().postDataJSON().country).toBe('Ghana')
  expect((await response.json()).churches[0].country).toBe('Ghana')
  await expect(page.getByRole('status')).toContainText('Account created successfully.')
  await expect.poll(async () => {
    const data = await (await request.get('http://127.0.0.1:8025/api/v1/messages')).json()
    return !!data.messages?.find(item => item.Subject.includes('Verify Email Address') && item.To?.some(to => to.Address === mobileEmail))
  }, { timeout: 15000 }).toBe(true)
  await page.goto(`${base}/register`)
  await page.getByLabel('Full name').fill('Mobile Browser User')
  await page.getByLabel('Email', { exact: true }).fill(mobileEmail)
  await page.getByLabel('Church name').fill('Duplicate Church')
  await page.getByRole('combobox', { name: 'Country' }).fill('Ghana')
  await page.getByRole('option', { name: 'Ghana', exact: true }).click()
  await page.getByLabel('Password', { exact: true }).fill(mobilePassword)
  await page.getByLabel('Confirm password').fill(mobilePassword)
  await page.getByLabel('I accept the terms of service.').check()
  const duplicate = page.waitForResponse(response => response.url().endsWith('/api/register') && response.request().method() === 'POST')
  await page.getByRole('button', { name: 'Create account' }).click()
  expect((await duplicate).status()).toBe(422)
  await expect(page.getByText('This email address is already registered. Try logging in instead.')).toBeVisible()
})
