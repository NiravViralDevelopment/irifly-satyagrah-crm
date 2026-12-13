@php
    use App\Actions\WhatsApp\WhatsAppService;
    use Carbon\CarbonImmutable;

    $tz = 'Asia/Kolkata';
    $inr = fn (int $paise): string => '₹'.WhatsAppService::indianNumber(intdiv($paise, 100)).($paise % 100 !== 0 ? '.'.str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT) : '');
    $date = fn (?string $d): string => $d ? CarbonImmutable::parse($d)->format('d M Y') : '';
    $stamp = fn ($t): string => $t ? CarbonImmutable::parse($t)->setTimezone($tz)->format('d M Y, h:i a').' IST' : '';
    $floor = $unit && $unit['floor'] !== null ? ($unit['floor'] === 0 ? 'Ground' : (string) $unit['floor']) : '';
    $eventWords = ['sent' => 'Link sent', 'opened' => 'Opened by the buyer', 'signed' => 'Signed', 'cancelled' => 'Link cancelled'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Booking form {{ $booking['reference'] }}</title>
<style>
    @page { margin: 28px 34px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1f2933; line-height: 1.45; }
    h1 { font-size: 20px; margin: 0; }
    h2 { font-size: 10px; letter-spacing: .06em; text-transform: uppercase; margin: 11px 0 3px; padding-top: 6px; border-top: 1px solid #9aa5b1; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 2.5px 0; vertical-align: top; }
    .rows td { border-bottom: 1px solid #e4e7eb; }
    .label { width: 32%; color: #616e7c; }
    .num { text-align: right; }
    .muted { color: #616e7c; }
    .total td { font-weight: bold; border-top: 1px solid #1f2933; }
    .sig { height: 70px; }
    .sig img { height: 66px; }
    .sigline { border-top: 1px solid #1f2933; padding-top: 3px; color: #616e7c; }
    .audit td { border-bottom: 1px solid #e4e7eb; font-size: 9.5px; }
    .badge { color: #b42318; font-weight: bold; }
    .page-break { page-break-before: always; }
    .small { font-size: 9px; }
    .keep { page-break-inside: avoid; }
</style>
</head>
<body>
<table>
    <tr>
        <td>
            <strong style="font-size: 14px;">{{ $company['name'] }}</strong><br>
            @if ($company['address'])<span class="muted">{!! nl2br(e($company['address'])) !!}</span><br>@endif
            <span class="muted">{{ implode(', ', array_filter([$company['phone'], $company['email']])) }}</span>
        </td>
        <td style="text-align: right;">
            <h1>Booking form</h1>
            <span class="muted">{{ $booking['reference'] }}, {{ $date($booking['bookedOn']) }}</span>
            @if ($booking['cancelled'])<br><span class="badge">Cancelled</span>@endif
        </td>
    </tr>
</table>

<h2>Buyer</h2>
<table class="rows">
    <tr><td class="label">Name</td><td>{{ $buyer['name'] ?? '' }}</td></tr>
    <tr><td class="label">Mobile</td><td>{{ implode(', ', array_filter([$buyer['mobile'] ?? null, $buyer['alternateMobile'] ?? null])) }}</td></tr>
    <tr><td class="label">Email</td><td>{{ $buyer['email'] ?? '' }}</td></tr>
    <tr><td class="label">Address</td><td>{{ $buyer['address'] ?? '' }}</td></tr>
    <tr><td class="label">Occupation</td><td>{{ $buyer['occupation'] ?? '' }}</td></tr>
    <tr><td class="label">Date of birth</td><td>{{ $date($buyer['dateOfBirth'] ?? null) }}</td></tr>
</table>

<h2>Unit</h2>
<table class="rows">
    @if ($project)<tr><td class="label">Project</td><td>{{ $project['name'] }}</td></tr>@endif
    <tr><td class="label">Unit</td><td>{{ ($unit['name'] ?? '').(! empty($unit['unitNumber']) ? ', unit '.$unit['unitNumber'] : '') }}</td></tr>
    <tr><td class="label">Type</td><td>{{ implode(', ', array_filter([! empty($unit['bedrooms']) ? $unit['bedrooms'].' BHK' : null, $unit['type'] ?? null])) }}</td></tr>
    <tr><td class="label">Area</td><td>{{ $unit['area'] ?? '' }}</td></tr>
    <tr><td class="label">Floor</td><td>{{ $floor }}</td></tr>
    <tr><td class="label">Facing</td><td>{{ $unit['facing'] ?? '' }}</td></tr>
    <tr><td class="label">Parking</td><td>{{ ! empty($unit['parking']) ? $unit['parking'].' '.($unit['parking'] === 1 ? 'space' : 'spaces') : '' }}</td></tr>
    <tr><td class="label">Address</td><td>{{ $project['address'] ?? $unit['address'] ?? '' }}</td></tr>
    <tr><td class="label">RERA number</td><td>{{ $unit['rera'] ?? $project['rera'] ?? '' }}</td></tr>
</table>

<h2>Price</h2>
<table class="rows">
    <tr><td>Agreement value</td><td class="num">{{ $inr($booking['agreementValue']) }}</td></tr>
    @if ($booking['discount'] > 0)<tr><td>Less discount{{ $booking['discountReason'] ? ' ('.$booking['discountReason'].')' : '' }}</td><td class="num">− {{ $inr($booking['discount']) }}</td></tr>@endif
    @if ($booking['otherCharges'] > 0)<tr><td>Other charges</td><td class="num">{{ $inr($booking['otherCharges']) }}</td></tr>@endif
    <tr class="total"><td>Net value</td><td class="num">{{ $inr($booking['netValue']) }}</td></tr>
</table>

<h2>Token</h2>
<table class="rows">
    <tr><td class="label">Amount</td><td>{{ $booking['token'] ? $inr($booking['token']['amount']) : '' }}</td></tr>
    <tr><td class="label">Paid on</td><td>{{ $date($booking['token']['paidOn'] ?? null) }}</td></tr>
    <tr><td class="label">Paid by</td><td>{{ implode(', ', array_filter([$booking['token']['mode'] ?? null, $booking['token']['reference'] ?? null])) }}</td></tr>
</table>

@if (count($schedule) > 0)
<h2>Payment schedule</h2>
<table class="rows">
    <tr class="muted"><th style="text-align: left;">Instalment</th><th style="text-align: left;">Due</th><th class="num">Amount</th></tr>
    @foreach ($schedule as $s)
        <tr><td>{{ $s['label'] }}</td><td>{{ $s['dueOn'] ? $date($s['dueOn']) : 'On demand' }}</td><td class="num">{{ $inr($s['amount']) }}</td></tr>
    @endforeach
</table>
@endif

@if ($booking['notes'])
<h2>Notes</h2>
<p>{!! nl2br(e($booking['notes'])) !!}</p>
@endif

<div class="keep">
<h2>Declaration</h2>
<p>I confirm the details above are correct and wish to book the unit described, on the price and payment schedule shown. The booking is confirmed when the agreement for sale is signed. Taxes, stamp duty and registration charges are extra unless stated.</p>

<table style="margin-top: 10px;">
    <tr>
        <td style="width: 46%;">
            <div class="sig"><img src="{{ $signatureImage }}" alt="Signature"></div>
            <div class="sigline">Buyer: {{ $signature->signed_name }}<br>Signed on screen {{ $stamp($signature->signed_at) }}</div>
        </td>
        <td style="width: 8%;"></td>
        <td style="width: 46%;">
            <div class="sig"></div>
            <div class="sigline">For {{ $company['name'] ?? 'the developer' }}@if ($booking['salesperson'])<br>Sales executive: {{ $booking['salesperson'] }}@endif</div>
        </td>
    </tr>
</table>
</div>

<div class="page-break"></div>
<h1 style="font-size: 15px;">Signing record</h1>
<p class="muted">How this booking form was signed. Keep this page with the form.</p>

<table class="rows">
    <tr><td class="label">Booking</td><td>{{ $booking['reference'] }}, {{ $company['name'] }}</td></tr>
    <tr><td class="label">Signed by</td><td>{{ $signature->signed_name }} (name typed by the signer){{ $signature->signer_mobile ? ', buyer mobile '.$signature->signer_mobile : '' }}</td></tr>
    <tr><td class="label">Signed at</td><td>{{ $stamp($signature->signed_at) }}</td></tr>
    <tr><td class="label">From</td><td>IP address {{ $signature->signed_ip }}<br><span class="small">{{ $signature->signed_user_agent }}</span></td></tr>
    <tr><td class="label">Link sent by</td><td>{{ $requester ?? 'The sales team' }}, {{ $stamp($signature->created_at) }}, to {{ $signature->signer_name }}</td></tr>
    <tr><td class="label">Signing ID</td><td>{{ $signature->id }}-{{ substr($signature->token, 0, 8) }}</td></tr>
    <tr><td class="label">Form fingerprint</td><td class="small">SHA-256 {{ $signature->document_hash }}<br>Taken from the form's contents when the link was sent, and checked again at signing. Had the sale changed in between, signing would have been refused.</td></tr>
</table>

<h2>Audit trail</h2>
<table class="audit">
    @foreach ($signature->events ?? [] as $e)
        <tr>
            <td style="width: 26%;">{{ $stamp($e['at']) }}</td>
            <td style="width: 24%;">{{ $eventWords[$e['event']] ?? $e['event'] }}{{ isset($e['by']) ? ', '.$e['by'] : '' }}</td>
            <td>{{ $e['ip'] ?? '' }}@if (isset($e['device']))<br><span class="small muted">{{ $e['device'] }}</span>@endif</td>
        </tr>
    @endforeach
</table>

<p class="small muted" style="margin-top: 14px;">Signed electronically through {{ config('app.name') }}. The buyer read the form on screen, typed their name, agreed to the declaration and drew their signature.</p>
</body>
</html>
