<?php

namespace App\Http\Requests;

/**
 * Validasi CREATE di Creator Studio — aturan Modul 4 + upload thumbnail.
 *
 * Menerima multipart/form-data (ada file) maupun JSON biasa
 * (thumbnail bersifat opsional).
 */
class StudioStoreMediaRequest extends StoreMediaRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            // Thumbnail: wajib berupa gambar, tipe dibatasi, maksimal 2 MB.
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);
    }

    /**
     * Pesan error kustom (Bahasa Indonesia).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'thumbnail.image' => 'Thumbnail harus berupa file gambar.',
            'thumbnail.mimes' => 'Thumbnail harus berformat jpeg, png, jpg, atau webp.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 2 MB.',
        ]);
    }
}
