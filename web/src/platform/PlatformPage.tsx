import { useCallback, useEffect, useState, type FormEvent, type InputHTMLAttributes, type ReactNode } from 'react'
import { useNavigate } from 'react-router-dom'
import { api, ApiError, setStaffToken, setStaffUser, staffToken, staffUser } from '../api/client'
import { Modal } from '../components/Modal'
import { Empty, Notice } from '../components/ui'
import { usePageMeta } from '../marketing/usePageMeta'

type HotelAdmin = { id: number; name: string; email: string; status: string; last_login_at: string | null }

type HotelRow = {
  id: number
  name: string
  public_code: string
  status: string
  contact_email: string | null
  contact_phone: string | null
  address: string | null
  plan: string | null
  renews_on: string | null
  staff_count: number
  room_count: number
  recent_request_count: number
  last_login_at: string | null
  admins: HotelAdmin[]
  currency: string
  timezone: string
  created_at: string | null
}

type Health = { hotels: number; active_hotels: number; suspended_hotels: number; requests_today: number; open_demo_requests: number }

type DemoLead = {
  id: number
  intent: string
  name: string
  hotel_name: string
  email: string
  phone: string | null
  city: string | null
  message: string | null
  handled_at: string | null
  created_at: string | null
}

type Activity = { id: number; action: string; by: string | null; hotel: string | null; detail: string | null; created_at: string | null }

type Fields = Record<string, string>
type Tab = 'hotels' | 'leads' | 'activity'
type Dialog = { kind: 'create'; lead?: DemoLead } | { kind: 'manage'; id: number } | { kind: 'password' }

const EXPIRED = 'git:platform-expired'

async function call<T>(path: string, method = 'GET', body?: unknown): Promise<T> {
  try {
    const response = await api<{ data: T }>(`/platform${path}`, {
      method,
      token: staffToken(),
      body: body === undefined ? undefined : JSON.stringify(body),
    })
    return response.data
  } catch (reason) {
    if (reason instanceof ApiError && reason.status === 401) window.dispatchEvent(new Event(EXPIRED))
    throw reason
  }
}

const activityLabels: Record<string, string> = {
  'auth.login': 'Signed in',
  'auth.logout': 'Signed out',
  'hotel.created': 'Registered hotel',
  'hotel.status': 'Changed hotel status',
  'platform.hotel_updated': 'Updated hotel details',
  'platform.hotel_admin_created': 'Added hotel administrator',
  'platform.hotel_admin_password_reset': 'Reset hotel administrator password',
  'platform.hotel_admin_status': 'Changed hotel administrator status',
  'platform.admin_created': 'Created platform administrator',
  'platform.admin_password_reset': 'Reset platform administrator password',
  'platform.password_changed': 'Changed own password',
  'demo_request.handled': 'Marked demo request handled',
  'demo_request.reopened': 'Reopened demo request',
}

const statusChange: Record<string, { label: string; warning: string }> = {
  active: { label: 'Activate', warning: 'Staff and guests will be able to use this hotel again.' },
  suspended: { label: 'Suspend', warning: 'Every staff member is signed out immediately, and guest access stops until you activate the hotel again.' },
  deactivated: { label: 'Deactivate', warning: 'Every staff member is signed out and guest access stops. The hotel’s data is kept, and you can activate it again later.' },
}

const tones: Record<string, string> = { active: 'pill-ok', suspended: 'pill-warn', deactivated: 'pill-bad' }

const when = (value: string | null) => value ? new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) : 'Never'
const day = (value: string) => new Date(`${value.slice(0, 10)}T00:00`).toLocaleDateString(undefined, { dateStyle: 'medium' })
const slug = (value: string) => value.toLowerCase().replace(/[^a-z0-9]+/g, '-').slice(0, 40).replace(/^-+|-+$/g, '')

const count = (n: number, noun: string) => `${n} ${noun}${n === 1 ? '' : 's'}`
const usage = (hotel: HotelRow) => `${count(hotel.room_count, 'room')} · ${hotel.staff_count} staff · ${count(hotel.recent_request_count, 'request')} in 30 days`

function daysLeft(value: string): number {
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  return Math.round((new Date(`${value}T00:00`).getTime() - today.getTime()) / 86_400_000)
}

function Pill({ status }: { status: string }) {
  return <span className={`pill ${tones[status] ?? ''}`}>{status[0].toUpperCase() + status.slice(1)}</span>
}

