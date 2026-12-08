<?php

namespace App\Http\Requests;

use App\Models\QuestionOption;
use Illuminate\Contracts\Validation\Validator;

class UpdateQuestionRequest extends StoreQuestionRequest
{
    /**
     * Saat edit, pilihan yang sudah ada dikirim dengan "id" supaya gambarnya terjaga.
     * Pilihan tanpa "id" dianggap baru; pilihan lama yang tidak dikirim akan dihapus.
     * Untuk membuang gambar pilihan lama kirim "remove_image": true.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'prompt' => ['sometimes', 'required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'options' => ['sometimes', 'array', 'min:2'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.text' => ['nullable', 'string', 'max:255'],
            'options.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'options.*.remove_image' => ['nullable', 'boolean'],
            'options.*.is_correct' => ['required_with:options', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            $options = $this->input('options');

            if (! is_array($options)) {
                return;
            }

            foreach ($options as $index => $option) {
                $id = is_array($option) ? ($option['id'] ?? null) : null;

                if ($id !== null && $this->existingOption($id) === null) {
                    $validator->errors()->add("options.$index.id", 'Pilihan tidak ditemukan pada soal ini.');
                }
            }
        });
    }

    protected function optionHasContent(int|string $index, array $option): bool
    {
        if (parent::optionHasContent($index, $option)) {
            return true;
        }

        // Tanpa teks dan tanpa unggahan baru: sah jika konten lama dipertahankan.
        $existing = isset($option['id']) ? $this->existingOption($option['id']) : null;

        if ($existing === null) {
            return false;
        }

        $textDikosongkan = array_key_exists('text', $option)
            && trim((string) ($option['text'] ?? '')) === '';
        $gambarDihapus = filter_var($option['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $gambarLamaMasihAda = $existing->image_path !== null && ! $gambarDihapus;
        $teksLamaMasihAda = trim((string) ($existing->option_text ?? '')) !== '' && ! $textDikosongkan;

        return $gambarLamaMasihAda || $teksLamaMasihAda;
    }

    private function existingOption(mixed $id): ?QuestionOption
    {
        if (! is_numeric($id)) {
            return null;
        }

        return $this->route('question')->options()->whereKey((int) $id)->first();
    }
}
