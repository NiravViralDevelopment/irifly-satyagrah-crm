import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { BookingFormDocument } from '@/components/bookings/booking-form-document';
import type { BookingFormProps } from '@/components/bookings/booking-form-document';
import { Button } from '@/components/ui/button';
import { show as bookingShow } from '@/routes/bookings';

/** The booking form for a sale, filled in from the record, ready to print and sign. */
export default function BookingPrint(props: BookingFormProps) {
    const { booking } = props;

    return (
        <>
            <Head title={`Booking form ${booking.reference}`} />
            <div className="min-h-screen bg-canvas px-4 py-8 print:bg-white print:p-0">
                <div className="mx-auto mb-4 flex max-w-3xl items-center justify-between print:hidden">
                    <Button variant="outline" size="sm" asChild>
                        <Link href={bookingShow(booking.id)}>
                            <ArrowLeft />
                            Back to the sale
                        </Link>
                    </Button>
                    <Button size="sm" onClick={() => window.print()}>
                        <Printer />
                        Print or save as PDF
                    </Button>
                </div>
                <BookingFormDocument {...props} />
            </div>
        </>
    );
}