function Renewal({ date }: { date: string | null }) {
  if (!date) return null
  const left = daysLeft(date)
  if (left < 0) return <span className="pill pill-bad">Renewal overdue since {day(date)}</span>
  if (left <= 14) return <span className="pill pill-warn">Renews {left === 0 ? 'today' : `in ${count(left, 'day')}`}</span>
  return <span className="pill">Renews {day(date)}</span>
}

function Field({ label, name, ...input }: { label: string; name: string } & InputHTMLAttributes<HTMLInputElement>) {
  return <label className="field"><span>{label}</span><input name={name} {...input} /></label>
}

function PasswordField({ name = 'password', label = 'Temporary password' }: { name?: string; label?: string }) {
  const [value, setValue] = useState('')
  const [shown, setShown] = useState(false)

  function generate() {
    const alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'
    setValue(Array.from(crypto.getRandomValues(new Uint32Array(14)), (n) => alphabet[n % alphabet.length]).join(''))
    setShown(true)
  }

  return (
    <div className="field">
      <label className="field platform-tight">
        <span>{label}</span>
        <input name={name} type={shown ? 'text' : 'password'} value={value} onChange={(event) => setValue(event.target.value)} minLength={10} maxLength={72} autoComplete="new-password" required />
      </label>
      <div className="actions">
        <button className="btn" type="button" onClick={generate}>Generate password</button>
        <button className="btn btn-ghost" type="button" onClick={() => setShown(!shown)}>{shown ? 'Hide' : 'Show'}</button>
      </div>
      <small className="muted">At least 10 characters. Copy it and give it to the administrator yourself. The app does not send it.</small>
    </div>
  )
}

function ActionForm({ submit, label, tone = 'btn-primary', onCancel, children }: {
  submit: (fields: Fields) => Promise<void>
  label: string
  tone?: string
  onCancel?: () => void
  children?: ReactNode
}) {
  const [error, setError] = useState<unknown>(null)
  const [busy, setBusy] = useState(false)

  async function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const fields = Object.fromEntries(new FormData(event.currentTarget)) as Fields
    setBusy(true)
    setError(null)
    try {
      await submit(fields)
    } catch (reason) {
      setError(reason)
    } finally {
      setBusy(false)
    }
  }

  return (
    <form className="platform-form" onSubmit={(event) => void onSubmit(event)}>
      {children}
      <Notice error={error} />
      <div className="actions">
        <button className={`btn ${tone}`} type="submit" disabled={busy}>{busy ? 'Saving…' : label}</button>
        {onCancel ? <button className="btn btn-ghost" type="button" onClick={onCancel}>Back</button> : null}
      </div>
    </form>
  )
}

function SubscriptionFields({ plan, renewsOn }: { plan?: string | null; renewsOn?: string | null }) {
  return (
    <>
      <div className="platform-pair">
        <Field label="Plan" name="plan" defaultValue={plan ?? 'standard'} list="platform-plans" maxLength={40} required />
        <Field label="Renewal date" name="renews_on" type="date" defaultValue={renewsOn ?? ''} min="2000-01-02" max="2037-12-31" />
      </div>
      <datalist id="platform-plans"><option value="trial" /><option value="standard" /></datalist>
      <small className="muted platform-hint">For your records. The app does not charge hotels or suspend them when this date passes.</small>
    </>
  )
}

function CreateHotel({ lead, onCreated }: { lead?: DemoLead; onCreated: (hotel: HotelRow) => Promise<void> }) {
  const [name, setName] = useState(lead?.hotel_name ?? '')
  const [code, setCode] = useState<string | null>(null)

  return (
    <ActionForm label="Create hotel" submit={async (fields) => onCreated(await call<HotelRow>('/hotels', 'POST', fields))}>
      <Field label="Hotel name" name="name" value={name} onChange={(event) => setName(event.target.value)} maxLength={160} required />
      <Field label="Public code" name="public_code" value={code ?? slug(name)} onChange={(event) => setCode(event.target.value)} maxLength={40} pattern="[a-z0-9]+(?:-[a-z0-9]+)*" title="Lowercase letters, numbers, and hyphens" required />
      <small className="muted platform-hint">Used in every room QR link. It cannot be changed later.</small>
      <div className="platform-pair">
        <Field label="Currency" name="currency" defaultValue="NGN" minLength={3} maxLength={3} required />
        <Field label="Time zone" name="timezone" defaultValue="Africa/Lagos" required />
      </div>
      <div className="platform-pair">
        <Field label="Contact email" name="contact_email" type="email" defaultValue={lead?.email} />
        <Field label="Contact phone" name="contact_phone" type="tel" defaultValue={lead?.phone ?? ''} maxLength={40} />
      </div>
      <SubscriptionFields />
      <h3>First administrator</h3>
      <div className="platform-pair">
        <Field label="Administrator name" name="admin_name" defaultValue={lead?.name} maxLength={120} required />
        <Field label="Administrator email" name="admin_email" type="email" defaultValue={lead?.email} required />
      </div>
      <PasswordField name="admin_password" label="Administrator password" />
    </ActionForm>
  )
}

