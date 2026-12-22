<script setup lang="ts">
import { Form, Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import ProfileController from "@/actions/App/Http/Controllers/Settings/ProfileController";
import AuthStatus from "@/components/AuthStatus.vue";
import DeleteUser from "@/components/DeleteUser.vue";
import InputError from "@/components/InputError.vue";
import TextLink from "@/components/TextLink.vue";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { send } from "@/routes/verification";

const page = usePage();
const user = computed(() => page.props.auth.user);

// The number on the account (null until the customer saves one).
const phone = computed(
    () => (user.value as { phone?: string | null }).phone ?? "",
);
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <!-- NAME AND EMAIL -->
    <Card>
        <CardHeader>
            <CardTitle>Profile</CardTitle>
            <CardDescription>
                Your name is also the name on your delivery addresses, and your
                phone number is offered when you add one.
            </CardDescription>
        </CardHeader>
        <CardContent>
            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        class="block w-full"
                        name="name"
                        :default-value="user.name"
                        required
                        autocomplete="name"
                        placeholder="Full name"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        type="email"
                        class="block w-full"
                        name="email"
                        :default-value="user.email"
                        required
                        autocomplete="username"
                        placeholder="Email address"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="phone">
                        Mobile number
                        <span class="text-muted-foreground">(optional)</span>
                    </Label>
                    <Input
                        id="phone"
                        type="tel"
                        inputmode="tel"
                        class="block w-full sm:w-72"
                        name="phone"
                        :default-value="phone"
                        autocomplete="tel"
                        placeholder="05XXXXXXXX"
                    />
                    <p class="text-xs text-muted-foreground">
                        Offered as "Use my number" in the address form.
                        Addresses you already saved keep their own number.
                    </p>
                    <InputError :message="errors.phone" />
                </div>

                <div
                    v-if="page.props.mustVerifyEmail && !user.email_verified_at"
                    class="space-y-3"
                >
                    <p class="text-sm text-muted-foreground">
                        Your email address is unverified.
                        <TextLink :href="send()" as="button">
                            Click here to re-send the verification email.
                        </TextLink>
                    </p>

                    <AuthStatus
                        v-if="page.props.status === 'verification-link-sent'"
                        message="A new verification link has been sent to your email address."
                    />
                </div>

                <Button
                    :disabled="processing"
                    data-test="update-profile-button"
                >
                    Save
                </Button>
            </Form>
        </CardContent>
    </Card>

    <DeleteUser />
</template>
