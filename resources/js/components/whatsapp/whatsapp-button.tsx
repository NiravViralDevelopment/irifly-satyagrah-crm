import { router, useHttp, usePage } from '@inertiajs/react';
import { MessageCircle, Send } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { StatusBadge, TextArea } from '@/design-system';
import { formatPhoneIN } from '@/lib/format';
import { cn } from '@/lib/utils';
import { whatsappLink } from '@/lib/whatsapp';
import { compose, store } from '@/routes/whatsapp';
import type { ComposeTemplate } from '@/types/whatsapp';

type Subject = { kind: 'lead' | 'customer'; id: number; name: string };

/**
 * WhatsApp a lead or customer. With the group's WhatsApp Business account
 * connected, it opens a message box with the group's templates and sends from
 * the company number, logged on the timeline. Otherwise it opens a chat in the
 * salesperson's own WhatsApp, as before.
 */
export function WhatsAppButton({
    subject,
    mobile,
    variant = 'button',
    className,
    label = 'WhatsApp',
}: {
    subject: Subject;
    mobile: string;
    variant?: 'button' | 'icon';
    className?: string;
    label?: string;
}) {
    const whatsapp = usePage().props.whatsapp;
    const [open, setOpen] = useState(false);

    if (!whatsapp?.ready) {
        return variant === 'icon' ? (
            <Button variant="outline" asChild className={className}>
                <a
                    href={whatsappLink(mobile)}
                    target="_blank"
                    rel="noreferrer"
                    aria-label={`WhatsApp ${subject.name}`}
                >
                    <MessageCircle />
                </a>
            </Button>
        ) : (
            <Button variant="outline" asChild className={className}>
                <a href={whatsappLink(mobile)} target="_blank" rel="noreferrer">
                    <MessageCircle />
                    {label}
                </a>
            </Button>
        );
    }

    return (
        <>
            <Button
                variant="outline"
                className={className}
                onClick={() => setOpen(true)}
                aria-label={
                    variant === 'icon' ? `WhatsApp ${subject.name}` : undefined
                }
            >
                <MessageCircle />
                {variant === 'button' && label}
            </Button>
            {open && (
                <SendWhatsAppDialog
                    subject={subject}
                    mobile={mobile}
                    demo={whatsapp.demo}
                    onClose={() => setOpen(false)}
                />
            )}
        </>
    );
}

function SendWhatsAppDialog({
    subject,
    mobile,
    demo,
    onClose,
}: {
    subject: Subject;
    mobile: string;
    demo: boolean;
    onClose: () => void;
}) {
    const http = useHttp();
    const [templates, setTemplates] = useState<ComposeTemplate[] | null>(null);
    const [picked, setPicked] = useState<string | null>(null);
    const [body, setBody] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [sending, setSending] = useState(false);
    const { submit } = http;

    // Load the group's templates, already filled in for this person.
    useEffect(() => {
        let active = true;

        submit(
            compose({
                query: { subject_type: subject.kind, subject_id: subject.id },
            }),
        )
            .then((result) => {
                if (!active) {
                    return;
                }

                const list = (result as { templates: ComposeTemplate[] })
                    .templates;
                setTemplates(list);

                if (list[0]) {
                    setPicked(list[0].key);
                    setBody(list[0].body);
                }
            })
            .catch(() => active && setTemplates([]));

        return () => {
            active = false;
        };
        // Loads once per dialog.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const choose = (t: ComposeTemplate) => {
        setPicked(t.key);
        setBody(t.body);
    };

    const send = () => {
        if (body.trim() === '') {
            setError('Write the message to send.');

            return;
        }

        setSending(true);
        router.post(
            store().url,
            {
                subject_type: subject.kind,
                subject_id: subject.id,
                template_key: picked,
                body,
            },
            {
                preserveScroll: true,
                onSuccess: onClose,
                onError: (errors) =>
                    setError(errors.body ?? Object.values(errors)[0] ?? null),
                onFinish: () => setSending(false),
            },
        );
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="bg-surface sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        WhatsApp {subject.name}
                        {demo && <StatusBadge tone="amber">Demo</StatusBadge>}
                    </DialogTitle>
                    <DialogDescription>
                        {demo
                            ? `Demo account: the message is recorded on the timeline but not sent to ${formatPhoneIN(mobile)}.`
                            : `Sent from your company's WhatsApp number to ${formatPhoneIN(mobile)}, and logged on the timeline.`}
                    </DialogDescription>
                </DialogHeader>

                {templates === null ? (
                    <p className="text-sm text-ink-muted">Loading templates…</p>
                ) : (
                    <div className="flex flex-col gap-3">
                        {templates.length > 0 && (
                            <div
                                className="flex flex-wrap gap-1.5"
                                role="group"
                                aria-label="Templates"
                            >
                                {templates.map((t) => (
                                    <button
                                        key={t.key}
                                        type="button"
                                        onClick={() => choose(t)}
                                        aria-pressed={picked === t.key}
                                        className={cn(
                                            'rounded-full border px-3 py-1 text-xs transition-colors',
                                            picked === t.key
                                                ? 'border-tide bg-tide-soft text-tide-ink'
                                                : 'border-line text-ink-muted hover:bg-surface-sunken',
                                        )}
                                    >
                                        {t.name}
                                    </button>
                                ))}
                            </div>
                        )}
                        <TextArea
                            aria-label="Message"
                            rows={6}
                            maxLength={1000}
                            value={body}
                            onChange={(e) => {
                                setBody(e.target.value);
                                setError(null);
                            }}
                        />
                        <p className="text-xs text-ink-muted">
                            You can change the wording before sending.
                            {!demo &&
                                ' WhatsApp only delivers approved templates to customers who have not written to you in the last 24 hours.'}
                        </p>
                        {error && (
                            <p className="text-sm text-coral-ink" role="alert">
                                {error}
                            </p>
                        )}
                    </div>
                )}

                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button
                        onClick={send}
                        disabled={sending || templates === null}
                    >
                        <Send />
                        {sending ? 'Sending…' : demo ? 'Send (demo)' : 'Send'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
