<?php

namespace App\Livewire\Forms;

use App\Models\Facility;
use Illuminate\Validation\Rule;
use Livewire\Form;

class FacilityForm extends Form
{
    public ?Facility $facility = null;

    public int|string $category_id = '';

    public string $name = '';

    public string $location = '';

    public int|string $capacity = 1;

    public string $description = '';

    public bool $is_active = true;

    public function setFacility(Facility $facility): void
    {
        $this->facility = $facility;
        $this->category_id = $facility->category_id;
        $this->name = $facility->name;
        $this->location = $facility->location;
        $this->capacity = $facility->capacity;
        $this->description = $facility->description ?? '';
        $this->is_active = $facility->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('facilities', 'name')->ignore($this->facility?->id),
            ],
            'location' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }
}
