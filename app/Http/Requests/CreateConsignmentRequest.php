<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateConsignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'max:255'],
            'brand_id'          => ['required', 'integer', 'exists:brands,id'],
            'category_id'       => ['required', 'integer', 'exists:categories,id'],
            'weight_class'      => ['required', 'string', 'in:2U,3U,4U,5U'],
            'grip_size'         => ['required', 'string', 'in:G4,G5,G6'],
            'balance'           => ['required', 'string', 'max:100'],
            'flex'              => ['required', 'string', 'max:100'],
            'max_tension_lbs'   => ['required', 'integer', 'between:20,35'],
            'year'              => ['nullable', 'integer', 'between:2010,2030'],
            'condition_grade'   => ['required', 'string', 'in:A,B,C'],
            'condition_percent' => ['required', 'integer', 'between:80,99'],
            'condition_note'    => ['required', 'string', 'min:10', 'max:2000'],
            'seller_price'      => ['required', 'numeric', 'min:100000', 'max:50000000'],
            'images'            => ['required', 'array', 'min:4', 'max:8'],
            'images.*'          => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'              => 'Vui lòng nhập tên cây vợt.',
            'name.max'                   => 'Tên cây vợt không được vượt quá 255 ký tự.',
            'brand_id.required'          => 'Vui lòng chọn thương hiệu vợt.',
            'brand_id.exists'            => 'Thương hiệu đã chọn không hợp lệ.',
            'category_id.required'       => 'Vui lòng chọn danh mục phù hợp.',
            'category_id.exists'         => 'Danh mục đã chọn không tồn tại.',
            'weight_class.required'      => 'Vui lòng chọn trọng lượng vợt (VD: 3U, 4U).',
            'weight_class.in'            => 'Trọng lượng vợt phải là 2U, 3U, 4U hoặc 5U.',
            'grip_size.required'         => 'Vui lòng chọn chu vi cán cầm (VD: G5).',
            'grip_size.in'               => 'Chu vi cán cầm phải là G4, G5 hoặc G6.',
            'balance.required'           => 'Vui lòng chọn điểm cân bằng của vợt.',
            'flex.required'              => 'Vui lòng chọn độ cứng thân đũa.',
            'max_tension_lbs.required'   => 'Vui lòng nhập mức căng dây tối đa khuyến nghị.',
            'max_tension_lbs.between'    => 'Mức căng tối đa nên nằm trong khoảng từ 20 đến 35 LBS.',
            'year.between'               => 'Năm sản xuất không hợp lệ (2010 - 2030).',
            'condition_grade.required'   => 'Vui lòng chọn phân hạng tình trạng (A, B hoặc C).',
            'condition_grade.in'         => 'Phân hạng tình trạng phải là A (Siêu lướt), B (Đẹp) hoặc C (Khá).',
            'condition_percent.required' => 'Vui lòng nhập độ mới thực tế (%).',
            'condition_percent.between'  => 'Độ mới thực tế phải từ 80% đến 99%.',
            'condition_note.required'    => 'Vui lòng mô tả chi tiết tình trạng vết xước, nước sơn, gen cước.',
            'condition_note.min'         => 'Mô tả tình trạng tối thiểu 10 ký tự để shop dễ kiểm định.',
            'seller_price.required'      => 'Vui lòng nhập giá bạn mong muốn thu về.',
            'seller_price.min'           => 'Giá mong muốn tối thiểu là 100.000đ.',
            'seller_price.max'           => 'Giá mong muốn tối đa là 50.000.000đ.',
            'images.required'            => 'Vui lòng tải lên từ 4 đến 8 ảnh chụp thật của cây vợt.',
            'images.min'                 => 'Cần tải lên tối thiểu 4 bức ảnh (khung, thân, chụp cán, tem) để kiểm định.',
            'images.max'                 => 'Chỉ được tải lên tối đa 8 bức ảnh.',
            'images.*.image'             => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'images.*.mimes'             => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WEBP.',
            'images.*.max'               => 'Mỗi bức ảnh dung lượng không được vượt quá 5MB.',
        ];
    }
}
