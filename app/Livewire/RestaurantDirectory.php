<?php

namespace App\Livewire;

use App\Models\Restaurant;
use Livewire\Component;
use Livewire\WithPagination;

class RestaurantDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $cuisine = '';

    public string $area = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'cuisine' => ['except' => ''],
        'area' => ['except' => ''],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCuisine(): void
    {
        $this->resetPage();
    }

    public function updatingArea(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'cuisine', 'area']);
        $this->resetPage();
    }

    public function render()
    {
        $query = Restaurant::published()
            ->with('openingHours')
            ->orderBy('name');

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where('name', 'ilike', $term);
        }

        if ($this->cuisine !== '') {
            $query->where('cuisine', $this->cuisine);
        }

        if ($this->area !== '') {
            $query->where('area', $this->area);
        }

        $cuisines = Restaurant::published()->distinct()->orderBy('cuisine')->pluck('cuisine');
        $areas = Restaurant::published()->distinct()->orderBy('area')->pluck('area');

        return view('livewire.restaurant-directory', [
            'restaurants' => $query->paginate(9),
            'cuisines' => $cuisines,
            'areas' => $areas,
        ]);
    }
}
