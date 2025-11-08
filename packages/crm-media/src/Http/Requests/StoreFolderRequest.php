<?php

namespace LetoceilingCoder\MediaManager\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'unique:folders,name', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'int', 'exists:folders,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->slug ?: Str::of($this->name)->lower()->slug(),
        ]);
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Папка с таким наименованием существует',
            'name.required' => 'Заполните наименование папки',
        ];
    }
}
