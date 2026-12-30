import type { ReactNode } from 'react'
import { MarketingLayout } from './MarketingLayout'
import { usePageMeta } from './usePageMeta'

const effective = '30 December 2026'

// A string is a paragraph; an array of strings is a bulleted list.
export type LegalSection = [heading: string, ...blocks: (string | string[])[]]

export function ContactLinks() {
  return (
    <>
      Email <a href="mailto:info@gitsystemng.com">info@gitsystemng.com</a> or call <a href="tel:+2348100197402">0810 019 7402</a>
    </>
  )
}

export function LegalPage({ title, description, intro, outro, sections }: { title: string; description: string; intro: ReactNode; outro?: ReactNode; sections: LegalSection[] }) {
  usePageMeta(`${title} | GPIT Hotel Room Service`, description)

  return (
    <MarketingLayout>
      <article className="site-wrap site-page legal-page">
        <p className="site-kicker">Legal</p>
        <h1>{title}</h1>
        <p>Effective and last updated: {effective}</p>
        <div>{intro}</div>
        <nav aria-label="On this page">
          <ol>{sections.map(([heading], i) => <li key={heading}><a href={`#s${i + 1}`}>{heading}</a></li>)}</ol>
        </nav>
        {sections.map(([heading, ...blocks], i) => (
          <section key={heading} id={`s${i + 1}`}>
            <h2>{i + 1}. {heading}</h2>
            {blocks.map((block) => typeof block === 'string'
              ? <p key={block}>{block}</p>
              : <ul key={block[0]}>{block.map((item) => <li key={item}>{item}</li>)}</ul>)}
          </section>
        ))}
        <section>
          <h2>Contact us</h2>
          <p>GreenPasture Integrated Tech System (GPIT), operator of GPIT Hotel Room Service. <ContactLinks />.</p>
          {outro}
        </section>
      </article>
    </MarketingLayout>
  )
}
