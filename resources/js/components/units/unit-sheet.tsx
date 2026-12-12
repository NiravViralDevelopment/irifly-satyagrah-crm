import { Link } from '@inertiajs/react';
import { ExternalLink, Handshake } from 'lucide-react';
import { DetailList } from '@/components/activity/detail-list';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { StatusBadge } from '@/design-system';
import { formatINR } from '@/lib/format';
import { floorLabel } from '@/lib/unit-grid';
import type { GridUnit } from '@/lib/unit-grid';
import { index as bookingsIndex, show as bookingShow } from '@/routes/bookings';
import { show as propertyShow } from '@/routes/properties';
import type { Tone } from '@/types/crm';

const tones: Record<string, Tone> = {
    available: 'tide',
    booked: 'amber',
    sold: 'shoal',
    rented: 'shoal',
    withdrawn: 'neutral',
};

/** A unit's details, with the way to its listing and, if free, to a sale. */
export function UnitSheet({
    unit,
    statusLabel,
    canSell,
    onClose,
}: {
    unit: GridUnit | null;
    statusLabel: string;
    canSell: boolean;
    onClose: () => void;
}) {
    return (
        <Sheet open={unit !== null} onOpenChange={(open) => !open && onClose()}>
            <SheetContent
                side="right"
                className="w-full gap-0 overflow-y-auto bg-surface p-0 sm:max-w-md"
            >
                {unit && (
                    <>
                        <SheetHeader className="border-b border-line px-6 py-4">
                            <SheetTitle className="flex items-center gap-2 text-base font-semibold text-ink">
                                Unit {unit.number}
                                <StatusBadge tone={tones[unit.status]}>
                                    {statusLabel}
                                </StatusBadge>
                            </SheetTitle>
                            <SheetDescription className="text-sm text-ink-muted">
                                {unit.name}, {unit.reference}
                            </SheetDescription>
                        </SheetHeader>
                        <DetailList
                            items={[
                                {
                                    label: 'Type',
                                    value: unit.bedrooms
                                        ? `${unit.bedrooms} BHK ${unit.type.toLowerCase()}`
                                        : unit.type,
                                },
                                {
                                    label: 'Price',
                                    value:
                                        unit.price > 0
                                            ? formatINR(unit.price)
                                            : 'Not set',
                                },
                                {
                                    label: 'Area',
                                    value: unit.area ?? 'Not set',
                                },
                                {
                                    label: 'Floor',
                                    value:
                                        unit.floor === null
                                            ? 'Not set'
                                            : floorLabel(unit.floor),
                                },
                                {
                                    label: 'Facing',
                                    value: unit.facing ?? 'Not set',
                                },
                                ...(unit.customer
                                    ? [
                                          {
                                              label:
                                                  unit.status === 'rented'
                                                      ? 'Tenant'
                                                      : 'Customer',
                                              value: unit.customer,
                                          },
                                      ]
                                    : []),
                            ]}
                        />
                        <div className="flex flex-col gap-2 border-t border-line px-6 py-4">
                            {unit.sale && (
                                <Button variant="outline" asChild>
                                    <Link href={bookingShow(unit.sale.id).url}>
                                        <Handshake />
                                        Open sale {unit.sale.reference}
                                    </Link>
                                </Button>
                            )}
                            {canSell &&
                                unit.status === 'available' &&
                                !unit.sale && (
                                    <Button asChild>
                                        <Link
                                            href={
                                                bookingsIndex({
                                                    query: {
                                                        new: '1',
                                                        unit: String(unit.id),
                                                    },
                                                }).url
                                            }
                                        >
                                            <Handshake />
                                            Record a sale for this unit
                                        </Link>
                                    </Button>
                                )}
                            <Button variant="outline" asChild>
                                <Link href={propertyShow(unit.id).url}>
                                    <ExternalLink />
                                    Open the unit's listing
                                </Link>
                            </Button>
                        </div>
                    </>
                )}
            </SheetContent>
        </Sheet>
    );
}
