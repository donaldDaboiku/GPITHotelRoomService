import { useEffect } from 'react'
import { Link } from 'react-router-dom'
import { MarketingLayout } from '../marketing/MarketingLayout'
import { usePageMeta } from '../marketing/usePageMeta'
import '../marketing/landing.css'

const features = [
  { title: 'Food and Drinks Requests', text: 'Guests order from the hotel menu on the room service page.' },
  { title: 'Towels and Toiletries', text: 'Housekeeping items can be requested without calling reception.' },
  { title: 'Housekeeping Requests', text: 'Guests can ask for cleaning, linen, and related room services.' },
  { title: 'Room Maintenance and Fault Reporting', text: 'Guests report repairs so maintenance staff can see the request.' },
  { title: 'Guest Support', text: 'Guests can send a note to reception from the same hotel page.' },
  { title: 'Request Status Tracking', text: 'Guests can follow the status of requests made during their stay.' },
  { title: 'Centralised Hotel Dashboard', text: 'Hotel teams see incoming requests and update progress in one place.' },
  { title: 'Room-Based QR Codes', text: 'Each room has its own QR identity that opens that room’s guest page.' },
]

const problems = [
  'Repeated calls to reception.',
  'Guest requests communicated through multiple channels.',
  'Difficulty tracking pending requests.',
  'Delayed communication between departments.',
  'Manual request coordination.',
]

const ownerPoints = [
  'Manage incoming guest requests.',
  'Organise service categories.',
  'Monitor request progress.',
  'Coordinate hotel service teams.',
  'Improve visibility of guest requests.',
  'Manage hotel rooms and their QR identities.',
]

const hotelTypes = ['Luxury Hotels', 'Boutique Hotels', 'Business Hotels', 'Resorts', 'Guest Houses', 'Serviced Apartments']

const faqs = [
  { q: 'What is GPIT Hotel Room Service?', a: 'GPIT Hotel Room Service is hotel guest service software from GreenPasture Integrated Tech System. Guests request services from their room, and hotel staff manage those requests in one platform.' },
  { q: 'How do guests access the platform?', a: 'A guest scans the QR code in the room. The code identifies the hotel and room. Reception check-in and a one-time activation code then authorize the guest for that stay.' },
  { q: 'Do guests need to download an application?', a: 'No. The guest page opens in the phone browser. No guest account and no installed app are required.' },
  { q: 'Can each hotel use its own logo?', a: 'Yes. Each hotel can display its own logo, hotel name, welcome message, and guest information. Custom hotel colour themes are not part of the current product.' },
  { q: 'How are room QR codes associated with rooms?', a: 'When a hotel administrator creates a room, the system issues one active QR code for that room. The code opens that hotel and room only.' },
  { q: 'Can hotel staff manage requests?', a: 'Yes. Authorized hotel staff can view incoming requests, update status, and coordinate the work from the hotel dashboard.' },
  { q: 'Which types of hotels can use GPIT Hotel Room Service?', a: 'The platform is built for participating hotels of different sizes, including luxury, boutique, business hotels, resorts, guest houses, and serviced apartments.' },
  { q: 'How can my hotel get started?', a: 'Request a demo. After GPIT registers the hotel, the hotel administrator can add rooms, print QR cards, and reception can check guests in.' },
]

