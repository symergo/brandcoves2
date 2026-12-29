import ToolIcon from './ToolIcon'
import { useTranslations } from '../useTranslations'

/**
 * What the choice in the list wizard makes, drawn as the paper it becomes: a
 * wish list, ideas for somebody, a vote. The wish list is drawn as its maker
 * will see it: nothing struck through, because they never see what is taken.
 *
 * Replaced three cards under the form that explained the three choices above
 * them a second time (2026-12-29). One paper follows the choice, and the name
 * on it follows the name field, so the explanation is the thing itself.
 */
export default function KindPaper({ kind, title, className = '' }: { kind: 'mine' | 'for_someone' | 'group'; title: string; className?: string }) {
    const { t } = useTranslations()
    const body = { mine: 'lists.guest_mine_body', for_someone: 'lists.guest_other_body', group: 'wizard.kind_group_body' }[kind]
    const lines = kind === 'mine' ? 'home.send_list' : 'wizard.paper_idea'

    return (
        <div className={`flex-col items-center justify-center gap-7 bg-apricot px-6 py-9 ${className}`}>
            {/* Decoration: the choice and the line below say the same in words. */}
            <div aria-hidden="true">
                {kind === 'group' ? (
                    <div className="gc-votes gc-paper-wide">
                        {[4, 2, 1].map((votes, i) => (
                            <span key={votes}>
                                <b>{t(`home.send_group_${i + 1}`)}</b>
                                <em>
                                    {Array.from({ length: votes }, (_, dot) => (
                                        <ToolIcon key={dot} name="heart" className="h-4 w-4 fill-current" />
                                    ))}
                                </em>
                            </span>
                        ))}
                    </div>
                ) : (
                    <div className="gc-paper gc-paper-wide">
                        {/* The clamp sits on an inner element: `.gc-paper b` sets its own display, which would undo it. */}
                        <b>
                            <em className="line-clamp-2 pb-1 break-words not-italic">{title}</em>
                        </b>
                        {[1, 2, 3].map((i) => (
                            <span key={i}>{t(`${lines}_${i}`)}</span>
                        ))}
                    </div>
                )}
            </div>
            <p className="max-w-xs text-center text-ink">{t(body)}</p>
        </div>
    )
}
