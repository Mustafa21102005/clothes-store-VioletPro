<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import {
    BadgePercent,
    Ban,
    Copy,
    Megaphone,
    Search,
    Send,
    Trash2,
} from "@lucide/vue";
import { useDebounceFn } from "@vueuse/core";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import {
    destroy,
    end,
} from "@/actions/App/Http/Controllers/Admin/CouponController";
import CouponTabs from "@/components/admin/CouponTabs.vue";
import PromoCouponDialog from "@/components/admin/PromoCouponDialog.vue";
import SendCouponDialog from "@/components/admin/SendCouponDialog.vue";
import Pagination from "@/components/store/Pagination.vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import FeaturePromoDialog from "@/components/admin/FeaturePromoDialog.vue";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import AdminLayout from "@/layouts/AdminLayout.vue";
import { copyText } from "@/lib/clipboard";
import { formatPrice } from "@/lib/format";
import { index as couponsIndex } from "@/routes/admin/coupons";
import type { AdminCoupon, AdminCouponFilters } from "@/types/admin";
import type { Paginated } from "@/types/store";

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    coupons: Paginated<AdminCoupon>;
    filters: AdminCouponFilters;
    counts: Record<string, number>; // { all, available, used, expired }
}>();

const ALL = "all"; // stands for "no filter" in the source select, which can't hold an empty value

const tabs = [
    { value: "", label: "All", key: "all" },
    { value: "available", label: "Available", key: "available" },
    { value: "used", label: "Used", key: "used" },
    { value: "expired", label: "Expired", key: "expired" },
];

const search = ref(props.filters.search ?? "");

type Query = NonNullable<Parameters<typeof router.get>[1]>;

// Every filter change ends up here: build the address without empty values and ask the server.
function apply(next: AdminCouponFilters) {
    const query: Record<string, string> = {};

    if (next.status) query.status = next.status;
    if (next.source) query.source = next.source;
    if (next.search) query.search = next.search;

    router.get(couponsIndex().url, query as Query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ["coupons", "filters", "counts"],
    });
}

const applySearch = useDebounceFn(
    () => apply({ ...props.filters, search: search.value }),
    400,
);
watch(search, applySearch);

function setSource(value: unknown) {
    apply({
        ...props.filters,
        source: value === ALL ? undefined : String(value),
    });
}

// STATUS BADGE: one look per status
const statusClass = {
    available: "bg-success/15 text-success",
    used: "bg-muted text-muted-foreground",
    expired: "bg-destructive/10 text-destructive",
} as const;

// A promo that hit its limit is "Used up" (a one-time coupon is just "Used").
function statusLabel(coupon: AdminCoupon): string {
    if (coupon.status === "used") {
        return coupon.source === "promo" ? "Used up" : "Used";
    }

    return coupon.status === "available" ? "Available" : "Expired";
}

const sourceLabel = { auto: "Reward", admin: "Gift", promo: "Promo" } as const;

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString("en-US", { dateStyle: "medium" });

async function copy(code: string) {
    (await copyText(code))
        ? toast.success(`${code} copied`)
        : toast.error("Could not copy. Select the code and copy it by hand.");
}

// SENDING A COUPON / CREATING A PROMO CODE
const sendOpen = ref(false);
const promoOpen = ref(false);

// DELETING. The server decides what can go: an unused coupon, or a promo nobody has used yet.
const deleting = ref<AdminCoupon | null>(null);

const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (open: boolean) => {
        if (!open) deleting.value = null;
    },
});

function confirmDelete() {
    if (!deleting.value) return;

    router.delete(destroy.url(deleting.value.id), {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
        onError: (errors) =>
            toast.error(errors.coupon ?? "Could not delete this coupon."),
    });
}

// Is the delete button offered? (The server checks it again.)
const canDelete = (coupon: AdminCoupon) =>
    coupon.source === "promo"
        ? coupon.times_used === 0
        : coupon.status !== "used";

// ENDING A PROMO (stops it from today, keeps it for the records)
const ending = ref<AdminCoupon | null>(null);

// FEATURING A PROMO on the home page (the dialog has the wording fields and the on/off buttons)
const featuring = ref<AdminCoupon | null>(null);

