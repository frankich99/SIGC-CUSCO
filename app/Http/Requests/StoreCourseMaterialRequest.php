<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreCourseMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course && Gate::allows('manageAcademic', $course);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'in:documento,video,diapositiva,enlace'],
            'url' => ['required', 'url:http,https', 'max:1000'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'El título del material es obligatorio.',
            'type.required' => 'Debe seleccionar el tipo de recurso.',
            'url.required' => 'El enlace o URL del recurso es obligatorio.',
            'url.url' => 'El enlace debe ser una URL válida que inicie con http:// o https://.',
        ];
    }
}
