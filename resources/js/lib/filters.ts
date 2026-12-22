import type { Filters } from "@/types/store";

// The URL sends on_sale as the text "1", but our code might also set true or 1.
// This accepts all of them, so the rest of the code never has to worry.
export function isOnSale(value: Filters["on_sale"]): boolean {
    return value === true || value === 1 || value === "1" || value === "true";
}

// Builds the object that becomes the URL query string, WITHOUT empty values.
// Without this, unchecking the last "Denim" box would leave "attr[fabric][]=" (empty) in the URL.
export function cleanFilters(filters: Filters): Record<string, unknown> {
    const query: Record<string, unknown> = {};

    if (filters.category) query.category = filters.category;

    const attr = Object.fromEntries(
        Object.entries(filters.attr ?? {}).filter(
            ([, values]) => values.length > 0,
        ),
    );
    if (Object.keys(attr).length > 0) query.attr = attr;

    if (filters.color?.length) query.color = filters.color;
    if (filters.size?.length) query.size = filters.size;

    if (filters.min_price !== undefined && filters.min_price !== "")
        query.min_price = filters.min_price;
    if (filters.max_price !== undefined && filters.max_price !== "")
        query.max_price = filters.max_price;

    if (isOnSale(filters.on_sale)) query.on_sale = 1;

    // "newest" is the default, so it doesn't need to clutter the URL.
    if (filters.sort && filters.sort !== "newest") query.sort = filters.sort;

    return query;
}