const featureOpen = computed({
    get: () => featuring.value !== null,
    set: (open: boolean) => {
        if (!open) featuring.value = null;
    },
});

const endOpen = computed({
    get: () => ending.value !== null,
    set: (open: boolean) => {
        if (!open) ending.value = null;
    },
});

function confirmEnd() {
    if (!ending.value) return;

    router.patch(
        end.url(ending.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => (ending.value = null),
            onError: (errors) =>
                toast.error(errors.coupon ?? "Could not end this code."),
        },
    );
}
</script>

<template>
    <Head title="Coupons" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Coupons</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Rewards customers earned, gifts you sent, and public promo
                    codes.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" @click="promoOpen = true">
                    <BadgePercent class="size-4" />
                    Create promo code
                </Button>
                <Button @click="sendOpen = true">
                    <Send class="size-4" />
                    Send a coupon
                </Button>
            </div>
        </div>

        <CouponTabs active="coupons" />

        <!-- STATUS PILLS with counts -->
        <div class="flex flex-wrap gap-2">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm transition-colors"
                :class="
                    (filters.status ?? '') === tab.value
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-border hover:bg-accent'
                "
                @click="apply({ ...filters, status: tab.value })"
            >
                {{ tab.label }}
                <span class="text-xs opacity-70">{{ counts[tab.key] }}</span>
            </button>
        </div>

        <!-- SEARCH AND SOURCE -->
        <div class="flex flex-nowrap items-center gap-3">
            <div class="relative w-full sm:w-80">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Code, customer name or email"
                    class="pl-9"
                />
            </div>

            <Select
                :model-value="filters.source ?? ALL"
                @update:model-value="setSource"
            >
                <SelectTrigger class="w-44">
                    <SelectValue placeholder="Source" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL">All sources</SelectItem>
                    <SelectItem value="auto">Rewards</SelectItem>
                    <SelectItem value="admin">Gifts</SelectItem>
                    <SelectItem value="promo">Promo codes</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- THE TABLE -->
        <div class="overflow-x-auto rounded-xl border border-border bg-card">
            <table class="w-full min-w-5xl text-sm">
                <thead>
                    <tr
                        class="border-b border-border text-left text-xs uppercase tracking-wider text-muted-foreground"
                    >
                        <th class="px-4 py-3 font-medium">Code</th>
                        <th class="px-4 py-3 font-medium">Customer</th>
                        <th class="px-4 py-3 font-medium">Discount</th>
                        <th class="px-4 py-3 font-medium">Usage</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Expires</th>
                        <th class="px-4 py-3" />
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="coupon in coupons.data"
                        :key="coupon.id"
                        class="border-b border-border/60 last:border-0"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-medium">
                                    {{ coupon.code }}
                                </span>
                                <button
                                    type="button"
                                    class="text-muted-foreground hover:text-foreground"
                                    aria-label="Copy code"
                                    @click="copy(coupon.code)"
                                >
                                    <Copy class="size-3.5" />
                                </button>
                            </div>
                            <div class="mt-1 flex flex-wrap gap-1">
                                <Badge
                                    :variant="
                                        coupon.source === 'promo'
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{ sourceLabel[coupon.source] }}
                                </Badge>
                                <Badge
                                    v-if="coupon.is_featured"
                                    variant="outline"
                                >
                                    <Megaphone class="size-3" />
                                    On home page
                                </Badge>
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <template v-if="coupon.customer">
                                <p>{{ coupon.customer.name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ coupon.customer.email }}
                                </p>
                            </template>
                            <span v-else class="text-muted-foreground">
                                Anyone
                            </span>
                        </td>

                        <td class="px-4 py-3">
                            <p class="font-medium">{{ coupon.percent }}% off</p>
                            <p class="text-xs text-muted-foreground">
                                <span v-if="coupon.max_discount !== null">
                                    up to
                                    {{ formatPrice(coupon.max_discount) }}
                                </span>
                                <span
                                    v-if="
                                        coupon.max_discount !== null &&
                                        coupon.min_subtotal > 0
                                    "
                                >
                                    &middot;
                                </span>
                                <span v-if="coupon.min_subtotal > 0">
                                    min
                                    {{ formatPrice(coupon.min_subtotal) }}
                                </span>
                                <span
                                    v-if="
                                        coupon.max_discount === null &&
                                        coupon.min_subtotal === 0
                                    "
                                >
                                    no limits
                                </span>
                            </p>
                            <p
                                v-if="
                                    coupon.source === 'promo' &&
                                    coupon.once_per_customer
                                "
                                class="text-xs text-muted-foreground"
                            >
                                once per customer
                            </p>
                        </td>

                        <!-- USAGE: only promo codes can be used more than once, so only they have numbers here -->
                        <td class="px-4 py-3">
                            <template v-if="coupon.source === 'promo'">
                                <p class="font-medium">
                                    {{ coupon.times_used }}
                                    <span
                                        class="font-normal text-muted-foreground"
                                    >
                                        {{
                                            coupon.max_uses !== null
                                                ? `of ${coupon.max_uses} used`
                                                : "used · unlimited"
                                        }}
                                    </span>
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatPrice(coupon.saved) }} discounted
                                    &middot; {{ formatPrice(coupon.sales) }} in
                                    sales
                                </p>
                            </template>
                            <span v-else class="text-muted-foreground">
                                &mdash;
                            </span>
                        </td>

                        <td class="px-4 py-3">
                            <Badge
                                :class="[
                                    statusClass[coupon.status],
                                    'border-transparent',
                                ]"
                            >
                                {{ statusLabel(coupon) }}
                            </Badge>
                            <p
                                v-if="coupon.used_at"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Used {{ formatDate(coupon.used_at) }}
                            </p>
                        </td>

                        <td class="px-4 py-3 text-muted-foreground">
                            {{
                                coupon.expires_at
                                    ? formatDate(coupon.expires_at)
                                    : "Never"
                            }}
                        </td>

                        <td class="px-4 py-3 text-right">
                            <!-- Only a live promo can go on the home page -->
                            <Button
                                v-if="
                                    coupon.source === 'promo' &&
                                    coupon.status === 'available'
                                "
                                variant="ghost"
                                size="sm"
                                :class="
                                    coupon.is_featured ? 'text-primary' : ''
                                "
                                @click="featuring = coupon"
                            >
                                <Megaphone class="size-4" />
                                {{ coupon.is_featured ? "Banner" : "Feature" }}
                            </Button>

                            <!-- A live promo code can be ended (stopped, but kept for the records) -->
                            <Button
                                v-if="
                                    coupon.source === 'promo' &&
                                    coupon.status === 'available'
                                "
                                variant="ghost"
                                size="sm"
                                @click="ending = coupon"
                            >
                                <Ban class="size-4" />
                                End
                            </Button>

                            <Button
                                v-if="canDelete(coupon)"
                                variant="ghost"
                                size="icon"
                                class="size-8 text-muted-foreground hover:text-destructive"
                                aria-label="Delete coupon"
                                @click="deleting = coupon"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </td>
                    </tr>

                    <tr v-if="coupons.data.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-16 text-center text-muted-foreground"
                        >
                            No coupons match these filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :paginator="coupons" />
    </div>

    <SendCouponDialog v-model:open="sendOpen" />
    <PromoCouponDialog v-model:open="promoOpen" />
    <FeaturePromoDialog v-model:open="featureOpen" :coupon="featuring" />

    <Dialog v-model:open="deleteOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Delete {{ deleting?.code }}?</DialogTitle>
                <DialogDescription>
                    Nobody will be able to use it any more. This can't be
                    undone.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deleting = null">
                    Keep it
                </Button>
                <Button variant="destructive" @click="confirmDelete">
                    Yes, delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="endOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>End {{ ending?.code }}?</DialogTitle>
                <DialogDescription>
                    From now on nobody can use this code. Orders that already
                    used it keep their discount, and the code stays in the list
                    with its results.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="ending = null">
                    Keep it running
                </Button>
                <Button variant="destructive" @click="confirmEnd">
                    Yes, end it
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
