<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportLayupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file'        => ['required_without:payload', 'file', 'mimes:json', 'max:10240'],
            'payload'     => ['required_without:file', 'array'],
            'strategy'    => ['sometimes', 'in:skip,overwrite,duplicate,reject,manual'],
            'dry_run'     => ['sometimes', 'boolean'],
            'resolutions'     => ['sometimes', 'array'],
            'resolutions.*'   => ['string', 'in:keep,accept'],
        ];
    }
}