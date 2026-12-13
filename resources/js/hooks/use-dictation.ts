import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * Voice-to-text in the browser (the Web Speech API), for typing remarks by
 * speaking. Runs in Chrome, Edge and Android; elsewhere `supported` is false and
 * the button stays hidden. Nothing is recorded or stored by Irifly: the browser
 * turns speech into text and hands it back.
 */

type RecognitionResult = { isFinal: boolean; 0: { transcript: string } };

type RecognitionEvent = {
    resultIndex: number;
    results: ArrayLike<RecognitionResult>;
};

type Recognition = {
    lang: string;
    continuous: boolean;
    interimResults: boolean;
    start: () => void;
    stop: () => void;
    abort: () => void;
    onresult: ((event: RecognitionEvent) => void) | null;
    onerror: ((event: { error: string }) => void) | null;
    onend: (() => void) | null;
};

type RecognitionConstructor = new () => Recognition;

function recognitionClass(): RecognitionConstructor | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const w = window as unknown as {
        SpeechRecognition?: RecognitionConstructor;
        webkitSpeechRecognition?: RecognitionConstructor;
    };

    return w.SpeechRecognition ?? w.webkitSpeechRecognition ?? null;
}

export const DICTATION_LANGUAGES = [
    { value: 'en-IN', label: 'English' },
    { value: 'hi-IN', label: 'हिन्दी (Hindi)' },
    { value: 'gu-IN', label: 'ગુજરાતી (Gujarati)' },
    { value: 'mr-IN', label: 'मराठी (Marathi)' },
] as const;

export type DictationLanguage = (typeof DICTATION_LANGUAGES)[number]['value'];

const STORAGE_KEY = 'irifly.dictation-language';

function savedLanguage(): DictationLanguage {
    const saved =
        typeof window !== 'undefined'
            ? window.localStorage.getItem(STORAGE_KEY)
            : null;

    return (DICTATION_LANGUAGES.find((l) => l.value === saved)?.value ??
        'en-IN') as DictationLanguage;
}

/** Messages for the errors the browser reports, in plain words. */
const errorMessages: Record<string, string> = {
    'not-allowed':
        'Allow the microphone for this site in your browser to speak your notes.',
    'service-not-allowed':
        'Allow the microphone for this site in your browser to speak your notes.',
    'no-speech':
        'Nothing was heard. Try again a little closer to the microphone.',
    'audio-capture': 'No microphone was found.',
    network: 'Voice typing needs an internet connection.',
};

export function useDictation(onText: (text: string) => void) {
    const [listening, setListening] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [language, setLanguageState] = useState<DictationLanguage>('en-IN');
    // Both depend on the browser, so they are read after hydration: the page is
    // rendered on the server first, where there is no speech API or storage.
    const [supported, setSupported] = useState(false);
    const recognition = useRef<Recognition | null>(null);
    const onTextRef = useRef(onText);

    useEffect(() => {
        setSupported(recognitionClass() !== null);
        setLanguageState(savedLanguage());
    }, []);

    useEffect(() => {
        onTextRef.current = onText;
    }, [onText]);

    useEffect(() => () => recognition.current?.abort(), []);

    const stop = useCallback(() => {
        recognition.current?.stop();
    }, []);

    const start = useCallback(() => {
        const Recognition = recognitionClass();

        if (Recognition === null) {
            return;
        }

        recognition.current?.abort();
        const r = new Recognition();
        r.lang = language;
        r.continuous = true;
        r.interimResults = false;
        r.onresult = (event) => {
            for (let i = event.resultIndex; i < event.results.length; i++) {
                const result = event.results[i];

                if (result.isFinal) {
                    const text = result[0].transcript.trim();

                    if (text) {
                        onTextRef.current(text);
                    }
                }
            }
        };
        r.onerror = (event) => {
            if (event.error !== 'aborted') {
                setError(
                    errorMessages[event.error] ??
                        'Voice typing stopped. Try again.',
                );
            }
        };
        r.onend = () => setListening(false);
        recognition.current = r;
        setError(null);
        setListening(true);
        r.start();
    }, [language]);

    const setLanguage = useCallback((next: DictationLanguage) => {
        window.localStorage.setItem(STORAGE_KEY, next);
        recognition.current?.abort();
        setLanguageState(next);
    }, []);

    return {
        supported,
        listening,
        error,
        language,
        setLanguage,
        start,
        stop,
    };
}

/** Add dictated text to what is already typed, with a space between. */
export function appendDictation(current: string, spoken: string): string {
    const text = spoken.trim();

    if (!text) {
        return current;
    }

    if (!current.trim()) {
        return text.charAt(0).toUpperCase() + text.slice(1);
    }

    return /\s$/.test(current) ? current + text : `${current} ${text}`;
}
