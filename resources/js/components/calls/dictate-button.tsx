import { ChevronDown, Mic, MicOff } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { DICTATION_LANGUAGES, useDictation } from '@/hooks/use-dictation';
import type { DictationLanguage } from '@/hooks/use-dictation';
import { cn } from '@/lib/utils';

/**
 * A microphone button beside a notes box: speak, and the words are typed in.
 * Hidden in browsers that cannot do voice typing.
 */
export function DictateButton({
    onText,
    className,
}: {
    onText: (text: string) => void;
    className?: string;
}) {
    const dictation = useDictation(onText);

    if (!dictation.supported) {
        return null;
    }

    const languageLabel =
        DICTATION_LANGUAGES.find((l) => l.value === dictation.language)
            ?.label ?? 'English';

    return (
        <div className={cn('flex flex-col items-start gap-1', className)}>
            <div className="flex items-center">
                <Button
                    type="button"
                    size="sm"
                    variant={dictation.listening ? 'default' : 'outline'}
                    className="rounded-r-none"
                    aria-pressed={dictation.listening}
                    onClick={
                        dictation.listening ? dictation.stop : dictation.start
                    }
                >
                    {dictation.listening ? <MicOff /> : <Mic />}
                    {dictation.listening ? 'Stop' : 'Speak'}
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="-ml-px rounded-l-none px-2"
                            aria-label={`Voice typing language: ${languageLabel}`}
                        >
                            <span className="max-w-16 truncate text-xs">
                                {languageLabel.split(' ')[0]}
                            </span>
                            <ChevronDown />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="start">
                        <DropdownMenuLabel>
                            Language you speak
                        </DropdownMenuLabel>
                        <DropdownMenuRadioGroup
                            value={dictation.language}
                            onValueChange={(v) =>
                                dictation.setLanguage(v as DictationLanguage)
                            }
                        >
                            {DICTATION_LANGUAGES.map((l) => (
                                <DropdownMenuRadioItem
                                    key={l.value}
                                    value={l.value}
                                >
                                    {l.label}
                                </DropdownMenuRadioItem>
                            ))}
                        </DropdownMenuRadioGroup>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
            {dictation.listening && (
                <p className="text-xs text-tide-ink" role="status">
                    Listening… speak your note, then press Stop.
                </p>
            )}
            {dictation.error && (
                <p className="text-xs text-coral-ink" role="alert">
                    {dictation.error}
                </p>
            )}
        </div>
    );
}
