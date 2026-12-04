<?php

namespace App\Http\Requests\Voyageur;

use Illuminate\Foundation\Http\FormRequest;

class VehiculeEntierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->estVoyageur() ?? false;
    }

    public function rules(): array
    {
        $capacite = $this->route('trajet')?->vehicule?->capacite ?? 100;

        return [
            'entreprise' => ['required', 'string', 'min:2', 'max:120'],
            'nombre_passagers' => ['required', 'integer', 'min:1', 'max:' . $capacite],
            'motif_deplacement' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'entreprise' => "nom de l'entreprise",
            'nombre_passagers' => 'nombre de passagers',
            'motif_deplacement' => 'motif du déplacement',
        ];
    }

    public function messages(): array
    {
        return [
            'entreprise.required' => "Indiquez le nom de l'entreprise ou de l'organisation.",
            'entreprise.min' => "Le nom de l'entreprise est trop court.",
            'nombre_passagers.required' => 'Indiquez le nombre de passagers.',
            'nombre_passagers.integer' => 'Le nombre de passagers doit être un nombre entier.',
            'nombre_passagers.min' => 'Il faut au moins un passager.',
            'nombre_passagers.max' => 'Le véhicule compte :max places : le nombre de passagers ne peut pas le dépasser.',
            'motif_deplacement.max' => 'Le motif est trop long (255 caractères au maximum).',
        ];
    }
}