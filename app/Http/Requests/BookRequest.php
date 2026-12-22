<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $book = $this->route('book');
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'external_id' => ['nullable', 'string', 'max:255', 'regex:#^/works/OL\d+W$#',
                Rule::unique('books', 'external_id')->ignore($book?->id)],
            'title' => [$required, 'string', 'max:255'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'first_publish_year' => ['nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
        ];
    }

    public function messages(): array
    {
        return [
            'external_id.regex' => 'Format external_id harus seperti /works/OL12345W.',
            'external_id.unique' => 'external_id ini sudah dipakai buku lain (duplikasi).',
        ];
    }

    /** Setiap penulisan lokal menandai synced_at = sekarang (dasar last-write-wins). */
    public function bookData(): array
    {
        $data = $this->validated();

        if (array_key_exists('external_id', $data) && $data['external_id'] === '') {
            $data['external_id'] = null;
        }

        $data['synced_at'] = now();

        return $data;
    }
}
