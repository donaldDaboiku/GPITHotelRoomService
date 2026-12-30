import { cleanup, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, expect, it } from 'vitest'
import { ContactPage } from './ContactPage'
import { GuestTermsPage } from './GuestTermsPage'
import { PrivacyPage } from './PrivacyPage'
import { TermsPage } from './TermsPage'

afterEach(() => { cleanup() })

it.each([TermsPage, GuestTermsPage, PrivacyPage, ContactPage])('%o shows contact details and no placeholders', (Page) => {
  window.scrollTo = () => undefined
  const { container } = render(<MemoryRouter><Page /></MemoryRouter>)
  expect(screen.getByRole('link', { name: 'info@gitsystemng.com' }).getAttribute('href')).toBe('mailto:info@gitsystemng.com')
  expect(screen.getByRole('link', { name: '0810 019 7402' }).getAttribute('href')).toBe('tel:+2348100197402')
  expect(container.textContent).not.toMatch(/\[insert/i)
  container.querySelectorAll('a[href^="#s"]').forEach((link) => {
    expect(document.getElementById(link.getAttribute('href')!.slice(1))).toBeTruthy()
  })
})
