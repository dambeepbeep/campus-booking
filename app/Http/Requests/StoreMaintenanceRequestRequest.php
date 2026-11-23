<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * The Livewire component runs Gate::authorize() before delegating
     * to the action; MaintenanceRequestPolicy is the authority for who
     * may create, edit, or delete maintenance requests.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The "status" column is NOT client-controlled: the create action
     * forces it to 'open' on the server side
     * (see CreateMaintenanceRequestAction::execute).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'facility_id' => ['required', 'exists:facilities,id'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'priority' => ['required', 'string', 'in:low,medium,high'],
        ];
    }
}
