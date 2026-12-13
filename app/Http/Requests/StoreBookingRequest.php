<?php

namespace App\Http\Requests;

use App\Enums\RentalType;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Form publik: pelanggan memesan tanpa akun.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
    }

    public function rules(): array
    {
        return [
            'website' => ['prohibited'], // jebakan bot
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^08[0-9]{8,13}$/'],
            'address' => ['required', 'string', 'max:500'],
            'rental_type' => ['required', Rule::enum(RentalType::class)],
            'start_at' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:'.now()->subMinutes(5)->format('Y-m-d\TH:i'),
                'before_or_equal:'.now()->addYear()->format('Y-m-d\TH:i')],
            'end_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:start_at', function ($attribute, $value, $fail) {
                $start = strtotime((string) $this->input('start_at'));

                // Batas 90 hari adalah asumsi. Ubah sesuai kebijakan usaha.
                if ($start && strtotime((string) $value) - $start > 90 * 86400) {
                    $fail('Lama sewa maksimal 90 hari. Hubungi kami untuk sewa lebih lama.');
                }
            }],
            'pickup_location' => ['required', 'string', 'max:255'],
            'return_location' => ['required', 'string', 'max:255'],
            // Hanya lepas kunci yang wajib KTP dan SIM. Selain itu berkasnya diabaikan.
            'ktp' => $this->documentRules(),
            'sim' => $this->documentRules(),
        ];
    }

    /** @return array<int, string> */
    private function documentRules(): array
    {
        // Ukuran dalam KB. Browser sudah mengecilkan foto besar sebelum dikirim (public/js/arya.js).
        return ['exclude_unless:rental_type,self_drive', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'website.prohibited' => 'Pengajuan ditolak.',
            'phone.regex' => 'Nomor WhatsApp harus diawali 08 atau 62 dan berisi 10-15 angka.',
            'start_at.after_or_equal' => 'Jadwal mulai tidak boleh di masa lalu.',
            'start_at.before_or_equal' => 'Jadwal mulai paling jauh satu tahun dari sekarang.',
            'end_at.after' => 'Jadwal selesai harus lebih akhir dari jadwal mulai.',
            'date_format' => 'Format :attribute tidak valid.',
            'mimes' => ':attribute harus berupa foto JPG, PNG, atau WEBP.',
            'ktp.max' => 'Ukuran :attribute maksimal 4 MB.',
            'sim.max' => 'Ukuran :attribute maksimal 4 MB.',
            'uploaded' => ':attribute gagal diunggah. Coba foto yang ukurannya lebih kecil.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama', 'phone' => 'Nomor WhatsApp', 'address' => 'Alamat', 'rental_type' => 'Jenis layanan',
            'start_at' => 'Jadwal mulai', 'end_at' => 'Jadwal selesai',
            'pickup_location' => 'Lokasi ambil', 'return_location' => 'Lokasi kembali',
            'ktp' => 'Foto KTP', 'sim' => 'Foto SIM',
        ];
    }
}
