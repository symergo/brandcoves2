import { Head, Link, router } from '@inertiajs/react'
import { type ReactElement, useState } from 'react'
import VoucherLayout from '../../Layouts/VoucherLayout'
import { useTranslations } from '../../useTranslations'

interface Props {
    /** False when the button was used already, or the voucher is gone. */
    usable: boolean
    side: 'giver' | 'receiver' | null
    /** The other person: "your voucher for Lena" / "your voucher from Sam". */
    name: string | null
    /** This page's own signed address; the button posts to it. */
    confirmUrl: string
    signInUrl: string
}

/**
 * "Add to my vouchers", opened from the first voucher mail (owner,
 * 2026-12-26). One button, because mail scanners open every link in a mail
 * and must not sign anybody in; a person presses it.
 */
export default function Claim({ usable, side, name, confirmUrl, signInUrl }: Props) {
    const { t } = useTranslations()
    const [busy, setBusy] = useState(false)

    return (
        <>
            <Head title={t(side === 'receiver' ? 'vouchers.claim.title_receiver' : 'vouchers.claim.title')} />
            <div className="space-y-5">
                <h1 className="vc-condensed text-[48px] leading-none">{t(side === 'receiver' ? 'vouchers.claim.title_receiver' : 'vouchers.claim.title')}</h1>
                {usable ? (
                    <>
                        <p className="text-[17px] leading-snug text-[#c9c3b8]">
                            {t(side === 'giver' ? 'vouchers.claim.lead_giver' : 'vouchers.claim.lead_receiver', { name: name ?? '' })}
                        </p>
                        <button
                            type="button"
                            className="vc-btn vc-btn-red w-full"
                            disabled={busy}
                            onClick={() => {
                                setBusy(true)
                                router.post(confirmUrl, {}, { onFinish: () => setBusy(false) })
                            }}
                        >
                            {t(side === 'receiver' ? 'vouchers.claim.button_receiver' : 'vouchers.claim.button')}
                        </button>
                    </>
                ) : (
                    <>
                        <p className="text-[17px] leading-snug text-[#c9c3b8]">
                            {t('vouchers.claim.used')} {t('vouchers.claim.used_lead')}
                        </p>
                        <Link href={signInUrl} className="vc-btn vc-btn-chalk w-full">
                            {t('vouchers.claim.sign_in')}
                        </Link>
                    </>
                )}
            </div>
        </>
    )
}

Claim.layout = (page: ReactElement) => <VoucherLayout>{page}</VoucherLayout>
