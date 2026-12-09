<?php

namespace App\Http\Livewire\Tabler\Pages;

use App\Http\Livewire\Tabler\Concerns\InteractsWithPagination;
use App\Http\Livewire\Tabler\Concerns\InteractsWithUi;
use App\Models\Batiment;
use Livewire\Attributes\Url;
use Livewire\Component;

class Batiments extends Component
{
    use InteractsWithPagination, InteractsWithUi;

    #[Url(except: '')]
    public $search = '';

    public $name, $address, $description;
    public $batiment_id;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }

    protected $validationAttributes = [
        'name' => 'nom',
        'address' => 'adresse',
    ];

    public function render()
    {
        $search = trim($this->search);

        // Trois requêtes au total pour la page (bâtiments + comptages, appartements,
        // contrats + clients), quel que soit le nombre de bâtiments affichés, et
        // uniquement les colonnes utilisées par la vue.
        $batiments = Batiment::query()
            ->select(['id', 'name', 'address', 'description'])
            ->withCount([
                'appartements',
                'appartements as appartements_occupes_count' => fn ($q) => $q->where('statut', true),
            ])
            ->with([
                'appartements' => fn ($q) => $q->select(['id', 'batiment_id', 'nom', 'statut'])->orderBy('nom'),
                'contrats' => fn ($q) => $q->select(['contrats.id', 'contrats.client_id']),
                'contrats.client:id,prenom,nom',
            ])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%$search%")
                ->orWhere('address', 'like', "%$search%")))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.tabler.pages.batiments', [
            'batiments' => $batiments,
        ])->extends('app.layout')->section('content');
    }

    public function store()
    {
        $this->validate();

        Batiment::create($this->payload());

        $this->close();
        $this->closeModal('addBatiment');
        $this->notify('Bâtiment ajouté.');
    }

    public function edit($batiment_id)
    {
        $this->resetValidation();
        $batiment = Batiment::findOrFail($batiment_id, ['id', 'name', 'address', 'description']);
        $this->batiment_id = $batiment->id;
        $this->name = $batiment->name;
        $this->address = $batiment->address;
        $this->description = $batiment->description;
    }

    public function update()
    {
        $this->validate();

        Batiment::findOrFail($this->batiment_id)->update($this->payload());

        $this->close();
        $this->notify('Bâtiment modifié.');
    }

    public function close()
    {
        $this->resetValidation();
        $this->reset('batiment_id', 'name', 'address', 'description');
    }

    /** Données du formulaire normalisées (majuscule initiale, null si vide). */
    private function payload(): array
    {
        $clean = fn ($value) => filled($value) ? ucfirst(trim((string) $value)) : null;

        return [
            'name' => $clean($this->name),
            'address' => $clean($this->address),
            'description' => $clean($this->description),
        ];
    }
}
