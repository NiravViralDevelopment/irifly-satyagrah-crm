<?php

namespace App\Http\Controllers\WhatsApp;

use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\WhatsAppStatus;
use App\Enums\WhatsAppTrigger;
use App\Http\Controllers\Controller;
use App\Http\Presenters\WhatsAppPresenter;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;
use App\Support\CurrentCompany;
use App\WhatsApp\WhatsAppException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * WhatsApp: every message sent from the CRM with its delivery ticks, and
 * sending a message to a lead or customer from their page.
 */
class WhatsAppMessageController extends Controller
{
    private const PERIODS = ['today', 'week', 'month', 'all'];

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'trigger' => ['nullable', Rule::enum(WhatsAppTrigger::class)],
            'status' => ['nullable', Rule::enum(WhatsAppStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $period = $filters['period'] ?? 'week';
        $timezone = CurrentCompany::timezone();
        $since = match ($period) {
            'today' => now($timezone)->startOfDay()->utc(),
            'week' => now($timezone)->subDays(6)->startOfDay()->utc(),
            'month' => now($timezone)->subDays(29)->startOfDay()->utc(),
            default => null,
        };

        $base = fn (): Builder => WhatsAppMessage::query()
            ->visibleTo($user)
            ->when($since, fn (Builder $q, $from) => $q->where('created_at', '>=', $from))
            ->when($filters['trigger'] ?? null, fn (Builder $q, string $t) => $q->where('trigger', $t))
            ->when($filters['q'] ?? null, function (Builder $q, string $search): void {
                $digits = preg_replace('/\D/', '', $search) ?? '';
                $q->where(function (Builder $w) use ($search, $digits): void {
                    $w->where('recipient_name', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%");

                    if (strlen($digits) >= 4) {
                        $w->orWhere('to_number', 'like', "%{$digits}%");
                    }
                });
            });

        $page = $base()
            ->when($filters['status'] ?? null, fn (Builder $q, string $s) => $q->where('status', $s))
            ->with(['lead', 'customer', 'sender'])
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $byStatus = $base()->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->map(fn ($n): int => (int) $n);
        $total = (int) $byStatus->sum();
        $reached = (int) ($byStatus['delivered'] ?? 0) + (int) ($byStatus['read'] ?? 0);
        $settings = WhatsAppSetting::forCompany((int) $user->company_id);

        return Inertia::render('whatsapp/index', [
            'messages' => [
                'data' => array_map(fn (WhatsAppMessage $m): array => WhatsAppPresenter::message($m), $page->items()),
                'meta' => [
                    'currentPage' => $page->currentPage(),
                    'lastPage' => $page->lastPage(),
                    'perPage' => $page->perPage(),
                    'total' => $page->total(),
                    'from' => $page->firstItem(),
                    'to' => $page->lastItem(),
                ],
                'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
            ],
            'stats' => [
                'sent' => $total,
                'delivered' => $reached,
                'read' => (int) ($byStatus['read'] ?? 0),
                'failed' => (int) ($byStatus['failed'] ?? 0),
                'automatic' => $base()->where('trigger', '!=', WhatsAppTrigger::Manual->value)->count(),
            ],
            'filters' => [
                'period' => $period,
                'trigger' => $filters['trigger'] ?? null,
                'status' => $filters['status'] ?? null,
                'q' => $filters['q'] ?? null,
            ],
            'triggers' => array_map(fn (WhatsAppTrigger $t): array => ['value' => $t->value, 'label' => $t->label()], WhatsAppTrigger::cases()),
            'account' => [
                'ready' => $settings->isReady(),
                'demo' => $settings->isDemo(),
                'canManage' => $user->canManageTeam(),
            ],
        ]);
    }

    /** The templates a salesperson can send this lead or customer, already filled in. */
    public function compose(Request $request, WhatsAppService $whatsapp): JsonResponse
    {
        $subject = $this->subject($request, 'view');
        WhatsAppTemplate::ensureDefaults((int) $subject->company_id);
        $values = $whatsapp->values($subject, $request->user());

        $templates = WhatsAppTemplate::query()->orderBy('id')->get()
            ->filter(fn (WhatsAppTemplate $t): bool => $t->isManual())
            ->map(fn (WhatsAppTemplate $t): array => [
                'key' => $t->key,
                'name' => $t->name,
                'body' => WhatsAppTemplate::render($t->body, $values),
            ])
            ->values();

        return response()->json(['templates' => $templates]);
    }

    public function store(Request $request, WhatsAppService $whatsapp): RedirectResponse
    {
        $subject = $this->subject($request, 'update');
        $data = $request->validate([
            'template_key' => ['nullable', 'string', 'max:40'],
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'Write the message to send.',
        ]);

        try {
            $message = $whatsapp->send($subject, trim($data['body']), WhatsAppTrigger::Manual, $request->user(), $data['template_key'] ?? null);
        } catch (WhatsAppException $e) {
            $this->toast($e->getMessage(), 'error');

            return back();
        }

        $this->toast($message->is_demo
            ? "Demo: the message to {$subject->name} is recorded, not sent."
            : "WhatsApp message sent to {$subject->name}.");

        return back();
    }

    private function subject(Request $request, string $ability): Lead|Customer
    {
        $data = $request->validate([
            'subject_type' => ['required', Rule::in(['lead', 'customer'])],
            'subject_id' => ['required', 'integer'],
        ]);

        $subject = $data['subject_type'] === 'lead'
            ? Lead::query()->findOrFail((int) $data['subject_id'])
            : Customer::query()->findOrFail((int) $data['subject_id']);

        Gate::authorize($ability, $subject);

        return $subject;
    }
}
