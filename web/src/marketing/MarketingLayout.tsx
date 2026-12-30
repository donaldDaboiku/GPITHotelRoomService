import { useEffect, useState, type ReactNode } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { LegalBar } from '../components/AppFooter'

const links = [
  { to: '/', label: 'Home' },
  { to: '/#features', label: 'Features' },
  { to: '/#how', label: 'How It Works' },
  { to: '/#hotels', label: 'For Hotels' },
  { to: '/#about', label: 'About GPIT' },
  { to: '/contact', label: 'Contact' },
]

export function MarketingLayout({ children }: { children: ReactNode }) {
  const [open, setOpen] = useState(false)
  const { pathname, hash } = useLocation()

  useEffect(() => {
    if (hash) document.getElementById(hash.slice(1))?.scrollIntoView()
    else window.scrollTo(0, 0)
  }, [pathname, hash])

  return (
    <div className="site">
      <a className="skip" href="#main">Skip to content</a>
      <header className="site-header">
        <div className="site-wrap site-nav">
          <Link className="site-brand" to="/" aria-label="GPIT Hotel Room Service" onClick={() => setOpen(false)}>
            <img src="/gpithotelroomservice/logo-mark.webp" alt="" width={320} height={203} />
            <span><strong>GPIT</strong> Hotel Room Service</span>
          </Link>
          <button
            className="site-menu"
            type="button"
            aria-expanded={open}
            aria-controls="site-links"
            onClick={() => setOpen((value) => !value)}
          >
            {open ? 'Close' : 'Menu'}
          </button>
          <nav id="site-links" className={open ? 'site-links is-open' : 'site-links'} aria-label="Primary">
            {links.map((link) => (
              link.to.includes('#')
                ? <a key={link.to} href={link.to} onClick={() => setOpen(false)}>{link.label}</a>
                : <Link key={link.to} to={link.to} onClick={() => setOpen(false)}>{link.label}</Link>
            ))}
            <Link className="site-login" to="/staff/login" onClick={() => setOpen(false)}>Login</Link>
            <Link className="site-cta" to="/demo" onClick={() => setOpen(false)}>Request a Demo</Link>
          </nav>
        </div>
      </header>
      <main id="main">{children}</main>
      <footer className="site-footer">
        <div className="site-wrap site-footer-grid">
          <div>
            <strong>GPIT Hotel Room Service</strong>
            <p>Smart Hotel Services. Simplified.</p>
          </div>
          <nav aria-label="Footer">
            <Link to="/">Home</Link>
            <Link to="/#features">Features</Link>
            <Link to="/#how">How It Works</Link>
            <Link to="/contact">Contact</Link>
          </nav>
        </div>
        <div className="site-wrap site-legal"><LegalBar /></div>
      </footer>
    </div>
  )
}
