import { cleanup, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, describe, expect, it } from 'vitest'
import { LandingPage } from './LandingPage'

describe('LandingPage', () => {
  afterEach(() => { cleanup() })

  it('shows the GPIT Hospitality logo and product name', () => {
    render(<MemoryRouter><LandingPage /></MemoryRouter>)
    expect(screen.getByRole('img', { name: 'GPIT Hospitality' }).getAttribute('src')).toBe('/gpit-hospitality.jpg')
    expect(screen.getByRole('heading', { name: 'GPIT Hotel Room Service' })).toBeTruthy()
  })
})
