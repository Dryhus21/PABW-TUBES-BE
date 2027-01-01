<?php

namespace Modules\Karier\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class KarierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
