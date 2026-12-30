import { ContactLinks } from '../marketing/LegalPage'
import { MarketingLayout } from '../marketing/MarketingLayout'
import { DemoForm } from '../marketing/DemoForm'
import { usePageMeta } from '../marketing/usePageMeta'

export function ContactPage() {
  usePageMeta(
    'Contact | GPIT Hotel Room Service',
    'Contact GPIT Hotel Room Service about hotel guest service management.',
  )

  return (
    <MarketingLayout>
      <section className="site-wrap site-page">
        <p className="site-kicker">Contact</p>
        <h1>Talk to GPIT about your hotel.</h1>
        <p><ContactLinks />, or use this form for product questions or a demonstration request.</p>
        <DemoForm intent="contact" />
      </section>
    </MarketingLayout>
  )
}
