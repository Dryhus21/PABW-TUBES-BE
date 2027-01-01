<?php

namespace Modules\Penyaluran\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class PenyaluranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
