<?php

namespace App\Http\Requests;

use App\Models\Creneau;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCreneauRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'duree' => ['required', 'integer', 'min:5', 'max:480'],
        ];
    }

    /**
     * Apply additional business rules via withValidator.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $data = $this->validated();
            $debut = Carbon::parse($data['date'].' '.$data['heure_debut'].':00');
            $duree = (int) $data['duree'];

            if ($debut->isPast()) {
                $validator->errors()->add('heure_debut', 'Le créneau ne peut pas être dans le passé.');
                return;
            }

            /** @var Creneau $creneau */
            $creneau = $this->route('creneau');

            $nouveau = new Creneau([
                'date' => $data['date'],
                'heure_debut' => $data['heure_debut'].':00',
                'duree' => $duree,
            ]);

            $chevauchement = Creneau::query()
                ->whereDate('date', $data['date'])
                ->whereKeyNot($creneau->id)
                ->get()
                ->contains(fn (Creneau $existant) => $nouveau->chevauche($existant));

            if ($chevauchement) {
                $validator->errors()->add('heure_debut', 'Ce créneau chevauche un créneau existant.');
            }
        });
    }
}
