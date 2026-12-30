import { Link, useLocation } from 'react-router-dom'

export function LegalBar({ newTab = false, guest = false }: { newTab?: boolean; guest?: boolean }) {
  const target = newTab ? { target: '_blank', rel: 'noopener' } : {}
  return (
    <div className="legal-bar">
      <p>© {new Date().getFullYear()} GreenPasture Integrated Tech System (GPIT). All rights reserved.</p>
      <nav aria-label="Legal">
        <Link to="/privacy" {...target}>Privacy Policy</Link>
        {guest ? null : <Link to="/terms" {...target}>Terms of Service</Link>}
        {guest || !newTab ? <Link to="/guest-terms" {...target}>Guest Terms</Link> : null}
      </nav>
    </div>
  )
}

// Marketing pages carry their own footer. In the app, links open in a new tab so staff and guests keep their place.
export function AppFooter() {
  const { pathname } = useLocation()
  const area = pathname.split('/')[1]
  if (!['staff', 'admin', 'platform', 'h'].includes(area)) return null
  const narrow = area === 'h' || pathname === '/staff/login'
  return <footer className={`app-footer no-print ${narrow ? 'guest-wrap' : 'wrap'}`}><LegalBar newTab guest={area === 'h'} /></footer>
}
