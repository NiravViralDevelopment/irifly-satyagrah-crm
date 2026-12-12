<?php

namespace App\Http\Requests;

use App\Enums\DocumentCategory;
use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding a file, or changing its name, kind, expiry or notes. The file itself
 * cannot be swapped: remove it and add the new one, so history stays honest.
 */
class DocumentRequest extends FormRequest
{
    /** Kilobytes. Hosting limits on upload size may be lower. */
    public const MAX_KB = 10240;

    public const TYPES = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'];

    public function authorize(): bool
    {
        $document = $this->route('document');

        return $document instanceof Document ? $this->user()->can('update', $document) : $this->user()->company_id !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect(['name', 'record_type', 'record_id', 'expires_on', 'notes'])
            ->mapWithKeys(fn (string $k): array => [$k => $this->filled($k) ? $this->input($k) : null])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = ! $this->route('document') instanceof Document;

        return [
            'file' => $creating ? ['required', 'file', 'mimes:'.implode(',', self::TYPES), 'max:'.self::MAX_KB] : ['prohibited'],
            'record_type' => $creating ? ['nullable', Rule::in(['lead', 'customer', 'property', 'booking'])] : ['prohibited'],
            'record_id' => $creating ? ['nullable', 'required_with:record_type', 'integer'] : ['prohibited'],
            'name' => [$creating ? 'nullable' : 'required', 'string', 'max:160'],
            'category' => ['required', Rule::enum(DocumentCategory::class)],
            'expires_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a file to upload.',
            'file.mimes' => 'Upload a PDF, photo (JPG, PNG, WebP), Word, Excel, CSV or text file.',
            'file.max' => 'The file must be 10 MB or smaller.',
            'file.uploaded' => 'The file could not be uploaded. It may be larger than the server allows.',
            'name.required' => 'Give the document a name.',
        ];
    }
}
