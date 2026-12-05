<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class IdentifySpeciesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => [
                'bail',
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                'dimensions:min_width=150,min_height=150,max_width=4096,max_height=4096'
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'يرجى اختيار صورة للكائن.',
            'image.file' => 'الملف المرفق غير صالح.',
            'image.image' => 'يجب أن يكون الملف المرفق صورة.',
            'image.mimes' => 'الصيغ المسموح بها هي JPG وJPEG وPNG وWEBP.',
            'image.max' => 'يجب ألا يتجاوز حجم الصورة 5 ميجابايت.',
            'image.dimensions' => 'يجب أن تكون أبعاد الصورة بين 150 و4096 بكسل لكل جانب.',
            'image.uploaded' => 'تعذر رفع الصورة.'
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'بيانات الصورة غير صالحة.',
                'errors' => $validator->errors()
            ], 422)
        );
    }
}
