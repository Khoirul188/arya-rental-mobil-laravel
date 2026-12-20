<?php

namespace App\Http\Requests\Admin;

use App\Enums\CarStatus;
use App\Enums\RentalType;
use App\Support\Phone;
use App\Support\RentalPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pemesanan yang dibuat Admin untuk pelanggan yang datang langsung atau lewat WhatsApp. */
class AdminBookingRequest extends FormRequest
{
    public const SOURCES = [
        'walk_in' => 'Datang langsung',
        'whatsapp' => 'WhatsApp',
        'phone' => 'Telepon',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('bookings.create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
    }

    public function rules(): array
    {
        return [
            'car_id' => ['required', Rule::exists('cars', 'id')->whereNull('deleted_at')->where('status', CarStatus::Active->value)],
            'source' => ['required', Rule::in(array_keys(self::SOURCES))],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^08[0-9]{8,13}$/'],
            'address' => ['required', 'string', 'max:500'],
            'rental_type' => ['required', Rule::enum(RentalType::class)],
            // Pelanggan di tempat boleh mulai sekarang, jadi aturan "2 jam sebelumnya" tidak berlaku.
            'start_at' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:'.now()->subMinutes(10)->format('Y-m-d\TH:i'),
                'before_or_equal:'.now()->addYear()->format('Y-m-d\TH:i')],
            'end_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:start_at', function ($attribute, $value, $fail) {
                $start = strtotime((string) $this->input('start_at'));
                $type = RentalType::tryFrom((string) $this->input('rental_type'));

                if ($start && $type && strtotime((string) $value) - $start < RentalPolicy::minHours($type) * 3600) {
                    $fail('Lama sewa minimal '.RentalPolicy::minHours($type).' jam untuk layanan '.strtolower($type->label()).'.');
                }

                if ($start && strtotime((string) $value) - $start > 90 * 86400) {
                    $fail('Lama sewa maksimal 90 hari.');
                }
            }],
            'promo_code' => ['nullable', 'string', 'max:30'],
            'pickup_location' => ['required', 'string', 'max:255'],
            'return_location' => ['required', 'string', 'max:255'],
            'ktp' => ['exclude_unless:rental_type,self_drive', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sim' => ['exclude_unless:rental_type,self_drive', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'approve_now' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'car_id.exists' => 'Pilih mobil yang aktif.',
            'phone.regex' => 'Nomor WhatsApp harus diawali 08 atau 62 dan berisi 10-15 angka.',
            'start_at.after_or_equal' => 'Jadwal mulai tidak boleh sudah lewat.',
            'start_at.before_or_equal' => 'Jadwal mulai paling jauh satu tahun dari sekarang.',
            'end_at.after' => 'Jadwal selesai harus lebih akhir dari jadwal mulai.',
            'date_format' => 'Format :attribute tidak valid.',
            'mimes' => ':attribute harus berupa foto JPG, PNG, atau WEBP.',
            'ktp.max' => ':attribute maksimal 4 MB.',
            'sim.max' => ':attribute maksimal 4 MB.',
            'uploaded' => ':attribute gagal diunggah. Coba foto yang ukurannya lebih kecil.',
        ];
    }

    public function attributes(): array
    {
        return [
            'car_id' => 'Mobil', 'source' => 'Asal pesanan', 'name' => 'Nama', 'phone' => 'Nomor WhatsApp', 'address' => 'Alamat',
            'rental_type' => 'Jenis layanan', 'start_at' => 'Jadwal mulai', 'end_at' => 'Jadwal selesai',
            'pickup_location' => 'Lokasi ambil / penjemputan', 'return_location' => 'Lokasi kembali / tujuan',
            'ktp' => 'Foto KTP', 'sim' => 'Foto SIM',
        ];
    }
}
