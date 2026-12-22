<?php

namespace App\Support;

use App\Models\Review;
use App\Models\Testimonial;

class ReviewPresenter
{
    // A review as the PUBLIC sees it. Expects the review loaded with its 'user'.
    public static function item(Review $review): array
    {
        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'author' => $review->user->publicName(), // shortened name, never the full one
            'date' => $review->created_at->toIso8601String(),
        ];
    }

    // A customer's OWN review, to fill the edit form.
    public static function mine(Review $review): array
    {
        return [
            'rating' => $review->rating,
            'title' => $review->title,
            'body' => $review->body,
        ];
    }

    // A customer's OWN testimonial, shown on their order page after they sent it.
    public static function testimonial(Testimonial $testimonial): array
    {
        return [
            'rating' => $testimonial->rating,
            'quote' => $testimonial->quote,
        ];
    }
}