type Step =
  | { kind: 'overview' }
  | { kind: 'edit' }
  | { kind: 'add' }
  | { kind: 'status'; status: string }
  | { kind: 'reset'; admin: HotelAdmin }
  | { kind: 'access'; admin: HotelAdmin }

function ManageHotel({ hotel, onChange }: { hotel: HotelRow; onChange: (hotel: HotelRow) => void }) {
  const [step, setStep] = useState<Step>({ kind: 'overview' })
  const [done, setDone] = useState('')
  const base = `/hotels/${hotel.id}`
  const back = () => setStep({ kind: 'overview' })
  const go = (next: Step) => { setDone(''); setStep(next) }
  const save = (path: string, method: string, message: string, fixed?: object) => async (fields: Fields) => {
    onChange(await call<HotelRow>(base + path, method, fixed ?? fields))
    setDone(message)
    back()
  }

  if (step.kind === 'edit') {
    return (
      <ActionForm label="Save changes" onCancel={back} submit={save('', 'PATCH', 'Hotel details saved.')}>
        <Field label="Hotel name" name="name" defaultValue={hotel.name} maxLength={160} required />
        <div className="platform-pair">
          <Field label="Contact email" name="contact_email" type="email" defaultValue={hotel.contact_email ?? ''} />
          <Field label="Contact phone" name="contact_phone" type="tel" defaultValue={hotel.contact_phone ?? ''} maxLength={40} />
        </div>
        <Field label="Address" name="address" defaultValue={hotel.address ?? ''} maxLength={240} />
        <SubscriptionFields plan={hotel.plan} renewsOn={hotel.renews_on} />
      </ActionForm>
    )
  }
  if (step.kind === 'add') {
    return (
      <ActionForm label="Add administrator" onCancel={back} submit={save('/admins', 'POST', 'Administrator added.')}>
        <Field label="Name" name="name" maxLength={120} required />
        <Field label="Email" name="email" type="email" required />
        <PasswordField />
      </ActionForm>
    )
  }
  if (step.kind === 'status') {
    const change = statusChange[step.status]
    return (
      <ActionForm label={`${change.label} hotel`} tone={step.status === 'active' ? 'btn-primary' : 'btn-danger'} onCancel={back}
        submit={save('/status', 'PATCH', `${hotel.name} is now ${step.status}.`, { status: step.status })}>
        <p>{change.warning}</p>
      </ActionForm>
    )
  }
  if (step.kind === 'reset') {
    return (
      <ActionForm label="Reset password" onCancel={back} submit={save(`/admins/${step.admin.id}/password`, 'POST', `Password reset for ${step.admin.email}.`)}>
        <p>Set a new password for <strong>{step.admin.email}</strong>. They will be signed out on every device.</p>
        <PasswordField />
      </ActionForm>
    )
  }
  if (step.kind === 'access') {
    const suspend = step.admin.status === 'active'
    const last = suspend && hotel.admins.filter((admin) => admin.status === 'active').length === 1
    return (
      <ActionForm label={suspend ? 'Suspend account' : 'Reactivate account'} tone={suspend ? 'btn-danger' : 'btn-primary'} onCancel={back}
        submit={save(`/admins/${step.admin.id}/status`, 'PATCH', `${step.admin.email} is now ${suspend ? 'suspended' : 'active'}.`, { status: suspend ? 'suspended' : 'active' })}>
        <p>{suspend ? `${step.admin.email} will be signed out and cannot sign in.` : `${step.admin.email} will be able to sign in again.`}</p>
        {last ? <p className="notice">This is the hotel’s only active administrator.</p> : null}
      </ActionForm>
    )
  }

  return (
    <>
      {done ? <p className="notice notice-ok" role="status">{done}</p> : null}
      <div className="actions"><Pill status={hotel.status} /><Renewal date={hotel.renews_on} /></div>
      <dl className="platform-facts">
        <dt>Public code</dt><dd>{hotel.public_code}</dd>
        <dt>Plan</dt><dd>{hotel.plan ?? '—'}{hotel.renews_on ? ` · renews ${day(hotel.renews_on)}` : ''}</dd>
        <dt>Contact</dt><dd>{[hotel.contact_email, hotel.contact_phone].filter(Boolean).join(' · ') || '—'}</dd>
        <dt>Address</dt><dd>{hotel.address ?? '—'}</dd>
        <dt>Region</dt><dd>{hotel.currency} · {hotel.timezone}</dd>
        <dt>Usage</dt><dd>{usage(hotel)}</dd>
        <dt>Last sign-in</dt><dd>{when(hotel.last_login_at)}</dd>
        <dt>Registered</dt><dd>{hotel.created_at ? day(hotel.created_at) : '—'}</dd>
      </dl>
      <div className="actions">
        <button className="btn btn-navy" type="button" onClick={() => go({ kind: 'edit' })}>Edit details</button>
        {Object.keys(statusChange).filter((status) => status !== hotel.status).map((status) => (
          <button key={status} className={status === 'active' ? 'btn btn-primary' : 'btn'} type="button" onClick={() => go({ kind: 'status', status })}>
            {statusChange[status].label}
          </button>
        ))}
      </div>
      <div className="platform-head">
        <h3>Administrators</h3>
        <button className="btn" type="button" onClick={() => go({ kind: 'add' })}>Add administrator</button>
      </div>
      {hotel.admins.length === 0 ? <Empty>This hotel has no administrator.</Empty> : null}
      {hotel.admins.map((admin) => (
        <article key={admin.id} className="list-row">
          <div className="row"><strong>{admin.name}</strong><Pill status={admin.status} /></div>
          <p className="muted">{admin.email} · Last sign-in: {when(admin.last_login_at)}</p>
          <div className="actions">
            <button className="btn" type="button" onClick={() => go({ kind: 'reset', admin })}>Reset password</button>
            <button className="btn btn-ghost" type="button" onClick={() => go({ kind: 'access', admin })}>{admin.status === 'active' ? 'Suspend account' : 'Reactivate account'}</button>
          </div>
        </article>
      ))}
    </>
  )
}

