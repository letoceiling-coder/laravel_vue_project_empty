<?php

namespace LetoceilingCoder\MediaManager\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:jpg,jpeg,png,gif,webp,svg,pdf,doc,docx,xls,xlsx,ppt,pptx,mp4,avi,mov|max:10240',
            'folder_id' => 'nullable|exists:folders,id'
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Файл обязателен для загрузки',
            'file.file' => 'Загружаемый объект должен быть файлом',
            'file.mimes' => 'Недопустимый тип файла. Разрешены: jpg, jpeg, png, gif, webp, svg, pdf, doc, docx, xls, xlsx, ppt, pptx, mp4, avi, mov',
            'file.max' => 'Размер файла не должен превышать 10 МБ',
            'folder_id.exists' => 'Указанная папка не существует'
        ];
    }
}
