<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { Copy, Ticket } from "@lucide/vue";
import { computed } from "vue";
import { toast } from "vue-sonner";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import StoreLayout from "@/layouts/StoreLayout.vue";
import { copyText } from "@/lib/clipboard";
import { formatPrice } from "@/lib/format";
import { index as productsIndex } from "@/routes/products";
import type { MyCoupon, RewardTier } from "@/types/store";

defineOptions({ layout: StoreLayout });

const props = defineProps<{
    coupons: MyCoupon[];
    tiers: RewardTier[];
    valid_days: number;
}>();

// The server sends them already sorted: usable first, then used, then expired.
const available = computed(() =>
    props.coupons.filter((coupon) => coupon.status === "available"),
);
const past = computed(() =>
    props.coupons.filter((coupon) => coupon.status !== "available"),
);

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString("en-US", { dateStyle: "medium" });

// "Expires in 12 days" / "Expires today": how long a usable coupon has left.
function timeLeft(iso: string | null): string {
    if (!iso) return "No expiry date";

    const days = Math.ceil((new Date(iso).getTime() - Date.now()) / 86_400_000);

    if (days <= 0) return "Expires today";

    return days === 1 ? "Expires tomorrow" : `Expires in ${days} days`;
}

async function copy(code: string) {
    (await copyText(code))
        ? toast.success(`${code} copied`)
        : toast.error("Could not copy. Select the code and copy it by hand.");
}

// The same text the checkout shows: "up to $20 · min order $50".
function limits(coupon: MyCoupon): string {
    const parts: string[] = [];

    if (coupon.max_discount !== null)
        parts.push(`up to ${formatPrice(coupon.max_discount)}`);

    if (coupon.min_subtotal > 0)
        parts.push(`min order ${formatPrice(coupon.min_subtotal)}`);

    return parts.length ? parts.join(" · ") : "No limits";
}

const statusLabel = { used: "Used", expired: "Expired" } as const;
</script>

<template>
    <Head title="My coupons" />

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight">My coupons</h1>
        <p class="mt-1 text-sm text-muted-foreground">
            Rewards you earned and gifts you received. They are applied at
            checkout with one click.
        </p>

        <!-- AVAILABLE -->
        <section class="mt-8">
            <h2
                class="text-sm font-medium uppercase tracking-wider text-muted-foreground"
            >
                Ready to use ({{ available.length }})
            </h2>

            <ul v-if="available.length" class="mt-4 grid gap-4 sm:grid-cols-2">
                <li
                    v-for="coupon in available"
                    :key="coupon.id"
                    class="rounded-2xl border border-primary/40 bg-primary/5 p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-3xl font-semibold">
                            {{ coupon.percent }}%
                            <span
                                class="text-base font-normal text-muted-foreground"
                            >
                                off
                            </span>
                        </p>
                        <Badge variant="secondary">
                            {{ coupon.source === "auto" ? "Reward" : "Gift" }}
                        </Badge>
                    </div>

                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ limits(coupon) }}
                    </p>

                    <div
                        class="mt-4 flex items-center justify-between gap-2 rounded-lg border border-dashed border-border bg-background px-3 py-2"
                    >
                        <span class="font-mono text-sm font-medium">
                            {{ coupon.code }}
                        </span>
                        <button
                            type="button"
                            class="text-muted-foreground hover:text-foreground"
                            aria-label="Copy code"
                            @click="copy(coupon.code)"
                        >
                            <Copy class="size-4" />
                        </button>
                    </div>

                    <p class="mt-3 text-xs text-muted-foreground">
                        {{ timeLeft(coupon.expires_at) }}
                    </p>
                </li>
            </ul>

            <!-- EMPTY STATE: explain how to earn one -->
            <div
                v-else
                class="mt-4 rounded-2xl border border-dashed border-border px-6 py-12 text-center"
            >
                <Ticket class="mx-auto size-8 text-muted-foreground" />
                <p class="mt-3 font-medium">No coupons ready to use</p>
                <p class="mx-auto mt-1 max-w-sm text-sm text-muted-foreground">
                    Earn one by shopping: after an order is delivered you get a
                    coupon for your next one.
                </p>
                <Button class="mt-5" as-child>
                    <Link :href="productsIndex()">Start shopping</Link>
                </Button>
            </div>
        </section>

        <!-- HOW REWARDS WORK -->
        <section
            v-if="tiers.length"
            class="mt-8 rounded-2xl border border-border bg-card p-5"
        >
            <h2 class="font-medium">How rewards work</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                When an order is delivered, you earn a coupon for the next one,
                valid for {{ valid_days }} days.
            </p>
            <ul class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                <li
                    v-for="tier in tiers"
                    :key="tier.min"
                    class="flex items-center justify-between rounded-lg bg-muted px-3 py-2"
                >
                    <span>Orders of {{ formatPrice(tier.min) }} or more</span>
                    <span class="font-semibold">{{ tier.percent }}% off</span>
                </li>
            </ul>
        </section>

        <!-- USED AND EXPIRED -->
        <section v-if="past.length" class="mt-8">
            <h2
                class="text-sm font-medium uppercase tracking-wider text-muted-foreground"
            >
                Used and expired ({{ past.length }})
            </h2>

            <ul
                class="mt-4 divide-y divide-border rounded-2xl border border-border bg-card"
            >
                <li
                    v-for="coupon in past"
                    :key="coupon.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 opacity-70"
                >
                    <div>
                        <p class="font-mono text-sm font-medium">
                            {{ coupon.code }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ coupon.percent }}% off &middot;
                            <template v-if="coupon.used_at">
                                used {{ formatDate(coupon.used_at) }}
                            </template>
                            <template v-else-if="coupon.expires_at">
                                expired {{ formatDate(coupon.expires_at) }}
                            </template>
                        </p>
                    </div>
                    <Badge variant="outline">
                        {{ statusLabel[coupon.status as "used" | "expired"] }}
                    </Badge>
                </li>
            </ul>
        </section>
    </div>
</template>
