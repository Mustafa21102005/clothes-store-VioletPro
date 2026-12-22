import { router, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { toast } from "vue-sonner";
import {
    destroy,
    store,
} from "@/actions/App/Http/Controllers/WishlistController";
import { login } from "@/routes";
import { index as wishlistIndex } from "@/routes/wishlist";

export function useWishlist() {
    const page = usePage();

    // The shared props we added on the server.
    const ids = computed(() => (page.props.wishlist as { ids: number[] }).ids);
    const count = computed(() => ids.value.length);
    const isLoggedIn = computed(() =>
        Boolean((page.props.auth as { user: unknown }).user),
    );

    const pending = ref(false); // true while a request is running, so a double click can't send two

    const has = (id: number) => ids.value.includes(id);

    function toggle(product: { id: number; name: string }) {
        // Guests can't have a wishlist: invite them to log in instead of redirecting them away.
        if (!isLoggedIn.value) {
            toast("Log in to save items to your wishlist", {
                action: {
                    label: "Log in",
                    onClick: () => router.visit(login().url),
                },
            });
            return;
        }

        if (pending.value) return;

        // The same two options for both requests.
        const options = {
            preserveScroll: true, // stay where you are on the page
            preserveState: true, // keep selected color, size, filters...
            onStart: () => (pending.value = true),
            onFinish: () => (pending.value = false),
        };

        if (has(product.id)) {
            router.delete(destroy.url(product.id), {
                ...options,
                onSuccess: () => toast("Removed from your wishlist"),
            });
        } else {
            router.post(
                store.url(),
                { product_id: product.id },
                {
                    ...options,
                    onSuccess: () =>
                        toast.success("Saved to your wishlist", {
                            description: product.name,
                            action: {
                                label: "View",
                                onClick: () =>
                                    router.visit(wishlistIndex().url),
                            },
                        }),
                },
            );
        }
    }

    return { ids, count, has, toggle };
}
