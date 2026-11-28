<?php

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'author' => [
                'required',
                'string',
                'max:100'
            ],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000']
        ];
    }

    public function messages(): array
    {
        return [
            'author.required' => __('review.author'), 'author.string' => __('review.author'), 'author.max' => __('review.author'),
            'rating.required' => __('review.rating'), 'rating.integer' => __('review.rating'), 'rating.between' => __('review.rating'),
            'title.required' => __('review.title'), 'title.string' => __('review.title'), 'title.max' => __('review.title'),
            'body.required' => __('review.body'), 'body.string' => __('review.body'), 'body.max' => __('review.body'),
        ];
    }
}
