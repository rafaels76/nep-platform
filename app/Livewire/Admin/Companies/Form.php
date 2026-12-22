<?php

namespace App\Livewire\Admin\Companies;

use App\Models\Company;
use App\Models\Country;
use App\Models\CountryState;
use App\Services\CompanyRoleProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?Company $company = null;

    public string $code = '';
    public string $name = '';
    public string $legal_name = '';
    public string $tax_id = '';
    public string $status = 'active';
    public string $address = '';
    public string $city = '';
    public ?int $country_id = null;
    public ?int $country_state_id = null;

    public function mount(?Company $company = null): void
    {
        $defaultCountryId = Country::where('iso2', 'VE')->value('id');

        if ($company?->exists) {
            $this->company = $company;
            $this->code = $company->code ?? '';
            $this->name = $company->name;
            $this->legal_name = $company->legal_name ?? '';
            $this->tax_id = $company->tax_id ?? '';
            $this->status = $company->status;
            $this->address = $company->address ?? '';
            $this->city = $company->city ?? '';
            $this->country_id = $company->country_id ?: $defaultCountryId;
            $this->country_state_id = $company->country_state_id;
        } else {
            $this->country_id = $defaultCountryId;
        }
    }

    public function updatedCountryId(): void
    {
        $this->country_state_id = null;
    }

    public function save(CompanyRoleProvisioner $provisioner)
    {
        $data = $this->validate([
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('companies', 'code')
                    ->ignore($this->company?->id)
                    ->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => [
                'required',
                'string',
                'max:50',
                Rule::unique('companies', 'tax_id')
                    ->ignore($this->company?->id)
                    ->whereNull('deleted_at'),
            ],
            'status' => ['required', Rule::in(array_keys(Company::STATUSES))],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'country_state_id' => [
                'nullable',
                'integer',
                Rule::exists('country_states', 'id')->when($this->country_id, fn ($q) => $q->where('country_id', $this->country_id)),
            ],
        ]);

        $data['code'] = $data['code'] ?: null;
        $data['legal_name'] = $data['legal_name'] ?: null;
        $data['address'] = $data['address'] ?: null;
        $data['city'] = $data['city'] ?: null;
        $data['country_id'] = $data['country_id'] ?: null;
        $data['country_state_id'] = $data['country_state_id'] ?: null;

        if ($this->company?->exists) {
            DB::transaction(function () use ($data, $provisioner) {
                $this->company->update($data);
                // Repara empresas antiguas que no tuvieran sus roles (no toca los existentes)
                $provisioner->provision($this->company);
            });

            $message = 'Empresa actualizada correctamente.';
        } else {
            DB::transaction(function () use ($data, $provisioner) {
                $company = Company::create($data);
                $provisioner->provision($company);
            });

            $message = 'Empresa creada con sus roles: empresa, freelancer y freelancer-senior.';
        }

        session()->flash('status', $message);

        return redirect()->route('admin.empresas.index');
    }

    public function render()
    {
        $countries = Country::where('is_active', true)->orderBy('name')->get();
        $states = $this->country_id
            ? CountryState::where('country_id', $this->country_id)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();

        return view('livewire.admin.companies.form', [
            'countries' => $countries,
            'states' => $states,
        ]);
    }
}
