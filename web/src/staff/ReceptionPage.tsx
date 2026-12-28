import { useEffect, useState, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import { api, staffToken } from '../api/client'
import { Modal } from '../components/Modal'
import { Notice } from '../components/ui'
import { formatWhen } from '../lib/money'

type Room = { id: number; number: string; floor: string | null; room_type: string | null; is_active: boolean }
type Occupant = { id: number; guest_name: string; guest_reference: string; occupant_type: string; status: string }
type Stay = {
  id: number
  stay_reference: string
  status: string
  checked_in_at: string
  expected_checkout_at: string
  checked_out_at: string | null
  room: { id: number; number: string } | null
  occupants: Occupant[]
  open_requests: number
}
type Issued = { occupant_id: number; guest_name: string; activation_code: string }

function localValue(date: Date): string {
  const pad = (value: number) => String(value).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`
}

export function ReceptionPage() {
  const [rooms, setRooms] = useState<Room[]>([])
  const [stays, setStays] = useState<Stay[]>([])
  const [history, setHistory] = useState<Stay[]>([])
  const [error, setError] = useState<unknown>(null)
  const [codes, setCodes] = useState<Issued[] | null>(null)
  const [checkInOpen, setCheckInOpen] = useState(false)
  const [historyOpen, setHistoryOpen] = useState(false)
  const [selected, setSelected] = useState<Stay | null>(null)
  const [roomId, setRoomId] = useState('')
  const [checkoutAt, setCheckoutAt] = useState(localValue(new Date(Date.now() + 86400000)))
  const [names, setNames] = useState('Guest')
  const [extraName, setExtraName] = useState('')

  function load() {
    Promise.all([
      api<{ data: { rooms: Room[]; stays: Stay[] } }>('/staff/stays', { token: staffToken() }),
      api<{ data: Stay[] }>('/staff/stays/history', { token: staffToken() }),
    ]).then(([desk, past]) => {
      setRooms(desk.data.rooms)
      setStays(desk.data.stays)
      setHistory(past.data)
    }).catch(setError)
  }

  useEffect(() => { load() }, [])

  const occupied = new Set(stays.map((stay) => stay.room?.id).filter(Boolean))

  async function checkIn(event: FormEvent) {
    event.preventDefault()
    if (!window.confirm('Activate this stay and issue guest activation codes?')) return
    setError(null)
    try {
      const occupants = names.split('\n').map((name) => name.trim()).filter(Boolean).map((guest_name) => ({ guest_name }))
      const body = await api<{ data: { stay: Stay; codes: Issued[] } }>('/staff/stays', {
        method: 'POST',
        token: staffToken(),
        body: JSON.stringify({
          room_id: Number(roomId),
          expected_checkout_at: new Date(checkoutAt).toISOString(),
          occupants,
        }),
      })
      setCodes(body.data.codes)
      setCheckInOpen(false)
      load()
    } catch (reason) {
      setError(reason)
    }
  }

  async function act(path: string, body?: unknown) {
    setError(null)
    try {
      const response = await api<{ data: Issued | Stay | { checked_out?: boolean } }>(path, {
        method: 'POST',
        token: staffToken(),
        body: body === undefined ? undefined : JSON.stringify(body),
      })
      if (response.data && 'activation_code' in response.data) {
        setCodes([response.data])
      }
      setSelected(null)
      load()
    } catch (reason) {
      setError(reason)
    }
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <p className="eyebrow">Front desk</p>
          <h1>Guest stays</h1>
        </div>
        <div className="actions">
          <button className="btn btn-primary" type="button" onClick={() => setCheckInOpen(true)}>Check in</button>
          <button className="btn" type="button" onClick={() => setHistoryOpen(true)}>Stay history</button>
        </div>
      </div>
      <Notice error={error} />
      <div className="grid stats">
        <article className="card stat"><span className="muted">Available rooms</span><strong>{rooms.filter((room) => room.is_active && !occupied.has(room.id)).length}</strong></article>
        <article className="card stat"><span className="muted">Occupied rooms</span><strong>{occupied.size}</strong></article>
        <article className="card stat"><span className="muted">Active stays</span><strong>{stays.length}</strong></article>
      </div>
      <section className="card">
        <h2>Active stays</h2>
        {stays.length === 0 ? <p className="muted">No rooms are checked in.</p> : null}
        {stays.map((stay) => (
          <div key={stay.id} className="row">
            <div className="grow">
              <strong>Room {stay.room?.number}</strong>
              <p className="muted">{stay.stay_reference} · checkout {formatWhen(stay.expected_checkout_at)} · {stay.open_requests} open requests</p>
              <p>{stay.occupants.filter((row) => row.status === 'active').map((row) => row.guest_name).join(', ')}</p>
            </div>
            <Link className="btn" to={`/staff/requests?search=${stay.room?.number ?? ''}`}>Requests</Link>
            <button className="btn" type="button" onClick={() => setSelected(stay)}>Manage</button>
          </div>
        ))}
      </section>
      <section className="card">
        <h2>Rooms</h2>
        {rooms.map((room) => (
          <p key={room.id}>Room {room.number} · {occupied.has(room.id) ? 'Occupied' : room.is_active ? 'Available' : 'Inactive'}</p>
        ))}
      </section>

      {checkInOpen ? (
        <Modal title="Check in a stay" onClose={() => setCheckInOpen(false)}>
          <form onSubmit={(event) => void checkIn(event)}>
            <label className="field"><span>Room</span>
              <select value={roomId} onChange={(event) => setRoomId(event.target.value)} required>
                <option value="">Choose a room</option>
                {rooms.filter((room) => room.is_active).map((room) => (
                  <option key={room.id} value={room.id}>Room {room.number}{occupied.has(room.id) ? ' · occupied' : ''}</option>
                ))}
              </select>
            </label>
            <label className="field"><span>Expected checkout</span><input type="datetime-local" value={checkoutAt} onChange={(event) => setCheckoutAt(event.target.value)} required /></label>
            <label className="field"><span>Occupants, one name per line</span><textarea value={names} onChange={(event) => setNames(event.target.value)} required /></label>
            <button className="btn btn-primary" type="submit">Activate stay</button>
          </form>
        </Modal>
      ) : null}

      {selected ? (
        <Modal title={`Room ${selected.room?.number}`} onClose={() => setSelected(null)}>
          <p>{selected.stay_reference}</p>
          <p>Expected checkout {formatWhen(selected.expected_checkout_at)}</p>
          {selected.occupants.map((occupant) => (
            <div key={occupant.id} className="row">
              <span className="grow">{occupant.guest_name} · {occupant.status}</span>
              {occupant.status === 'active' ? (
                <>
                  <button className="btn" type="button" onClick={() => { if (window.confirm('Reissue this guest code? The previous unused code and session will stop working.')) void act(`/staff/occupants/${occupant.id}/reissue`) }}>Reissue code</button>
                  <button className="btn" type="button" onClick={() => { if (window.confirm('Check out this occupant?')) void act(`/staff/occupants/${occupant.id}/checkout`) }}>Check out</button>
                </>
              ) : null}
            </div>
          ))}
          <label className="field"><span>Add occupant</span><input value={extraName} onChange={(event) => setExtraName(event.target.value)} /></label>
          <button className="btn" type="button" disabled={!extraName.trim()} onClick={() => void act(`/staff/stays/${selected.id}/occupants`, { guest_name: extraName.trim() })}>Add occupant</button>
          <label className="field"><span>Extend checkout</span><input type="datetime-local" value={checkoutAt} onChange={(event) => setCheckoutAt(event.target.value)} /></label>
          <button className="btn" type="button" onClick={() => void act(`/staff/stays/${selected.id}/extend`, { expected_checkout_at: new Date(checkoutAt).toISOString() })}>Extend stay</button>
          <button className="btn btn-primary" type="button" onClick={() => { if (window.confirm('Check out this stay? Guest sessions and unused codes will end. Request history is kept.')) void act(`/staff/stays/${selected.id}/checkout`) }}>Check out stay</button>
        </Modal>
      ) : null}

      {codes ? (
        <Modal title="Give these codes to the guests" onClose={() => setCodes(null)}>
          <p>Each code is shown once. It cannot be displayed again.</p>
          {codes.map((row) => (
            <p key={row.occupant_id}><strong>{row.guest_name}</strong> · {row.activation_code}</p>
          ))}
        </Modal>
      ) : null}

      {historyOpen ? (
        <Modal title="Stay history" onClose={() => setHistoryOpen(false)}>
          {history.length === 0 ? <p>No closed stays yet.</p> : null}
          {history.map((stay) => (
            <p key={stay.id}>Room {stay.room?.number} · {stay.stay_reference} · {stay.status} · {stay.checked_out_at ? formatWhen(stay.checked_out_at) : ''}</p>
          ))}
        </Modal>
      ) : null}
    </div>
  )
}
