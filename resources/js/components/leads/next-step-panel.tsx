import { useHttp } from '@inertiajs/react';
import { MessageCircle, RefreshCw, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { CopyButton } from '@/components/campaigns/copy-button';
import { Button } from '@/components/ui/button';
import { Panel } from '@/design-system';
import { whatsappLink } from '@/lib/whatsapp';
import { suggestion as suggestionRoute } from '@/routes/leads';

type Suggestion = {
    source: 'ai' | 'rules';
    step: string;
    why: string;
    message: string | null;
    /** Why the AI could not answer, when the rules stood in. */
    notice: string | null;
};

/**
 * "Suggest next step": Claude reads the lead's history and suggests what to do
 * and a message to send. Without AI on the server, the CRM's own rules answer.
 */
export function NextStepPanel({
    leadId,
    mobile,
}: {
    leadId: number;
    mobile: string;
}) {
    const { submit, processing } = useHttp();
    const [result, setResult] = useState<Suggestion | null>(null);
    const [failed, setFailed] = useState(false);

    const ask = async () => {
        setFailed(false);

        try {
            setResult((await submit(suggestionRoute(leadId))) as Suggestion);
        } catch {
            setFailed(true);
        }
    };

    return (
        <Panel
            title="Next step"
            bodyClassName="flex flex-col gap-3 px-4 py-3"
            actions={
                result && (
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={ask}
                        disabled={processing}
                        aria-label="Suggest again"
                    >
                        <RefreshCw
                            className={processing ? 'animate-spin' : ''}
                        />
                    </Button>
                )
            }
        >
            {!result ? (
                <>
                    <p className="text-sm text-ink-muted">
                        Not sure what to do with this lead? Get a suggestion
                        from its calls, visits and timeline.
                    </p>
                    <Button
                        variant="outline"
                        onClick={ask}
                        disabled={processing}
                        className="self-start"
                    >
                        <Sparkles />
                        {processing ? 'Thinking...' : 'Suggest next step'}
                    </Button>
                    {failed && (
                        <p className="text-sm text-coral-ink" role="alert">
                            The suggestion could not be loaded. Try again.
                        </p>
                    )}
                </>
            ) : (
                <>
                    <div>
                        <p className="text-sm font-medium text-ink">
                            {result.step}
                        </p>
                        {result.why && (
                            <p className="mt-1 text-[13px] text-ink-muted">
                                {result.why}
                            </p>
                        )}
                    </div>
                    {result.message && (
                        <div className="rounded-md border border-line bg-surface-sunken p-3">
                            <p className="text-xs font-medium text-ink-muted">
                                Message to send
                            </p>
                            <p className="mt-1 text-sm whitespace-pre-line text-ink">
                                {result.message}
                            </p>
                            <div className="mt-2 flex flex-wrap gap-2">
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={whatsappLink(
                                            mobile,
                                            result.message,
                                        )}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <MessageCircle />
                                        WhatsApp
                                    </a>
                                </Button>
                                <CopyButton
                                    text={result.message}
                                    label="Copy"
                                />
                            </div>
                        </div>
                    )}
                    <p className="flex items-center gap-1 text-xs text-ink-muted">
                        <Sparkles className="size-3" aria-hidden="true" />
                        {result.source === 'ai'
                            ? 'Suggested by AI from this lead’s history. Check it before you act.'
                            : (result.notice ??
                              'From the CRM’s rules. Add an Anthropic key on the server for AI suggestions with a ready message.')}
                    </p>
                </>
            )}
        </Panel>
    );
}
