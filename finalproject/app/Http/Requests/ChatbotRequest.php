<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ChatbotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('message'))) {
            $this->merge([
                'message' => trim($this->input('message'))
            ]);
        }
    }

    public function rules(): array
    {
        $messageLength = config('chatbot.limits.message_length', 1000);
        $historyLimit = config('chatbot.limits.history', 6);

        return [
            'message' => [
                'bail',
                'required',
                'string',
                'max:'.$messageLength
            ],

            'history' => [
                'sometimes',
                'array',
                'list',
                'max:'.$historyLimit
            ],

            'history.*' => [
                'required',
                'array:role,content'
            ],

            'history.*.role' => [
                'required',
                'string',
                'in:user,assistant'
            ],

            'history.*.content' => [
                'required',
                'string',
                'max:2000'
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'يرجى كتابة رسالة.',
            'message.string' => 'يجب أن تكون الرسالة نصًا.',
            'message.max' => 'يجب ألا تتجاوز الرسالة :max حرف.',

            'history.array' => 'سياق المحادثة غير صالح.',
            'history.list' => 'يجب إرسال سياق المحادثة على شكل قائمة.',
            'history.max' => 'يجب ألا يتجاوز سياق المحادثة :max رسائل.',

            'history.*.required' => 'بيانات المحادثة غير مكتملة.',
            'history.*.array' => 'بيانات إحدى رسائل المحادثة غير صالحة.',

            'history.*.role.required' => 'نوع الرسالة مطلوب.',
            'history.*.role.string' => 'نوع الرسالة غير صالح.',
            'history.*.role.in' => 'نوع الرسالة غير مسموح.',

            'history.*.content.required' => 'محتوى الرسالة السابقة مطلوب.',
            'history.*.content.string' => 'محتوى الرسالة السابقة غير صالح.',
            'history.*.content.max' => 'محتوى الرسالة السابقة طويل جدًا.'
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'البيانات المدخلة غير صالحة.',
                'errors' => $validator->errors()
            ], 422)
        );
    }
}
