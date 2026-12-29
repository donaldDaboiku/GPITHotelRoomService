import { useState, type FormEvent } from 'react'
import { api } from '../api/client'
import { Notice } from '../components/ui'

export function DemoForm({ intent }: { intent: 'demo' | 'contact' }) {
  const [error, setError] = useState<unknown>(null)
  const [done, setDone] = useState('')
  const [busy, setBusy] = useState(false)

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    const data = new FormData(form)
    const email = String(data.get('email') ?? '')
    if (!email.includes('@')) {
      setError(new Error('Enter a valid email address.'))
      return
    }
    setBusy(true)
    setError(null)
    try {
      const body = await api<{ message: string }>('/demo-requests', {
        method: 'POST',
        body: JSON.stringify({
          intent,
          name: data.get('name'),
          hotel_name: data.get('hotel_name'),
          email,
          phone: data.get('phone') || null,
          city: data.get('city') || null,
          message: data.get('message') || null,
          company_website: data.get('company_website') || '',
        }),
      })
      setDone(body.message)
      form.reset()
    } catch (reason) {
      setError(reason)
    } finally {
      setBusy(false)
    }
  }

  return (
    <form className="site-form" onSubmit={(event) => void submit(event)}>
      <Notice error={error} />
      {done ? <p className="notice" role="status">{done}</p> : null}
      <label className="field"><span>Your name</span><input name="name" autoComplete="name" required maxLength={120} /></label>
      <label className="field"><span>Hotel name</span><input name="hotel_name" required maxLength={160} /></label>
      <label className="field"><span>Email</span><input name="email" type="email" autoComplete="email" required maxLength={160} /></label>
      <label className="field"><span>Phone</span><input name="phone" type="tel" autoComplete="tel" maxLength={40} /></label>
      <label className="field"><span>City</span><input name="city" maxLength={120} /></label>
      <label className="field"><span>Message</span><textarea name="message" rows={4} maxLength={2000} /></label>
      <label className="site-hp" aria-hidden="true">
        <span>Company website</span>
        <input name="company_website" tabIndex={-1} autoComplete="off" aria-hidden="true" />
      </label>
      <button className="site-cta" type="submit" disabled={busy}>{intent === 'demo' ? 'Request a Demo' : 'Send message'}</button>
    </form>
  )
}
