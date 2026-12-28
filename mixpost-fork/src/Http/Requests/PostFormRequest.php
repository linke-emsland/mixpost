<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostFormRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'accounts' => ['array'],
            'accounts.*' => ['integer'],
            'profiles' => ['array'],
            'profiles.*' => ['integer'],
            'kv' => ['array'],
            'kv.title' => ['nullable', 'string', 'max:160'],
            'kv.type' => ['nullable', 'in:normal,termin'],
            'kv.event' => ['nullable', 'string', 'max:255'],
            'kv.format' => ['nullable', 'in:feed,story,reel'],
            'kv.format_manual' => ['nullable', 'boolean'],
            'tags' => ['array'],
            'tags.*' => ['integer'],
            'date' => ['nullable', 'date', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
            'versions' => ['required', 'array', 'min:1'],
            'versions.*.content.*.body' => ['nullable', 'string', 'max:5000'],
            'versions.*.content.*.media' => ['array'],
            'versions.*.content.*.media.*' => ['integer'],
        ];
    }

    // KV Emsland: Profile, Titel, Beitragsart speichern
    protected function syncKvProfiles($post, bool $update = false): void
    {
        if (class_exists(\KvEmsland\MixpostTeilen\Support\Meta::class)) {
            \KvEmsland\MixpostTeilen\Support\Meta::ausFormular($post, $this->all(), $update);
        }
    }

    protected function scheduledAt(): ?string
    {
        return $this->input('date') && $this->input('time') ? "{$this->input('date')} {$this->input('time')}" : null;
    }
}
