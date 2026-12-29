<?php

namespace App\Http\Requests\Admin;

use App\Enums\RequestFileKind;
use App\Support\PrivateFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/** Designs to approve are pictures. Final files can be any design format, or a link when they are too large. */
class RequestFilesRequest extends FormRequest
{
    public const FORMATS = [
        'jpg', 'jpeg', 'png', 'webp', 'pdf', 'zip', 'stl', 'obj', '3dm', '3ds', 'stp', 'step', 'iges', 'igs', 'dxf', 'dwg', 'ai', 'eps', 'cdr', 'psd', 'tif', 'tiff',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('designRequest'));
    }

    public function rules(): array
    {
        $isConcept = $this->input('kind') === RequestFileKind::Concept->value;

        return [
            'kind' => ['required', Rule::in([RequestFileKind::Concept->value, RequestFileKind::Final->value])],
            'files' => [$isConcept ? 'required' : 'required_without:url', 'nullable', 'array', 'max:10'],
            'files.*' => $isConcept
                ? ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.PrivateFiles::maxKilobytes()]
                : ['file', 'extensions:'.implode(',', self::FORMATS), 'max:'.PrivateFiles::maxKilobytes()],
            'url' => $isConcept ? ['exclude'] : ['nullable', 'url:https', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        $size = round(PrivateFiles::maxKilobytes() / 1024).' MB';

        return [
            'files.required' => 'Choose at least one picture.',
            'files.required_without' => 'Choose a file or paste a link.',
            'files.*.image' => 'Please add pictures (JPG, PNG or WebP).',
            'files.*.extensions' => 'This kind of file cannot be uploaded. Put it in a ZIP file.',
            'files.*.max' => "Each file can be up to {$size}. For larger files paste a link.",
            'files.*.uploaded' => "A file is larger than the server accepts ({$size}). Paste a link instead.",
            'url.url' => 'The link must start with https://',
        ];
    }

    /** @return array<int, UploadedFile> */
    public function uploads(): array
    {
        return array_values((array) $this->file('files', []));
    }
}
