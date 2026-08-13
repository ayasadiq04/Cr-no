<?php

namespace App\Http\Requests;

use App\Models\Creneau;
use App\Models\RendezVous;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRendezVousRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * La route est protégée par le middleware auth, donc on autorise ici.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'creneau_id' => ['required', 'integer', 'exists:creneaux,id'],
        ];
    }

    /**
     * Apply business rules: créneau non passé, non réservé, pas de chevauchement.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('creneau_id')) {
                return;
            }

            /** @var Creneau $creneau */
            $creneau = Creneau::find($this->input('creneau_id'));

            if (! $creneau) {
                $validator->errors()->add('creneau_id', 'Ce créneau n\'existe pas.');
                return;
            }

            if ($creneau->estPasse()) {
                $validator->errors()->add('creneau_id', 'Ce créneau est déjà passé et ne peut plus être réservé.');
                return;
            }

            if ($creneau->estReserve()) {
                $validator->errors()->add('creneau_id', 'Ce créneau est déjà réservé.');
                return;
            }

            $user = $this->user();
            $dejaReserve = $user->rendezVous()
                ->whereIn('statut', [RendezVous::STATUT_EN_ATTENTE, RendezVous::STATUT_CONFIRME])
                ->with('creneau')
                ->get()
                ->contains(function (RendezVous $rdv) use ($creneau) {
                    return $creneau->chevauche($rdv->creneau);
                });

            if ($dejaReserve) {
                $validator->errors()->add(
                    'creneau_id',
                    'Vous avez déjà un rendez-vous qui chevauche ce créneau.'
                );
            }
        });
    }
}
