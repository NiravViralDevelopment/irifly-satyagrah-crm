<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Support\ProjectField;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Adding or editing a task. The deadline is a date in the group's time zone with
 * an optional time; without a time the task is due by the end of that day.
 */
class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task ? $this->user()->can('update', $task) : $this->user()->company_id !== null;
    }

    protected function prepareForValidation(): void
    {
        $blank = fn (string $key) => $this->filled($key) ? trim((string) $this->input($key)) : null;

        $this->merge([
            'title' => trim((string) $this->input('title')),
            'due_date' => $blank('due_date'),
            'due_time' => $blank('due_time'),
            'assigned_to' => $blank('assigned_to'),
            ...ProjectField::prepare($this, ! $this->route('task') instanceof Task),
            // Leaving these out of an edit keeps what the task is about.
            ...($this->has('related_type') ? ['related_type' => $blank('related_type'), 'related_id' => $blank('related_id')] : []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $creating = ! $this->route('task') instanceof Task;

        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => [$creating ? 'nullable' : 'required', Rule::enum(TaskPriority::class)],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'due_time' => ['nullable', 'date_format:H:i'],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
            'related_type' => ['nullable', Rule::in(['lead', 'customer', 'property'])],
            'related_id' => ['nullable', 'required_with:related_type', 'integer'],
            'project_id' => ProjectField::rules($user),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('due_time') && ! $this->filled('due_date')) {
                    $validator->errors()->add('due_date', 'Choose a date for this time.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Write what needs doing.',
            'due_date.date_format' => 'Choose a date.',
            'due_time.date_format' => 'Choose a time such as 10:30.',
            'assigned_to.exists' => 'Choose an active member of your team.',
            'project_id.exists' => ProjectField::MESSAGE,
        ];
    }

    /**
     * The deadline in UTC, and whether a time was given.
     *
     * @return array{due_at: CarbonInterface|null, has_time: bool}
     */
    public function deadline(): array
    {
        $date = $this->validated('due_date');

        if ($date === null) {
            return ['due_at' => null, 'has_time' => false];
        }

        $timezone = $this->user()?->company->timezone ?? 'Asia/Kolkata';
        $time = $this->validated('due_time');
        $local = $time === null
            ? Carbon::createFromFormat('Y-m-d', $date, $timezone)->endOfDay()->startOfMinute()
            : Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}", $timezone);

        return ['due_at' => $local->utc(), 'has_time' => $time !== null];
    }
}
