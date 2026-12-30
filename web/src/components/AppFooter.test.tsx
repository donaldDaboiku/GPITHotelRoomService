import { cleanup, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, expect, it, vi } from 'vitest'
import { AppFooter } from './AppFooter'

afterEach(() => {
  cleanup()
  vi.useRealTimers()
})

it('shows the current year and legal links inside the app', () => {
  vi.useFakeTimers({ now: new Date(2031, 0, 1), toFake: ['Date'] })
  render(<MemoryRouter initialEntries={['/h/aurora/r/abc']}><AppFooter /></MemoryRouter>)
  expect(screen.getByText(/© 2031 GreenPasture/)).toBeTruthy()
  expect(screen.getByRole('link', { name: 'Privacy Policy' }).getAttribute('href')).toBe('/privacy')
  expect(screen.getByRole('link', { name: 'Guest Terms' }).getAttribute('href')).toBe('/guest-terms')
  expect(screen.queryByRole('link', { name: 'Terms of Service' })).toBeNull()
})

it('links staff to the hotel terms', () => {
  render(<MemoryRouter initialEntries={['/staff']}><AppFooter /></MemoryRouter>)
  expect(screen.getByRole('link', { name: 'Terms of Service' }).getAttribute('href')).toBe('/terms')
})

it('stays out of marketing pages, which have their own footer', () => {
  render(<MemoryRouter initialEntries={['/privacy']}><AppFooter /></MemoryRouter>)
  expect(screen.queryByRole('contentinfo')).toBeNull()
})
