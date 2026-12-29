import type { ReactNode } from 'react'
import CalendarLeaf from './CalendarLeaf'
import InfoTip from './InfoTip'
import { useTranslations } from '../useTranslations'

/**
 * My people with nobody on it yet: what the page does for you, and the one
 * button that starts it (docs/features/my-people.md).
 *
 * For a guest and for somebody signed in with an empty list, who need the same
 * thing told. It was a login wall and a grey line until 2026-12-29, while the
 * home page's "whose birthday is next" sends people here.
 *
 * The days before a birthday are the shipped `reminders.lead_days` (30, 15, 2)
 * and the ideas ride on the fifteen-day mail: SendOccasionReminders. Change the
 * windows there and these words change with them.
 */
export default function PeopleStart({ action }: { action: ReactNode }) {
    const { t } = useTranslations()

    return (
        <section aria-labelledby="people-start" className="mt-6 grid items-center gap-x-12 gap-y-10 sm:mt-8 lg:grid-cols-2">
            <div className="min-w-0">
                {/* A step below the page's own title above it, which is `lg` in PageHeader. */}
                <h2 id="people-start" className="gc-display text-xl sm:text-2xl">
                    {t('people.start_title')}
                </h2>
                {/* The (i) breaks out under the sentence it belongs to. */}
                <div className="mt-3 max-w-xl text-lg">
                    {t('people.start_lead')}
                    <InfoTip>{t('people.start_tip')}</InfoTip>
                </div>
                <div className="mt-6">{action}</div>
                <p className="mt-3 text-sm text-ink-soft">{t('people.start_private')}</p>
            </div>

            {/* An example, and it says so. The words beside it tell the same. */}
            <figure aria-hidden="true" className="min-w-0 justify-self-center">
                <div className="gc-dates">
                    <CalendarLeaf date="01-18">{t('people.start_sample')}</CalendarLeaf>
                    <CalendarLeaf date="03-09">Karim</CalendarLeaf>
                    <CalendarLeaf date="05-27">Noor</CalendarLeaf>
                </div>
                <figcaption className="mt-6 text-center text-sm text-ink-soft">{t('people.start_example')}</figcaption>
            </figure>
        </section>
    )
}
