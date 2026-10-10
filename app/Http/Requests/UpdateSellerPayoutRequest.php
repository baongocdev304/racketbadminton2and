<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSellerPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'phone'          => ['required', 'string', 'regex:/^(0[3|5|7|8|9])[0-9]{8}$/'],
            'bank_name'      => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:6', 'max:30'],
            'account_holder' => ['required', 'string', 'min:3', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required'          => 'Vui lòng nhập số điện thoại liên hệ.',
            'phone.regex'             => 'Số điện thoại không đúng định dạng (VD: 0901234567).',
            'bank_name.required'      => 'Vui lòng chọn hoặc nhập tên ngân hàng.',
            'account_number.required' => 'Vui lòng nhập số tài khoản ngân hàng.',
            'account_number.regex'    => 'Số tài khoản chỉ được bao gồm các chữ số.',
            'account_number.min'      => 'Số tài khoản tối thiểu 6 chữ số.',
            'account_holder.required' => 'Vui lòng nhập tên chủ tài khoản thụ hưởng.',
            'account_holder.min'      => 'Tên chủ tài khoản tối thiểu 3 ký tự.',
        ];
    }
}
