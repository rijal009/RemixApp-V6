<?php

namespace App\Http\Requests;

use App\Models\Barang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_barang' => trim((string) $this->input('nama_barang', '')),
            'model_barang' => trim((string) $this->input('model_barang', '')),
            'sn_barang' => trim((string) $this->input('sn_barang', '')),
            'pengguna' => trim((string) $this->input('pengguna', '')) ?: null,
            'qrcode' => trim((string) $this->input('qrcode', '')),
        ]);
    }

    public function rules(): array
    {
        /** @var Barang $barang */
        $barang = $this->route('barang');

        return [
            'nama_barang' => ['required', 'string', 'max:120'],
            'model_barang' => ['required', 'string', 'max:120'],
            'sn_barang' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($barang): void {
                    $exists = Barang::query()
                        ->where('id', '!=', $barang->id)
                        ->whereRaw('LOWER(sn_barang) = ?', [mb_strtolower((string) $value)])
                        ->exists();

                    if ($exists) {
                        $fail('Peringatan: SN Barang "' . $value . '" sudah digunakan oleh barang lain. Nomor seri tidak boleh diinput dobel.');
                    }
                },
            ],
            'pengguna' => ['nullable', 'string', 'max:120'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'qrcode' => ['nullable', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'status_barang' => ['required', Rule::in(Barang::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'model_barang.required' => 'Model barang wajib diisi.',
            'sn_barang.required' => 'SN Barang wajib diinput secara manual.',
            'tanggal.required' => 'Tanggal pencatatan wajib diisi.',
            'status_barang.required' => 'Status barang wajib dipilih.',
            'gambar.image' => 'File gambar harus berupa foto yang valid.',
            'gambar.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
