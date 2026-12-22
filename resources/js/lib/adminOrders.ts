// Shared by the admin order pages: money formatting and status badge colors.

// Formats 19.5 as "$19.50".
export const money = (value: number): string =>
    new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: "USD",
    }).format(value);

// Tailwind classes for the little colored pill that shows a status.
// The /15 means "15% opacity", which keeps the pills soft in both light and dark mode.
export function statusClasses(status: string): string {
    switch (status) {
        case "processing":
            return "bg-primary/15 text-primary";
        case "shipped":
            return "bg-sky-500/15 text-sky-600 dark:text-sky-400";
        case "delivered":
            return "bg-emerald-500/15 text-emerald-600 dark:text-emerald-400";
        case "cancelled":
            return "bg-destructive/15 text-destructive";
        default: // pending
            return "bg-muted text-muted-foreground";
    }
}
