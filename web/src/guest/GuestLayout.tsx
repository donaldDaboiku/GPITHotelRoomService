import { createContext, useContext, useEffect, useRef, useState, type FormEvent } from 'react'
import { Link, NavLink, Outlet, useParams } from 'react-router-dom'
import { ApiError, api } from '../api/client'
import { t } from '../i18n/en'
import { guestAccessKind, type GuestAccessKind } from '../lib/qr'
import { usePageMeta } from '../marketing/usePageMeta'
import { GuestAccessNotice } from './GuestAccessNotice'

export type Place = {
  hotel: {
    name: string
    logo_url: string | null
    welcome_message: string | null
    guest_info: string | null
    contact_phone: string | null
    currency: string
    timezone: string
    service_hours: Record<string, { open?: string; close?: string; closed?: boolean }>
    service_open: boolean
    service_charge_label: string
    tax_label: string
    payment_methods: string[]
  }
  room: { number: string; floor: string | null; room_type: string | null }
}

type GuestState = { token: string; place: Place }

const GuestContext = createContext<GuestState | null>(null)

export function useGuest(): GuestState {
  const value = useContext(GuestContext)
  if (!value) throw new Error('Guest session is missing.')
  return value
}

export function GuestLayout() {
  usePageMeta('Guest services | GPIT Hotel Room Service', 'Hotel guest service page for a checked-in stay.')
  const { hotelCode = '', roomCode = '' } = useParams()
  const [state, setState] = useState<GuestState | null>(null)
  const [place, setPlace] = useState<Place | null>(null)
  const [kind, setKind] = useState<GuestAccessKind | null>(null)
  const [loading, setLoading] = useState(true)
  const [code, setCode] = useState('')
  const [activating, setActivating] = useState(false)
  const [activateError, setActivateError] = useState<string | null>(null)
  const sessionOpen = useRef(false)

  useEffect(() => {
    let cancelled = false
    sessionOpen.current = false
    Object.keys(localStorage).filter((key) => key.startsWith('git.guest.')).forEach((key) => localStorage.removeItem(key))

    async function open() {
      setLoading(true)
      setKind(null)
      setState(null)
      setPlace(null)
      setActivateError(null)
      try {
        const identified = await api<{ data: Place & { requires_activation: boolean } }>('/guest/sessions', {
          method: 'POST',
          guest: true,
          body: JSON.stringify({ hotel_code: hotelCode, room_code: roomCode }),
        })
        if (cancelled) return
        setPlace(identified.data)
        try {
          const context = await api<{ data: Place }>('/guest/context', { guest: true })
          if (!cancelled) {
            sessionOpen.current = true
            setState({ token: '', place: context.data })
          }
        } catch (reason) {
          if (!(reason instanceof ApiError) || (reason.status !== 401 && reason.status !== 404)) {
            if (!cancelled) setKind(reason instanceof ApiError ? guestAccessKind(reason.status, reason.message, reason.code) : 'error')
          }
        }
      } catch (reason) {
        if (!cancelled) {
          setKind(reason instanceof ApiError ? guestAccessKind(reason.status, reason.message, reason.code) : 'error')
        }
      }
    }

    function onExpired() {
      if (!sessionOpen.current) return
      sessionOpen.current = false
      setState(null)
      setKind('expired')
    }

    void open().finally(() => {
      if (!cancelled) setLoading(false)
    })
    window.addEventListener('git:guest-expired', onExpired)
    return () => {
      cancelled = true
      window.removeEventListener('git:guest-expired', onExpired)
    }
  }, [hotelCode, roomCode])

  async function activate(event: FormEvent) {
    event.preventDefault()
    setActivating(true)
    setActivateError(null)
    try {
      const created = await api<{ data: Place & { token: string } }>('/guest/activate', {
        method: 'POST',
        guest: true,
        body: JSON.stringify({ hotel_code: hotelCode, room_code: roomCode, activation_code: code }),
      })
      sessionOpen.current = true
      setState({ token: created.data.token, place: created.data })
      setKind(null)
    } catch (reason) {
      setActivateError(reason instanceof ApiError ? reason.message : 'This activation code is not valid.')
    } finally {
      setActivating(false)
    }
  }

  const base = `/h/${hotelCode}/r/${roomCode}`
  const branded = state?.place ?? place

  return (
    <div className={`app${state ? ' guest-app' : ''}`}>
      <a className="skip" href="#main">Skip to content</a>
      <header className="guest-wrap topbar">
        <Link className="brand" to={base}>
          {branded?.hotel.logo_url
            ? <img src={branded.hotel.logo_url} alt="" />
            : <span className="mark">G</span>}
          <span>
            <strong>{branded?.hotel.name ?? 'GPIT Hotel Room Service'}</strong>
            <span>{branded ? `Room ${branded.room.number}` : t('scanTitle')}</span>
          </span>
        </Link>
      </header>
      <main id="main" className="guest-wrap">
        {kind ? <GuestAccessNotice kind={kind} /> : null}
        {kind === 'expired' ? (
          <button className="btn btn-primary" type="button" onClick={() => window.location.reload()}>
            Scan again
          </button>
        ) : null}
        {loading && !state && !kind ? <p>{t('loading')}…</p> : null}
        {!loading && !state && !kind && place ? (
          <section className="card">
            <p className="eyebrow">Checked-in guests</p>
            <h1>Enter the code from reception</h1>
            <p>Scanning this room card identifies {place.hotel.name}, room {place.room.number}. It does not open hotel services until reception has checked you in.</p>
            {place.hotel.welcome_message ? <p className="muted">{place.hotel.welcome_message}</p> : null}
            <form onSubmit={(event) => void activate(event)}>
              <label className="field">
                <span>Activation code</span>
                <input
                  value={code}
                  onChange={(event) => setCode(event.target.value.toUpperCase())}
                  autoComplete="one-time-code"
                  inputMode="text"
                  required
                  minLength={10}
                  placeholder="XXXX-XXXX-XXXX"
                />
              </label>
              {activateError ? <p className="notice" role="alert">{activateError}</p> : null}
              <p className="muted">
                By continuing, you agree to the <Link to="/guest-terms" target="_blank" rel="noopener">Guest Terms of Use</Link>.
                See our <Link to="/privacy" target="_blank" rel="noopener">Privacy Policy</Link>.
              </p>
              <button className="btn btn-primary" type="submit" disabled={activating}>Continue</button>
            </form>
            {place.hotel.contact_phone ? <p className="muted">Reception {place.hotel.contact_phone}</p> : null}
          </section>
        ) : null}
        {state ? <GuestContext.Provider value={state}><Outlet /></GuestContext.Provider> : null}
      </main>
      {state ? (
        <nav className="guest-dock" aria-label="Guest">
          <NavLink to={base} end>Home</NavLink>
          <NavLink to={`${base}/menu`}>Food</NavLink>
          <NavLink to={`${base}/services`}>Services</NavLink>
          <NavLink to={`${base}/requests`}>Requests</NavLink>
        </nav>
      ) : null}
    </div>
  )
}
