<?php

namespace App\Http\Requests\Edicion;

use App\Services\TemaEdicionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Un select vacío llega como string vacío: se normaliza a null para que
     * signifique "diseño actual (Mitai)". Si el campo no viene, no se agrega:
     * así una actualización que no lo envía conserva el tema guardado.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('tema')) {
            return;
        }

        $this->merge([
            'tema' => $this->filled('tema') ? $this->input('tema') : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $edicionId = $this->route('edicion')?->id ?? $this->route('edicion');

        return [
            'nombre' => [
                'required',
                'string',
                'min:5',
                'max:50',
                Rule::unique('ediciones', 'nombre')->ignore($edicionId),
            ],
            'jugadores_por_planilla' => 'required|integer|min:1|max:40',
            'tema' => [
                'nullable',
                'string',
                Rule::in(app(TemaEdicionService::class)->temasDisponibles()),
            ],
        ];
    }
}
