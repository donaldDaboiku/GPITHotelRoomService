import { cleanup, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, describe, expect, it } from 'vitest'
import { LandingPage } from './LandingPage'

describe('LandingPage', () => {
  afterEach(() => { cleanup() })

  it('shows the GPIT Hotel Room Service marketing headline and demo action', () => {
    window.scrollTo = () => undefined
    render(<MemoryRouter><LandingPage /></MemoryRouter>)
    expect(screen.getByRole('heading', { name: 'Better Guest Experiences. Smarter Hotel Operations.' })).toBeTruthy()
    expect(screen.getByRole('link', { name: 'GPIT Hotel Room Service' }).getAttribute('href')).toBe('/')
    expect(screen.getAllByRole('link', { name: 'Request a Demo' }).length).toBeGreaterThan(0)
    expect(screen.getByRole('heading', { name: 'Everything Your Guests Need, in One Place.' })).toBeTruthy()
    expect(screen.getByText(new RegExp(`© ${new Date().getFullYear()} .*All rights reserved`))).toBeTruthy()
    expect(screen.getByRole('link', { name: 'Privacy Policy' }).getAttribute('href')).toBe('/privacy')
  })
})
