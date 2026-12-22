import type { OrderDetail, Paginated } from "@/types/store";

// One row of the admin product list, exactly what Admin\ProductController builds.
export interface AdminProduct {
    id: number;
    name: string;
    slug: string;
    category: string | null;
    image: string | null;
    has_images: boolean;
    base_price: number;
    discount_price: number | null;
    stock_total: number;
    colors_count: number;
    is_best_seller: boolean;
    is_active: boolean;
    hidden_by_season: boolean; // active, but hidden from the store by the season rule
}

export interface AdminProductFilters {
    search?: string;
    category?: string;
    status?: string;
}

export interface AdminDashboardStats {
    orders_today: number;
    pending: number;
    sales_month: number;
    customers: number;
    low_stock: number;
    out_of_stock: number;
}

export interface AdminRecentOrder {
    id: number;
    number: string;
    customer: string;
    total: number;
    status: { value: string; label: string };
    placed_at: string;
}

export interface Season {
    id: number;
    name: string;
    slug: string;
    is_active: boolean;
    products_count: number;
}

export type AdminProductPage = Paginated<AdminProduct>;

export interface AdminCategoryOption {
    id: number;
    slug: string;
    label: string;
}

export interface AdminAttributeGroup {
    id: number;
    name: string;
    slug: string;
    values: { id: number; value: string; is_active: boolean }[];
}

// What the edit page receives about the product (null on the "create" page).
export interface AdminProductFormData {
    id: number;
    name: string;
    slug: string;
    category_id: number;
    description: string | null;
    base_price: number;
    discount_price: number | null;
    is_best_seller: boolean;
    is_active: boolean;
    attribute_values: number[];
}

export interface AdminColorImage {
    id: number;
    url: string;
    is_primary: boolean;
}

export interface AdminColorSummary {
    id: number;
    name: string;
    hex: string;
    images: AdminColorImage[];
    variants: AdminVariant[];
}

// One size of one color.
export interface AdminVariant {
    id: number;
    size: string;
    stock: number;
    price: number | null; // null = uses the product's price
}

// The size lists, sent by the server so the screen never has its own copy to forget to update.
export interface SizeOptions {
    tops: string[];
    bottoms: string[];
    standard_tops: string[];
    standard_bottoms: string[];
}

export interface AdminCoupon {
    id: number;
    code: string;
    source: "auto" | "admin" | "promo";
    customer: { name: string; email: string } | null;
    percent: number;
    max_discount: number | null;
    min_subtotal: number;
    expires_at: string | null;
    used_at: string | null;
    created_at: string;
    status: "available" | "used" | "expired";
    max_uses: number | null; // promo only
    times_used: number; // promo only
    once_per_customer: boolean; // promo only
    is_featured: boolean; // promo only: shown in the home page banner
    banner_title: string | null;
    banner_text: string | null;
    saved: number; // promo only: money discounted by orders that used it
    sales: number; // promo only: total of those orders
}

export interface AdminCouponFilters {
    status?: string;
    source?: string;
    search?: string;
}

export interface AdminTier {
    id: number;
    min_subtotal: number;
    percent: number;
    max_discount: number | null;
}

export interface CustomerOption {
    id: number;
    name: string;
    email: string;
}

// The filters in the address bar of both review lists. They come back from the server as strings or numbers.
export type AdminReviewFilters = {
    status?: string; // "visible" | "hidden"
    rating?: string | number; // 1 to 5
    search?: string;
};

// One PRODUCT review row (Admin\ReviewController@index)
export type AdminReview = {
    id: number;
    rating: number;
    title: string | null;
    body: string | null;
    is_visible: boolean;
    created_at: string;
    customer: { name: string; email: string } | null; // null if the customer was deleted
    product: { name: string } | null; // null only if the product row is gone for good
};

// One TESTIMONIAL row (Admin\TestimonialController@index): what a customer wrote about their whole order.
export type AdminTestimonial = {
    id: number;
    name: string | null;
    customer: { name: string; email: string } | null;
    order_id: number | null;
    rating: number; // overall experience, 1 to 5
    quote: string;
    is_active: boolean;
    on_homepage: boolean; // visible + 4 or 5 stars + has text
    created_at: string;
};

