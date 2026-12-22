// Intl.NumberFormat formats numbers for a locale. Two formatters: one for whole prices ($29),
// one for prices with cents ($29.50), so we never show "$29.00" or "$29.5".
const whole = new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
    maximumFractionDigits: 0,
});
const cents = new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
    minimumFractionDigits: 2,
});

export function formatPrice(value: number): string {
    return Number.isInteger(value) ? whole.format(value) : cents.format(value);
}