function Filters({ options, value, onChange, label }: { options: [string, string][]; value: string; onChange: (value: string) => void; label: string }) {
  return (
    <div className="filters" role="group" aria-label={label}>
      {options.map(([key, text]) => (
        <button key={key} className="btn" type="button" aria-pressed={value === key} onClick={() => onChange(key)}>{text}</button>
      ))}
    </div>
  )
}

export function PlatformPage() {
  usePageMeta('Platform | GPIT Hotel Room Service', 'GPIT Hotel Room Service platform administration.')
  const navigate = useNavigate()
  const [hotels, setHotels] = useState<HotelRow[]>([])
  const [health, setHealth] = useState<Health | null>(null)
  const [leads, setLeads] = useState<DemoLead[]>([])
  const [activity, setActivity] = useState<Activity[] | null>(null)
  const [error, setError] = useState<unknown>(null)
  const [done, setDone] = useState('')
  const [tab, setTab] = useState<Tab>('hotels')
  const [dialog, setDialog] = useState<Dialog | null>(null)
  const [search, setSearch] = useState('')
  const [filter, setFilter] = useState('all')
  const [leadFilter, setLeadFilter] = useState('open')

  const close = useCallback(() => setDialog(null), [])

  const signOut = useCallback(() => {
    setStaffToken(null)
    setStaffUser(null)
    navigate('/staff/login')
  }, [navigate])

  const load = useCallback(async () => {
    try {
      const [list, pulse, demo] = await Promise.all([call<HotelRow[]>('/hotels'), call<Health>('/health'), call<DemoLead[]>('/demo-requests')])
      setHotels(list)
      setHealth(pulse)
      setLeads(demo)
      setError(null)
    } catch (reason) {
      setError(reason)
    }
  }, [])

  const refreshHealth = () => call<Health>('/health').then(setHealth).catch(setError)

  useEffect(() => {
    if (!staffToken() || staffUser()?.role !== 'platform_admin') {
      navigate('/staff/login')
      return
    }
    window.addEventListener(EXPIRED, signOut)
    void load()
    return () => window.removeEventListener(EXPIRED, signOut)
  }, [navigate, load, signOut])

  function open(next: Tab) {
    setTab(next)
    setDone('')
    if (next === 'activity') call<Activity[]>('/activity').then(setActivity).catch(setError)
  }

  function logout() {
    api('/staff/logout', { method: 'POST', token: staffToken() }).catch(() => undefined)
    signOut()
  }

  async function setHandled(lead: DemoLead, handled: boolean) {
    const updated = await call<DemoLead>(`/demo-requests/${lead.id}`, 'PATCH', { handled })
    setLeads((rows) => rows.map((row) => row.id === updated.id ? updated : row))
    await refreshHealth()
  }

  async function created(hotel: HotelRow, lead?: DemoLead) {
    setDialog(null)
    setTab('hotels')
    setSearch('')
    setFilter('all')
    setDone(`${hotel.name} is registered. Its administrator can sign in at ${window.location.origin}/staff/login.`)
    if (lead && !lead.handled_at) await call(`/demo-requests/${lead.id}`, 'PATCH', { handled: true }).catch(() => undefined)
    await load()
  }

  const term = search.trim().toLowerCase()
  const shownHotels = hotels.filter((hotel) => {
    const matches = filter === 'all' || (filter === 'due' ? hotel.renews_on !== null && daysLeft(hotel.renews_on) <= 14 : hotel.status === filter)
    return matches && [hotel.name, hotel.public_code, hotel.plan, hotel.contact_email, ...hotel.admins.map((admin) => admin.email)]
      .some((value) => value?.toLowerCase().includes(term))
  })
  const shownLeads = leads.filter((lead) => leadFilter === 'all' || (leadFilter === 'handled') === Boolean(lead.handled_at))
  const managed = dialog?.kind === 'manage' ? hotels.find((hotel) => hotel.id === dialog.id) : undefined

  return (
    <main className="wrap page platform">
      <div className="topbar">
        <div className="brand">
          <img src="/gpithotelroomservice/logo-mark.webp" alt="" />
          <div>
            <p className="eyebrow">GPIT Hotel Room Service</p>
            <h1>Platform</h1>
          </div>
        </div>
        <div className="actions">
          <button className="btn btn-primary" type="button" onClick={() => setDialog({ kind: 'create' })}>Register hotel</button>
          <button className="btn" type="button" onClick={() => setDialog({ kind: 'password' })}>Change password</button>
          <button className="btn btn-ghost" type="button" onClick={logout}>Sign out</button>
        </div>
      </div>
      <Notice error={error} />
      {error && !health ? <div><button className="btn" type="button" onClick={() => void load()}>Try again</button></div> : null}
      {done ? <p className="notice notice-ok" role="status">{done}</p> : null}
      {!health && !error ? <p className="muted">Loading platform…</p> : null}
      {health ? (
        <>
          <div className="grid stats">
            <article className="card stat"><span className="muted">Active hotels</span><strong>{health.active_hotels}</strong><small className="muted">{health.hotels} registered</small></article>
            <article className="card stat"><span className="muted">Suspended</span><strong>{health.suspended_hotels}</strong></article>
            <article className="card stat"><span className="muted">Guest requests today</span><strong>{health.requests_today}</strong></article>
            <article className="card stat"><span className="muted">Open demo requests</span><strong>{health.open_demo_requests}</strong></article>
          </div>
          <nav aria-label="Platform sections">
            <Filters label="Sections" value={tab} onChange={(next) => open(next as Tab)} options={[
              ['hotels', 'Hotels'],
              ['leads', `Demo requests (${health.open_demo_requests})`],
              ['activity', 'Activity'],
            ]} />
          </nav>

          {tab === 'hotels' ? (
            <section className="list" aria-label="Hotels">
              <div className="toolbar">
                <label className="field"><span>Search hotels</span><input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Name, code, plan, or email" /></label>
              </div>
              <Filters label="Filter hotels" value={filter} onChange={setFilter} options={[['all', 'All'], ['active', 'Active'], ['suspended', 'Suspended'], ['deactivated', 'Deactivated'], ['due', 'Renewal due']]} />
              {shownHotels.length === 0 ? <Empty>{hotels.length === 0 ? 'No hotels yet. Register your first hotel to get started.' : 'No hotels match this search.'}</Empty> : null}
              {shownHotels.map((hotel) => (
                <article key={hotel.id} className="list-row">
                  <div className="row">
                    <div className="grow">
                      <div className="platform-title"><strong>{hotel.name}</strong><Pill status={hotel.status} /><Renewal date={hotel.renews_on} /></div>
                      <p className="muted">{hotel.public_code} · {hotel.plan ?? 'No plan'} · {usage(hotel)}</p>
                      <p className="muted">Last sign-in: {when(hotel.last_login_at)}</p>
                    </div>
                    <button className="btn" type="button" aria-label={`Manage ${hotel.name}`} onClick={() => setDialog({ kind: 'manage', id: hotel.id })}>Manage</button>
                  </div>
                </article>
              ))}
            </section>
          ) : null}

          {tab === 'leads' ? (
            <section className="list" aria-label="Demo requests">
              <Filters label="Filter demo requests" value={leadFilter} onChange={setLeadFilter} options={[['open', 'Open'], ['handled', 'Handled'], ['all', 'All']]} />
              {shownLeads.length === 0 ? <Empty>{leadFilter === 'open' ? 'No open demo requests.' : 'No demo requests here.'}</Empty> : null}
              {shownLeads.map((lead) => (
                <article key={lead.id} className="list-row">
                  <div className="platform-title">
                    <strong>{lead.hotel_name}</strong>
                    <span className="pill pill-navy">{lead.intent === 'demo' ? 'Demo' : 'Contact'}</span>
                    {lead.handled_at ? <span className="pill pill-ok">Handled</span> : null}
                  </div>
                  <p className="muted">
                    {lead.name} · <a href={`mailto:${lead.email}`}>{lead.email}</a>
                    {lead.phone ? <> · <a href={`tel:${lead.phone}`}>{lead.phone}</a></> : null}
                    {lead.city ? ` · ${lead.city}` : ''} · {when(lead.created_at)}
                  </p>
                  {lead.message ? <p className="platform-message">{lead.message}</p> : null}
                  <div className="actions">
                    <button className={lead.handled_at ? 'btn' : 'btn btn-primary'} type="button"
                      onClick={() => { setError(null); setHandled(lead, !lead.handled_at).catch(setError) }}>
                      {lead.handled_at ? 'Reopen' : 'Mark handled'}
                    </button>
                    <button className="btn" type="button" onClick={() => setDialog({ kind: 'create', lead })}>Register this hotel</button>
                  </div>
                </article>
              ))}
            </section>
          ) : null}

          {tab === 'activity' ? (
            <section className="list" aria-label="Activity">
              <p className="muted">The latest 100 actions by platform administrators.</p>
              {activity === null ? <p className="muted">Loading activity…</p> : activity.length === 0 ? <Empty>No activity yet.</Empty> : (
                <div className="table-wrap card">
                  <table>
                    <thead><tr><th>Action</th><th>Hotel</th><th>By</th><th>When</th></tr></thead>
                    <tbody>
                      {activity.map((row) => (
                        <tr key={row.id}>
                          <td>{activityLabels[row.action] ?? row.action}{row.detail ? <div className="muted">{row.detail}</div> : null}</td>
                          <td>{row.hotel ?? '—'}</td>
                          <td>{row.by ?? 'Server command'}</td>
                          <td>{when(row.created_at)}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </section>
          ) : null}
        </>
      ) : null}

      {dialog?.kind === 'create' ? (
        <Modal title="Register a hotel" onClose={close}>
          <CreateHotel lead={dialog.lead} onCreated={(hotel) => created(hotel, dialog.lead)} />
        </Modal>
      ) : null}
      {managed ? (
        <Modal title={managed.name} onClose={close}>
          <ManageHotel hotel={managed} onChange={(updated) => {
            setHotels((rows) => rows.map((row) => row.id === updated.id ? updated : row))
            void refreshHealth()
          }} />
        </Modal>
      ) : null}
      {dialog?.kind === 'password' ? (
        <Modal title="Change your password" onClose={close}>
          <ActionForm label="Update password" submit={async (fields) => {
            await call('/password', 'POST', fields)
            close()
            setDone('Your password is changed. Other devices have been signed out.')
          }}>
            <Field label="Current password" name="current_password" type="password" autoComplete="current-password" required />
            <Field label="New password (at least 12 characters)" name="password" type="password" minLength={12} maxLength={72} autoComplete="new-password" required />
            <Field label="Confirm new password" name="password_confirmation" type="password" minLength={12} maxLength={72} autoComplete="new-password" required />
          </ActionForm>
        </Modal>
      ) : null}
    </main>
  )
}
