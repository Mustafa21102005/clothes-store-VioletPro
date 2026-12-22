<?php

namespace App\Support;

// The ONLY place where the store's sizes are defined. The admin editor, the store's filters and the sorting all read it.
class Sizes
{
    public const TOPS = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];

    public const BOTTOMS = ['28', '30', '32', '34', '36', '38', '40'];

    // The two quick-add buttons in the admin add exactly these.
    public const STANDARD_TOPS = ['S', 'M', 'L', 'XL', 'XXL'];

    public const STANDARD_BOTTOMS = ['30', '32', '34', '36'];

    // Every allowed size, already in the order the store should show them (letters first, then waist numbers).
    public const ALL = [...self::TOPS, ...self::BOTTOMS];
}
