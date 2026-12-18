<?php

namespace App\Http\Requests\Admin;

use App\Enums\KondisiUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ubah kondisi sejumlah unit stok jumlah (mis. 2 gunting rusak → baik setelah diperbaiki). */
class UbahKondisiStokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'dari' => ['required', Rule::enum(KondisiUnit::class)],
            'menjadi' => ['required', Rule::enum(KondisiUnit::class), 'different:dari'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000'],
            'keterangan' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'dari' => 'kondisi asal',
            'menjadi' => 'kondisi baru',
            'keterangan' => 'keterangan perubahan',
        ];
    }

    public function messages(): array
    {
        return ['menjadi.different' => 'Kondisi baru harus berbeda dengan kondisi asal.'];
    }
}
