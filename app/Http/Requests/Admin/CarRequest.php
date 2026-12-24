<?php

namespace App\Http\Requests\Admin;

use App\Enums\CarStatus;
use App\Support\CarGallery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarRequest extends FormRequest
{
    public const TRANSMISSIONS = ['manual' => 'Manual', 'automatic' => 'Matik'];

    public const FUELS = ['bensin' => 'Bensin', 'diesel' => 'Diesel', 'hybrid' => 'Hybrid', 'listrik' => 'Listrik'];

    public function authorize(): bool
    {
        // Hak akses sudah diperiksa middleware permission:cars.manage di route.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // " k 1234  ab " menjadi "K 1234 AB" agar plat kembar tidak lolos.
            'license_plate' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $this->input('license_plate')))),
        ]);
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'license_plate' => ['required', 'string', 'max:15', Rule::unique('cars', 'license_plate')->ignore($this->route('car'))],
            'year' => ['required', 'integer', 'min:1990', 'max:'.(now()->year + 1)],
            'odometer' => ['required', 'integer', 'min:0', 'max:5000000'],
            'transmission' => ['required', Rule::in(array_keys(self::TRANSMISSIONS))],
            'fuel_type' => ['required', Rule::in(array_keys(self::FUELS))],
            'passenger_capacity' => ['required', 'integer', 'min:1', 'max:60'],
            'price_per_day' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'status' => ['required', Rule::enum(CarStatus::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'features' => ['nullable', 'string', 'max:500'],
            'terms' => ['nullable', 'string', 'max:2000'],
        ] + ($this->isMethod('post') ? CarGallery::rules() : []);
    }

    public function messages(): array
    {
        return CarGallery::messages() + [
            'license_plate.unique' => 'Plat nomor sudah dipakai (periksa juga daftar mobil terhapus).',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'kategori', 'name' => 'nama mobil', 'brand' => 'merek', 'model' => 'model',
            'license_plate' => 'plat nomor', 'year' => 'tahun', 'odometer' => 'odometer', 'transmission' => 'transmisi',
            'fuel_type' => 'bahan bakar', 'passenger_capacity' => 'jumlah kursi',
            'price_per_day' => 'harga per hari', 'status' => 'status',
        ];
    }

    /** Data siap simpan ke tabel cars. */
    public function carData(): array
    {
        $data = collect($this->validated())->except('photos')->all();

        // "AC, Audio, Kamera mundur" disimpan sebagai array.
        $data['features'] = array_values(array_filter(array_map('trim', explode(',', $data['features'] ?? ''))));

        return $data;
    }
}
