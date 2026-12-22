// One color swatch.
export interface ProductColor {
    name: string;
    hex: string;
}

// One product card, exactly what ProductController::card() returns.
export interface ProductSummary {
    id: number;
    name: string;
    slug: string;
    category: string | null;
    base_price: number;
    final_price: number;
    on_sale: boolean;
    discount_percent: number | null;
    colors: ProductColor[];
    image: string | null;
    rating: { average: number; count: number } | null;
}

// One entry of Laravel's pagination "links" array.
export interface PaginationLink {
    url: string | null;
    label: string;
    page: number | null;
    active: boolean;
}

// Laravel's paginator, with the item type as a parameter (<T>).
export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: PaginationLink[];
}

export interface SidebarCategory {
    name: string;
    slug: string;
    children: { name: string; slug: string }[];
}

export interface SidebarAttribute {
    name: string;
    slug: string;
    values: { value: string; slug: string }[];
}

// Everything ProductController::sidebar() returns.
export interface Sidebar {
    categories: SidebarCategory[];
    attributes: SidebarAttribute[];
    colors: ProductColor[];
    sizes: string[];
    price_range: { min: number; max: number };
}

// The active filters, as they appear in the URL. Every field is optional
export interface Filters {
    category?: string;
    attr?: Record<string, string[]>; // { fabric: ["denim"], fit: ["slim"] }
    color?: string[];
    size?: string[];
    min_price?: string | number;
    max_price?: string | number;
    on_sale?: string | number | boolean; // arrives as "1" from the URL
    sort?: string;
}

export interface ProductImage {
    id: number;
    url: string;
    alt: string | null;
}

export interface ProductVariant {
    id: number;
    size: string;
    stock: number;
    in_cart: number; // how many of this size are already in the visitor's cart
    price: number;
}

// A color of the product, with its own photos and its own sizes.
export interface ProductColorDetail {
    id: number;
    name: string;
    hex: string;
    images: ProductImage[];
    variants: ProductVariant[];
}

export interface ProductDetail {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    category: { name: string; slug: string };
    parent_category: { name: string; slug: string } | null;
    base_price: number;
    final_price: number;
    on_sale: boolean;
    discount_percent: number | null;
    attributes: { name: string; value: string }[];
    colors: ProductColorDetail[];
    size_guide: "tops" | "bottoms" | "outerwear";
}

export interface CartLine {
    id: number;
    quantity: number;
    stock: number;
    max: number; // the most the customer can have of this line
    size: string;
    color: ProductColor;
    product: { name: string; slug: string };
    image: string | null;
    unit_price: number;
    line_total: number;
    issue: string | null; // a warning to show, or null
}

export interface AddressCategory {
    id: number;
    name: string;
    taken?: boolean; // true when the customer already has an address in this category
}

// Exactly what AddressPresenter::card() returns.
export interface Address {
    id: number;
    category: AddressCategory;
    recipient_name: string;
    phone: string;
    city: string;
    district: string | null;
    line: string;
    postal_code: string | null;
    is_default: boolean;
}

// One payment choice on the checkout page.
export interface PaymentOption {
    value: string;
    label: string;
    description: string;
    available: boolean;
}

// Exactly what OrderPresenter::detail() returns.
export interface OrderDetail {
    id: number;
    number: string;
    status: { value: string; label: string };
    payment: { method: string; status: string };
    placed_at: string;
    subtotal: number;
    shipping_total: number;
    discount_total: number;
    total: number;
    notes: string | null;
    can_cancel: boolean;
    coupon_code: string | null;
    timeline: TimelineEvent[];
    address: {
        label: string;
        name: string;
        phone: string;
        city: string;
        district: string | null;
        line: string;
        postal_code: string | null;
    };
    items: {
        id: number;
        product_name: string;
        color: ProductColor;
        size: string;
        quantity: number;
        unit_price: number;
        line_total: number;
        image: string | null;
    }[];
}

// One step of the timeline. "state" decides how it looks.
export interface TimelineEvent {
    status: string;
    label: string;
    at: string | null; // when it happened (null for steps still ahead)
    note: string | null;
    state: "done" | "current" | "upcoming" | "cancelled";
}

// A row of the "My orders" list, exactly what OrderPresenter::summary() returns.
export interface OrderSummary {
    id: number;
    number: string;
    status: { value: string; label: string };
    placed_at: string;
    total: number;
    items_count: number;
    images: (string | null)[];
    more: number;
}

// The coupon currently applied on the checkout page.
export interface AppliedCoupon {
    code: string;
    percent: number;
    max_discount: number | null;
    discount: number; // the money taken off this order
}

// A coupon the customer owns and can apply with one click.
export interface AvailableCoupon {
    code: string;
    percent: number;
    max_discount: number | null;
    min_subtotal: number;
    expires_at: string | null;
}

// One category block on the homepage.
export interface HomeCategorySection {
    name: string;
    slug: string;
    products: ProductSummary[];
}

// One step of the rewards program (spend at least "min" to earn "percent" off).
export interface RewardTier {
    min: number;
    percent: number;
}

export interface Testimonial {
    id: number | string;
    name: string;
    location: string | null;
    rating: number;
    quote: string;
}

// The customer's own review, used to fill the edit form.
export interface MyReview {
    rating: number;
    title: string | null;
    body: string | null;
}

// A public review in the list.
export interface ReviewItem {
    id: number;
    rating: number;
    title: string | null;
    body: string | null;
    author: string;
    date: string;
}

export interface ReviewSummary {
    average: number;
    count: number;
    distribution: Record<number, number>; // { 5: 8, 4: 3, 3: 0, 2: 1, 1: 0 }
}

export interface ProductReviews {
    summary: ReviewSummary;
    items: ReviewItem[];
    shown: number;
    has_more: boolean;
}

// The customer's OWN testimonial about an order (OrderController::show -> ReviewPresenter::testimonial).
export interface MyTestimonial {
    rating: number; // 1 to 5
    quote: string;
}

// One product row of a delivered order, for the "Review your items" card (OrderController::show -> review_items).
export interface OrderReviewItem {
    product_id: number;
    name: string;
    image: string | null;
    review: MyReview | null; // the customer's review of it, or null if not reviewed yet
}

// One coupon on the "My coupons" page.
export interface MyCoupon {
    id: number;
    code: string;
    source: "auto" | "admin"; // auto = a reward, admin = a gift
    percent: number;
    max_discount: number | null;
    min_subtotal: number;
    expires_at: string | null;
    used_at: string | null;
    status: "available" | "used" | "expired";
}

// One result of the store search: a normal product card, plus whether it can be bought.
export interface SearchResult extends ProductSummary {
    availability: "available" | "out_of_stock" | "out_of_season" | "hidden"; // "hidden" is only ever sent to admins
    url: string | null; // where a click goes (null = the card is not a link)
}

// The promo shown in the banner at the top of the home page (HomeController::featuredPromo).
export interface HomePromo {
    code: string;
    percent: number;
    title: string;
    text: string | null; // null = the banner writes its own sentence
    max_discount: number | null;
    min_subtotal: number;
    expires_at: string | null;
    uses_left: number | null; // null = unlimited
    once_per_customer: boolean;
}

// The footer's contact details (shared with every page as page.props.site.contact).
export interface SiteContact {
    email: string;
    phone: string;
    address: string;
    hours: string;
}

export interface HistoryMilestone {
    year: string;
    title: string;
    text: string;
}

// The "Our history" section on the home page.
export interface HomeHistory {
    title: string;
    paragraphs: string[];
    image: string | null;
    milestones: HistoryMilestone[];
}
