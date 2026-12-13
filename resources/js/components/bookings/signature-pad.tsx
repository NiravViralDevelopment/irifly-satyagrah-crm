import { Eraser } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';

/**
 * A box to draw a signature in with a finger, pen or mouse. Reports the
 * drawing as a PNG data URL after each stroke, or null once cleared.
 */
export function SignaturePad({
    onChange,
    invalid = false,
}: {
    onChange: (png: string | null) => void;
    invalid?: boolean;
}) {
    const canvas = useRef<HTMLCanvasElement>(null);
    const drawing = useRef(false);
    const last = useRef<{ x: number; y: number } | null>(null);
    const [empty, setEmpty] = useState(true);

    // Size the drawing surface to the box, sharp on high-density screens.
    useEffect(() => {
        const c = canvas.current;

        if (!c) {
            return;
        }

        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        const { width, height } = c.getBoundingClientRect();
        c.width = Math.round(width * ratio);
        c.height = Math.round(height * ratio);
        const ctx = c.getContext('2d');

        if (ctx) {
            ctx.scale(ratio, ratio);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.lineWidth = 2.2;
            ctx.strokeStyle = '#0b1f3a';
        }
    }, []);

    const point = (e: React.PointerEvent<HTMLCanvasElement>) => {
        const r = e.currentTarget.getBoundingClientRect();

        return { x: e.clientX - r.left, y: e.clientY - r.top };
    };

    const line = (to: { x: number; y: number }) => {
        const ctx = canvas.current?.getContext('2d');
        const from = last.current ?? to;

        if (!ctx) {
            return;
        }

        ctx.beginPath();
        ctx.moveTo(from.x, from.y);
        ctx.lineTo(to.x + (from === to ? 0.1 : 0), to.y);
        ctx.stroke();
        last.current = to;
    };

    const clear = () => {
        const c = canvas.current;
        c?.getContext('2d')?.clearRect(0, 0, c.width, c.height);
        setEmpty(true);
        onChange(null);
    };

    return (
        <div className="flex flex-col gap-2">
            <div
                className={`relative rounded-md border bg-white ${invalid ? 'border-coral' : 'border-line-strong'}`}
            >
                <canvas
                    ref={canvas}
                    aria-label="Signature box. Draw your signature here."
                    role="img"
                    className="block h-44 w-full cursor-crosshair touch-none"
                    onPointerDown={(e) => {
                        e.currentTarget.setPointerCapture(e.pointerId);
                        drawing.current = true;
                        last.current = null;
                        line(point(e));
                    }}
                    onPointerMove={(e) => {
                        if (drawing.current) {
                            line(point(e));
                        }
                    }}
                    onPointerUp={() => {
                        if (!drawing.current) {
                            return;
                        }

                        drawing.current = false;
                        last.current = null;
                        setEmpty(false);
                        onChange(
                            canvas.current?.toDataURL('image/png') ?? null,
                        );
                    }}
                    onPointerCancel={() => {
                        drawing.current = false;
                        last.current = null;
                    }}
                />
                {empty && (
                    <span className="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-ink-muted">
                        Sign here
                    </span>
                )}
                <span className="pointer-events-none absolute right-4 bottom-8 left-4 border-b border-dashed border-line-strong" />
            </div>
            <div>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={clear}
                    disabled={empty}
                >
                    <Eraser />
                    Clear and sign again
                </Button>
            </div>
        </div>
    );
}
