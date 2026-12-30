import { cleanup, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { PlatformPage } from './PlatformPage'

const hotel = {
  id: 4, name: 'Harbour Hotel', public_code: 'harbour', status: 'active', contact_email: null, contact_phone: null,
  address: null, plan: 'standard', renews_on: '2020-01-01', staff_count: 3, room_count: 12, recent_request_count: 8,
  last_login_at: null, currency: 'NGN', timezone: 'Africa/Lagos', created_at: '2026-12-01T10:00:00Z',
  admins: [{ id: 9, name: 'Ada', email: 'ada@harbour.test', status: 'active', last_login_at: null }],
}
const lead = { id: 2, intent: 'demo', name: 'Bola', hotel_name: 'Lagoon Inn', email: 'bola@lagoon.test', phone: null, city: 'Lagos', message: 'Hello', handled_at: null, created_at: '2026-12-20T10:00:00Z' }

const json = (data: unknown, status = 200) => new Response(JSON.stringify(data), { status, headers: { 'Content-Type': 'application/json' } })

let sent: { path: string; method: string; body: Record<string, unknown> }[]

function serve(override?: (path: string, method: string) => Response | undefined) {
  vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
    const path = String(input).replace('/api/v1/platform', '')
    const method = init?.method ?? 'GET'
    const body = init?.body ? JSON.parse(String(init.body)) : {}
    if (method !== 'GET') sent.push({ path, method, body })
    const custom = override?.(path, method)
    if (custom) return custom
    if (path === '/health') return json({ data: { hotels: 1, active_hotels: 1, suspended_hotels: 0, requests_today: 0, open_demo_requests: 1 } })
    if (path === '/hotels') return json({ data: method === 'GET' ? [hotel] : { ...hotel, name: body.name } })
    if (path === '/hotels/4/status') return json({ data: { ...hotel, status: body.status } })
    if (path.startsWith('/hotels/4')) return json({ data: hotel })
    if (path === '/demo-requests') return json({ data: [lead] })
    if (path === '/demo-requests/2') return json({ data: { ...lead, handled_at: '2026-12-30T10:00:00Z' } })
    return json({ data: [{ id: 1, action: 'hotel.created', by: 'Owner', hotel: 'Harbour Hotel', detail: 'harbour', created_at: null }] })
  }))
}

function show() {
  render(
    <MemoryRouter initialEntries={['/platform']}>
      <Routes>
        <Route path="/platform" element={<PlatformPage />} />
        <Route path="/staff/login" element={<p>Sign in page</p>} />
      </Routes>
    </MemoryRouter>,
  )
}

describe('PlatformPage', () => {
  beforeEach(() => {
    sent = []
    const store = new Map([['git.staff.token', 'token'], ['git.staff.user', JSON.stringify({ role: 'platform_admin' })]])
    vi.stubGlobal('localStorage', {
      getItem: (key: string) => store.get(key) ?? null,
      setItem: (key: string, value: string) => { store.set(key, value) },
      removeItem: (key: string) => { store.delete(key) },
    })
  })
  afterEach(() => {
    cleanup()
    vi.unstubAllGlobals()
  })

  it('confirms suspension and resets a hotel administrator password', async () => {
    serve()
    show()
    expect(await screen.findByText(/Renewal overdue/)).toBeTruthy()
    await userEvent.type(screen.getByLabelText('Search hotels'), 'nothing')
    expect(screen.getByText('No hotels match this search.')).toBeTruthy()
    await userEvent.clear(screen.getByLabelText('Search hotels'))

    await userEvent.click(screen.getByRole('button', { name: 'Manage Harbour Hotel' }))
    const dialog = within(screen.getByRole('dialog'))
    await userEvent.click(dialog.getByRole('button', { name: 'Suspend' }))
    expect(sent).toHaveLength(0)
    await userEvent.click(dialog.getByRole('button', { name: 'Suspend hotel' }))
    expect(await dialog.findByText('Harbour Hotel is now suspended.')).toBeTruthy()

    await userEvent.click(dialog.getByRole('button', { name: 'Reset password' }))
    await userEvent.click(dialog.getByRole('button', { name: 'Generate password' }))
    await userEvent.click(dialog.getByRole('button', { name: 'Reset password' }))
    expect(await dialog.findByText('Password reset for ada@harbour.test.')).toBeTruthy()
    expect(sent[1].path).toBe('/hotels/4/admins/9/password')
    expect(String(sent[1].body.password)).toHaveLength(14)
  })

  it('registers a hotel from a demo request and shows errors inside the form', async () => {
    let fail = true
    serve((path, method) => {
      if (path === '/hotels' && method === 'POST' && fail) {
        fail = false
        return json({ message: 'Invalid', errors: { public_code: ['That hotel code is already in use.'] } }, 422)
      }
    })
    show()
    await userEvent.click(await screen.findByRole('button', { name: 'Demo requests (1)' }))
    await userEvent.click(screen.getByRole('button', { name: 'Register this hotel' }))
    const dialog = within(screen.getByRole('dialog'))
    expect(dialog.getByLabelText('Public code')).toHaveProperty('value', 'lagoon-inn')
    await userEvent.type(dialog.getByLabelText('Administrator password'), 'temporary-pass')

    await userEvent.click(dialog.getByRole('button', { name: 'Create hotel' }))
    expect((await dialog.findByRole('alert')).textContent).toBe('That hotel code is already in use.')
    await userEvent.click(dialog.getByRole('button', { name: 'Create hotel' }))
    expect(await screen.findByText(/Lagoon Inn is registered/)).toBeTruthy()
    expect(screen.queryByRole('dialog')).toBeNull()
    expect(sent.at(-1)).toEqual({ path: '/demo-requests/2', method: 'PATCH', body: { handled: true } })
  })

  it('marks a demo request handled and lists activity', async () => {
    serve()
    show()
    await userEvent.click(await screen.findByRole('button', { name: 'Demo requests (1)' }))
    await userEvent.click(screen.getByRole('button', { name: 'Mark handled' }))
    expect(await screen.findByText('No open demo requests.')).toBeTruthy()
    await userEvent.click(screen.getByRole('button', { name: 'Activity' }))
    expect(await screen.findByText('Registered hotel')).toBeTruthy()
  })

  it('returns to sign-in when the session has expired', async () => {
    serve(() => json({ message: 'Unauthenticated.' }, 401))
    show()
    await waitFor(() => expect(screen.getByText('Sign in page')).toBeTruthy())
    expect(localStorage.getItem('git.staff.token')).toBeNull()
  })
})
