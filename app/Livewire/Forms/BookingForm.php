<?php

namespace App\Livewire\Forms;

use Illuminate\Validation\Rule;
use Livewire\Form;

class BookingForm extends Form
{
    public ?int $facility_id = null;

    public string $start_time = '';

    public string $end_time = '';

    public string $purpose = '';

    protected function rules(): array
    {
        return [
            'facility_id' => [
                'required',
                'integer',
                Rule::exists('facilities', 'id')
                    ->where('is_active', true),
            ],
            'start_time' => [
                'required',
                'date',
                'after:now',
            ],
            'end_time' => [
                'required',
                'date',
                'after:start_time',
            ],
            'purpose' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }

    public function validateForSubmission(): array
    {
        $this->purpose = trim(strip_tags($this->purpose));

        return $this->validate();
    }
}