// One category on the Categories page. Main categories have `children`, sub-categories don't.
export interface AdminCategoryNode {
    id: number;
    name: string;
    slug: string;
    parent_id: number | null;
    is_active: boolean;
    products_count: number;
    children?: AdminCategoryNode[];
}

// One choice in the "Parent category" select.
export interface AdminCategoryParent {
    id: number;
    name: string;
}

// One value (e.g. "Cotton") on the Attributes page.
export interface AdminManagedValue {
    id: number;
    value: string;
    is_active: boolean;
    products_count: number;
}

// One group (Fabric, Fit, Occasion) with its values on the Attributes page.
export interface AdminManagedGroup {
    id: number;
    name: string;
    slug: string;
    values: AdminManagedValue[];
}

export interface AdminCategoryFilters {
    search?: string;
}

// One row of the admin orders list, exactly what Admin\OrderController@index builds.
export interface AdminOrderRow {
    id: number;
    number: string; // "ORD-000012"
    placed_at: string; // ISO 8601 date (toIso8601String); format it in the page
    customer: { name: string; email: string };
    pieces: number; // total quantity of all items in the order
    payment: { method: string; status: string; paid: boolean };
    total: number;
    status: { value: string; label: string };
}

// The paginated list (data, links, next/prev URLs...), built from your existing Paginated<T>.
export type AdminOrderPage = Paginated<AdminOrderRow>;

// The filters in the address bar (the keys OrderFilterRequest validates).
export interface AdminOrderFilters {
    status?: string;
    search?: string;
    from?: string;
    to?: string;
}

// The numbers on the status tabs: "all" plus one key per status ("pending", "processing", ...).
export type AdminOrderCounts = Record<string, number> & { all: number };

// The order page: the same data the customer sees (OrderPresenter::detail) plus who the customer is.
// "extends" copies every field of OrderDetail and adds "customer" on top.
export interface AdminOrderDetail extends OrderDetail {
    customer: { name: string; email: string };
}

// One status button on the admin order page (the "actions" prop of OrderController@show).
export interface AdminOrderAction {
    value: string;
    label: string;
    destructive: boolean; // true for "Cancel order", so the button is red
}

// One row of the admin customers list (Admin\CustomerController@index).
export interface AdminCustomerRow {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    orders_count: number;
    total_spent: number; // cancelled orders are not counted
    last_order_at: string | null; // ISO date, null if they never ordered
    joined_at: string; // ISO date
}

export type AdminCustomerPage = Paginated<AdminCustomerRow>;

// The filters in the address bar.
export interface AdminCustomerFilters {
    search?: string;
    orders?: string; // "with" | "none"
    sort?: string; // "newest" | "oldest" | "name" | "orders" | "spent"
}

// The numbers at the top of the list.
export interface AdminCustomerStats {
    total: number;
    new_30: number; // registered in the last 30 days
    buyers: number; // has placed at least one order
}

// The customer page (Admin\CustomerController@show).
export interface AdminCustomerDetail {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_admin: boolean;
    verified: boolean; // has confirmed the email address
    joined_at: string;
    cart_reminders_off: boolean; // unsubscribed from abandoned-cart emails
}

export interface AdminCustomerSummary {
    orders_count: number;
    total_spent: number;
    average_order: number;
    last_order_at: string | null;
    reviews_count: number;
    wishlist_count: number;
}

export interface AdminCustomerOrder {
    id: number;
    number: string;
    placed_at: string;
    status: { value: string; label: string };
    payment: { method: string; status: string };
    total: number;
}

export interface AdminCustomerAddress {
    id: number;
    label: string; // the category: Home, Work...
    line: string;
    district: string | null;
    city: string;
    postal_code: string | null;
    phone: string;
    is_default: boolean;
}

export interface AdminCustomerCoupon {
    id: number;
    code: string;
    percent: number;
    source: "auto" | "admin" | "promo";
    status: "available" | "used" | "expired";
    expires_at: string | null;
}

export interface AdminMilestone {
    year: string;
    title: string;
    text: string;
}

// The settings page (Admin\SiteSettingController@edit).
export interface AdminSiteSettings {
    contact_email: string;
    contact_phone: string;
    contact_address: string;
    contact_hours: string;
    history_title: string;
    history_description: string;
    history_image_url: string | null;
    milestones: AdminMilestone[];
}
