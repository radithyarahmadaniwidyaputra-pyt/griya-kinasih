<?php

namespace App\Http\Requests\Rental;

use App\Enums\PropertyDuration;
use App\Models\Property;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StoreRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxStartDate = Carbon::today()->addDays(7)->toDateString();

        return [
            'property_id' => ['required', 'string', 'exists:properties,id'],
            'start_date' => [
                'required',
                'date',
                'after_or_equal:today',
                "before_or_equal:{$maxStartDate}",
            ],
            'duration_count' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:12'],
            'agreed' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh sebelum hari ini.',
            'start_date.before_or_equal' => 'Tanggal mulai sewa maksimal adalah H+7 (7 hari dari hari ini).',
            'duration_count.min' => 'Durasi sewa minimal adalah 1 periode.',
            'agreed.required' => 'Anda harus menyetujui detail booking dan ketentuan sewa Griya Kinasih terlebih dahulu.',
            'agreed.accepted' => 'Anda harus menyetujui detail booking dan ketentuan sewa Griya Kinasih terlebih dahulu.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $property = Property::find($this->property_id);
            if (!$property) return;

            $count = (int) ($this->input('duration_count') ?? 1);

            if ($property->duration === PropertyDuration::ANNUAL) {
                if ($count < 1 || $count > 5) {
                    $validator->errors()->add('duration_count', 'Durasi sewa untuk ruko tahunan adalah antara 1 hingga 5 tahun.');
                }
            } else {
                if ($count < 1 || $count > 6) {
                    $validator->errors()->add('duration_count', 'Durasi sewa untuk kos bulanan adalah antara 1 hingga 6 bulan.');
                }
            }
        });
    }
}
