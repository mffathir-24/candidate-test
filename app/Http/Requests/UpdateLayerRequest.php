<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLayerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $layupId  = $this->route('layup')?->id;
        $layerId  = $this->route('layer')?->id;

        return [
            'layer_order' => [
                'sometimes', 'required', 'integer', 'min:1',
                Rule::unique('clt_layers')->where('clt_layup_id', $layupId)->ignore($layerId),
            ],
            'thickness'   => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'width'       => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'angle'       => ['sometimes', 'required', 'numeric', 'between:-360,360'],
        ];
    }
}