export function LandingPage() {
  usePageMeta(
    'GPIT Hotel Room Service | Smart Hotel Guest Service Management',
    'Modernise hotel guest services with GPIT Hotel Room Service. Enable QR-based guest requests, housekeeping, food and drinks requests, maintenance reporting and centralised service management.',
  )

  useEffect(() => {
    const nodes = document.querySelectorAll('.site-reveal')
    const reduceMotion = typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    if (reduceMotion || typeof IntersectionObserver === 'undefined') {
      nodes.forEach((node) => node.classList.add('is-visible'))
      return
    }
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) entry.target.classList.add('is-visible')
      })
    }, { threshold: 0.16 })
    nodes.forEach((node) => observer.observe(node))
    return () => observer.disconnect()
  }, [])

  return (
    <MarketingLayout>
      <script type="application/ld+json">{JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'SoftwareApplication',
        name: 'GPIT Hotel Room Service',
        applicationCategory: 'BusinessApplication',
        operatingSystem: 'Web',
        description: 'Hotel guest service management software with room QR codes and a central hotel dashboard.',
        offers: { '@type': 'Offer', availability: 'https://schema.org/OnlineOnly' },
      })}</script>

      <section className="site-hero">
        <div className="site-wrap site-hero-grid">
          <div>
            <p className="site-kicker">GPIT Hotel Room Service</p>
            <h1>Better Guest Experiences. Smarter Hotel Operations.</h1>
            <p>Transform how your hotel delivers guest services. With GPIT Hotel Room Service, guests can conveniently request food, drinks, housekeeping, toiletries and maintenance assistance directly from their rooms using a simple QR code. Reception check-in and an activation code authorize the stay.</p>
            <div className="site-actions">
              <Link className="site-cta" to="/demo">Request a Demo</Link>
              <a className="site-ghost site-ghost-light" href="#features">Explore Features</a>
            </div>
            <p className="site-caption">Your Hotel. Your Brand. Powered by GPIT.</p>
          </div>
          <div className="site-hero-visual">
            <img src="/marketing/hero-hotel-room.webp" alt="Premium hotel room prepared for an arriving guest" width={1600} height={900} />
            <div className="site-phone" aria-hidden="true">
              <div className="site-phone-bar" />
              <p className="site-phone-hotel">Harbour Hotel</p>
              <strong>Room 204</strong>
              <span>Food and drinks</span>
              <span>Housekeeping</span>
              <span>Maintenance</span>
              <div className="site-qr" />
            </div>
          </div>
        </div>
      </section>

      <section className="site-section site-reveal">
        <div className="site-wrap">
          <p className="site-kicker">The problem</p>
          <h2>Traditional Guest Service Deserves a Smarter Approach.</h2>
          <p>Many hotels still coordinate guest requests by phone, paper, and informal messages. That makes it harder to see what is pending and which team should respond.</p>
          <ul className="site-list">
            {problems.map((item) => <li key={item}>{item}</li>)}
          </ul>
          <p>GPIT Hotel Room Service gives the hotel one place to receive, track, and update those requests.</p>
        </div>
      </section>

      <section id="features" className="site-section site-section-alt site-reveal">
        <div className="site-wrap">
          <p className="site-kicker">Features</p>
          <h2>Everything Your Guests Need, in One Place.</h2>
          <div className="site-cards">
            {features.map((feature) => (
              <article key={feature.title} className="site-card">
                <span className="site-icon" aria-hidden="true" />
                <h3>{feature.title}</h3>
                <p>{feature.text}</p>
              </article>
            ))}
          </div>
        </div>
      </section>

      <section id="how" className="site-section site-reveal">
        <div className="site-wrap">
          <p className="site-kicker">How it works</p>
          <h2>Simple for Guests. Organised for Hotel Teams.</h2>
          <ol className="site-steps">
            <li><strong>Scan</strong><span>The guest scans the QR code provided in the hotel room. The code identifies that room.</span></li>
            <li><strong>Request</strong><span>After reception check-in and the activation code, the guest opens the hotel-branded service page and selects the required service.</span></li>
            <li><strong>Receive</strong><span>The hotel team receives the service request through its management platform.</span></li>
            <li><strong>Serve</strong><span>Hotel staff process the request and update its status.</span></li>
          </ol>
          <a className="site-ghost" href="#demo">See How It Works</a>
        </div>
      </section>

      <section id="hotels" className="site-section site-section-alt site-reveal">
        <div className="site-wrap site-split">
          <div>
            <p className="site-kicker">For hotels</p>
            <h2>More Control. Better Organised Guest Services.</h2>
            <p>Hotel managers can see guest requests as they arrive and keep rooms, services, and staff work in one system.</p>
            <ul className="site-list">
              {ownerPoints.map((item) => <li key={item}>{item}</li>)}
            </ul>
          </div>
          <img src="/marketing/hotel-lobby.webp" alt="Quiet hotel lobby prepared for guest arrivals" width={1400} height={788} loading="lazy" />
        </div>
      </section>

      <section className="site-section site-reveal">
        <div className="site-wrap site-split">
          <div className="site-guest-mock">
            <p className="site-kicker">Harbour Hotel</p>
            <h3>Welcome to Harbour Hotel</h3>
            <p>Room 204</p>
            <div className="site-mock-tiles">
              <span>Food and drinks</span>
              <span>Housekeeping</span>
              <span>Maintenance</span>
              <span>Reception</span>
            </div>
            <small>Powered by GPIT</small>
          </div>
          <div>
            <p className="site-kicker">Your hotel, your brand</p>
            <h2>Your Hotel Identity. Our Technology.</h2>
            <p>Every hotel is unique. GPIT Hotel Room Service allows each participating hotel to maintain its own guest-facing identity.</p>
            <p>Display your hotel logo, hotel name, welcome message and guest information on the guest service experience.</p>
            <p>Your guests interact with your hotel brand, while GPIT provides the technology powering the service.</p>
          </div>
        </div>
      </section>

      <section className="site-section site-section-alt site-reveal">
        <div className="site-wrap">
          <p className="site-kicker">Built for hospitality</p>
          <h2>Hospitality Technology for Hotels of Different Sizes.</h2>
          <div className="site-types">
            {hotelTypes.map((type) => <article key={type}>{type}</article>)}
          </div>
        </div>
      </section>

      <section id="demo" className="site-section site-reveal">
        <div className="site-wrap">
          <p className="site-kicker">Product demonstration</p>
          <h2>See GPIT Hotel Room Service in Action.</h2>
          <div className="site-demo-placeholder">
            <p className="site-kicker">Demonstration placeholder</p>
            <p>A recorded demonstration is not available yet. This placeholder stands in for a future walkthrough of QR scanning, the guest service page, request submission, the hotel dashboard, and status updates.</p>
            <img src="/marketing/hotel-housekeeping.webp" alt="Hotel towels and toiletries prepared for housekeeping service" width={1000} height={750} loading="lazy" />
          </div>
        </div>
      </section>

      <section id="about" className="site-section site-section-alt site-reveal">
        <div className="site-wrap">
          <p className="site-kicker">About GPIT</p>
          <h2>Your Hotel. Your Brand. One Smart Service Platform.</h2>
          <p>GPIT Hotel Room Service is developed by GreenPasture Integrated Tech System. The product helps hotels organise guest service requests without asking guests to install an app.</p>
        </div>
      </section>

      <section className="site-section site-reveal">
        <div className="site-wrap">
          <p className="site-kicker">FAQ</p>
          <h2>Questions hotel teams ask.</h2>
          <div className="site-faq">
            {faqs.map((item) => (
              <details key={item.q}>
                <summary>{item.q}</summary>
                <p>{item.a}</p>
              </details>
            ))}
          </div>
        </div>
      </section>

      <section className="site-final">
        <div className="site-wrap">
          <h2>Ready to Give Your Guests a Smarter Hotel Experience?</h2>
          <p>Discover how GPIT Hotel Room Service can help your hotel modernise guest service requests.</p>
          <div className="site-actions">
            <Link className="site-cta" to="/demo">Request a Demo</Link>
            <Link className="site-ghost site-ghost-light" to="/contact">Contact Us</Link>
          </div>
        </div>
      </section>
    </MarketingLayout>
  )
}
