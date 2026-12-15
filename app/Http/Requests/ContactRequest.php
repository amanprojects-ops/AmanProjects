<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'    => $this->name ? strip_tags(trim((string) $this->name)) : null,
            'phone'   => $this->phone ? strip_tags(trim((string) $this->phone)) : null,
            'subject' => $this->subject ? strip_tags(trim((string) $this->subject)) : null,
            'message' => $this->message ? strip_tags(trim((string) $this->message)) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string|min:2|max:255',
            'email'    => 'required|email:rfc|max:255',
            'phone'    => 'nullable|string|max:30',
            'subject'  => 'nullable|string|max:300',
            'message'  => 'required|string|min:5|max:5000',
            'honeypot' => 'nullable|max:0',
        ];
    }
}
