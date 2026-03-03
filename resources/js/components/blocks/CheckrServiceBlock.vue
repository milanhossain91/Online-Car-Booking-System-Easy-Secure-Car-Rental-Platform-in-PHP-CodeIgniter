<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { CheckCircle, Clock, CreditCard, Loader2, ShieldCheck } from 'lucide-vue-next';
import Swal from 'sweetalert2';
import { computed, onMounted, ref } from 'vue';

const props = defineProps<{ model: Record<string, any> }>();

const page = usePage();
const isAuthenticated = computed(() => !!(page.props as any).auth?.user);
const authUser = computed(() => (page.props as any).auth?.user);
const userPaymentMethod = computed(() => (page.props as any).paymentMethod);

// Package and form fields from block model
const package_ = computed(() => props.model.package);
const formFields = computed(() => props.model.package?.form_fields || []);

// Dynamic form data based on form fields
const formData = ref<Record<string, any>>({});
const errors = ref<Record<string, string[]>>({});
const submitting = ref(false);
const submitted = ref(false);
const submittedRequestId = ref<number | null>(null);
const collectionLink = ref<string | null>(null);
const qrCode = ref<string | null>(null);
const showCheckoutModal = ref(false);
const useNewCard = ref(false);

// US States for state_select fields
const usStates = [
    { value: 'AL', label: 'Alabama' },
    { value: 'AK', label: 'Alaska' },
    { value: 'AZ', label: 'Arizona' },
    { value: 'AR', label: 'Arkansas' },
    { value: 'CA', label: 'California' },
    { value: 'CO', label: 'Colorado' },
    { value: 'CT', label: 'Connecticut' },
    { value: 'DE', label: 'Delaware' },
    { value: 'FL', label: 'Florida' },
    { value: 'GA', label: 'Georgia' },
    { value: 'HI', label: 'Hawaii' },
    { value: 'ID', label: 'Idaho' },
    { value: 'IL', label: 'Illinois' },
    { value: 'IN', label: 'Indiana' },
    { value: 'IA', label: 'Iowa' },
    { value: 'KS', label: 'Kansas' },
    { value: 'KY', label: 'Kentucky' },
    { value: 'LA', label: 'Louisiana' },
    { value: 'ME', label: 'Maine' },
    { value: 'MD', label: 'Maryland' },
    { value: 'MA', label: 'Massachusetts' },
    { value: 'MI', label: 'Michigan' },
    { value: 'MN', label: 'Minnesota' },
    { value: 'MS', label: 'Mississippi' },
    { value: 'MO', label: 'Missouri' },
    { value: 'MT', label: 'Montana' },
    { value: 'NE', label: 'Nebraska' },
    { value: 'NV', label: 'Nevada' },
    { value: 'NH', label: 'New Hampshire' },
    { value: 'NJ', label: 'New Jersey' },
    { value: 'NM', label: 'New Mexico' },
    { value: 'NY', label: 'New York' },
    { value: 'NC', label: 'North Carolina' },
    { value: 'ND', label: 'North Dakota' },
    { value: 'OH', label: 'Ohio' },
    { value: 'OK', label: 'Oklahoma' },
    { value: 'OR', label: 'Oregon' },
    { value: 'PA', label: 'Pennsylvania' },
    { value: 'RI', label: 'Rhode Island' },
    { value: 'SC', label: 'South Carolina' },
    { value: 'SD', label: 'South Dakota' },
    { value: 'TN', label: 'Tennessee' },
    { value: 'TX', label: 'Texas' },
    { value: 'UT', label: 'Utah' },
    { value: 'VT', label: 'Vermont' },
    { value: 'VA', label: 'Virginia' },
    { value: 'WA', label: 'Washington' },
    { value: 'WV', label: 'West Virginia' },
    { value: 'WI', label: 'Wisconsin' },
    { value: 'WY', label: 'Wyoming' },
];

// Initialize form data based on form fields
onMounted(() => {
    formFields.value.forEach((field: any) => {
        formData.value[field.key] = '';
    });

    // Pre-fill from auth user
    if (authUser.value) {
        formData.value.email = authUser.value.email || '';
        formData.value.first_name = authUser.value.first_name || '';
        formData.value.last_name = authUser.value.last_name || '';
        formData.value.phone = authUser.value.phone || '';
    }
});

// Payment fields
const paymentData = ref({
    email: '',
    card: '',
    exp: '',
    cvv: '',
    password: '',
    password_confirmation: '',
    terms: false,
});

const hasDefaultCard = computed(() => {
    return userPaymentMethod.value && userPaymentMethod.value.last4 && userPaymentMethod.value.last4 !== '----';
});

// Validate form before checkout
const validateForm = (): boolean => {
    const newErrors: Record<string, string[]> = {};

    formFields.value.forEach((field: any) => {
        if (field.required && !formData.value[field.key]?.toString().trim()) {
            newErrors[field.key] = [`${field.label} is required`];
        }
    });

    errors.value = newErrors;

    if (Object.keys(newErrors).length > 0) {
        const firstErrorField = Object.keys(newErrors)[0];
        const el = document.querySelector(`[data-field="${firstErrorField}"]`);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }

    return true;
};

// Open checkout modal
const openCheckoutModal = () => {
    if (validateForm()) {
        showCheckoutModal.value = true;
        errors.value = {};
    }
};

// Close checkout modal
const closeCheckoutModal = () => {
    showCheckoutModal.value = false;
};

// Card type detection
const cardType = computed(() => {
    const number = paymentData.value.card.replace(/\D/g, '');
    if (/^4/.test(number)) return 'visa';
    if (/^5[1-5]/.test(number)) return 'mastercard';
    if (/^3[47]/.test(number)) return 'amex';
    if (/^(6011|65|64[4-9])/.test(number)) return 'discover';
    return null;
});

// Submit checkout
const submitCheckout = async () => {
    const newErrors: Record<string, string[]> = {};

    // Validate account fields for non-authenticated users
    if (!isAuthenticated.value) {
        if (!paymentData.value.email || !paymentData.value.email.includes('@')) {
            newErrors.email = ['Please enter a valid email address'];
        }
        if (!paymentData.value.password || paymentData.value.password.length < 8) {
            newErrors.password = ['Password must be at least 8 characters'];
        }
        if (paymentData.value.password !== paymentData.value.password_confirmation) {
            newErrors.password_confirmation = ['Passwords do not match'];
        }
        if (!paymentData.value.terms) {
            newErrors.terms = ['You must agree to the terms and conditions'];
        }
    }

    // Validate payment fields (if no default card or using new card)
    const needsCardInput = !isAuthenticated.value || !hasDefaultCard.value || useNewCard.value;
    if (needsCardInput) {
        if (!paymentData.value.card.trim()) newErrors.card = ['Card number is required'];
        if (!paymentData.value.exp.trim()) newErrors.exp = ['Expiration date is required'];
        if (!paymentData.value.cvv.trim()) newErrors.cvv = ['CVV is required'];
    }

    if (Object.keys(newErrors).length > 0) {
        errors.value = newErrors;
        return;
    }

    submitting.value = true;
    errors.value = {};

    try {
        const payload = new FormData();
        payload.append('package_id', props.model.package_id);

        // Add all form field values
        Object.entries(formData.value).forEach(([key, value]) => {
            payload.append(key, value as string);
        });

        // Add payment info
        if (needsCardInput) {
            payload.append('card', paymentData.value.card);
            payload.append('exp', paymentData.value.exp);
            payload.append('cvv', paymentData.value.cvv);
        } else {
            payload.append('use_saved_card', 'true');
        }

        // Registration data for guests
        if (!isAuthenticated.value) {
            payload.append('email', paymentData.value.email);
            payload.append('password', paymentData.value.password);
            payload.append('password_confirmation', paymentData.value.password_confirmation);
            payload.append('register', 'true');
        }

        const response = await axios.post('/api/checkr-service/checkout', payload, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        showCheckoutModal.value = false;
        submitted.value = true;
        submittedRequestId.value = response.data.request_id;
        
        // Store collection link data for digital footprint check
        collectionLink.value = response.data.collection_link || null;
        qrCode.value = response.data.qr_code || null;

        // Show different success message for digital footprint check
        if (collectionLink.value) {
            // Don't show Swal for digital footprint - let the inline UI take over
        } else {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: props.model.success_message || 'Your request has been submitted successfully!',
                confirmButtonColor: '#3b82f6',
            });
        }

        if (response.data.redirect) {
            setTimeout(() => {
                window.location.href = response.data.redirect;
            }, 1500);
        }
    } catch (error: any) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {};
            if (error.response.data.message) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.response.data.message,
                });
            }
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.response?.data?.message || 'Something went wrong. Please try again.',
            });
        }
    } finally {
        submitting.value = false;
    }
};

// Get field width class - 2-column grid for 50-50 layout
const getWidthClass = (width: string) => {
    return (
        {
            full: 'sm:col-span-2',
            half: 'sm:col-span-1',
            third: 'sm:col-span-1',
        }[width] || 'sm:col-span-2'
    );
};

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price);
};
</script>

<template>
    <section class="relative bg-gray-50 px-4 py-16 md:px-8">
        <div class="mx-auto max-w-4xl">
            <!-- Header -->
            <div class="mb-10 text-center">
                <h2 class="text-3xl font-bold text-gray-900 md:text-4xl">
                    {{ props.model.title || 'Verification Service' }}
                </h2>
                <p class="mx-auto mt-3 max-w-2xl text-gray-600">
                    {{ props.model.subtitle || 'Complete your verification quickly and securely.' }}
                </p>
            </div>

            <!-- Success State -->
            <div v-if="submitted" class="rounded-xl border bg-white p-8 shadow-sm">
                <!-- Digital Footprint Check - Show QR Code and Link -->
                <div v-if="collectionLink" class="text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-purple-100">
                        <ShieldCheck class="h-8 w-8 text-purple-600" />
                    </div>
                    <h3 class="mb-2 text-xl font-semibold text-purple-800">Complete Your Verification</h3>
                    <p class="mb-6 text-gray-600">
                        An SMS with the verification link has been sent to your phone. You can also scan the QR code below or click the link to complete the verification.
                    </p>
                    
                    <!-- QR Code -->
                    <div v-if="qrCode" class="mb-6 flex justify-center">
                        <div class="rounded-lg border-2 border-purple-200 bg-white p-4">
                            <img :src="qrCode" alt="Verification QR Code" class="h-48 w-48" />
                            <p class="mt-2 text-xs text-gray-500">Scan with your phone camera</p>
                        </div>
                    </div>
                    
                    <!-- Verification Link -->
                    <div class="mb-6 rounded-lg bg-gray-50 p-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Verification Link</label>
                        <div class="flex items-center gap-2">
                            <input
                                type="text"
                                :value="collectionLink"
                                readonly
                                class="flex-1 rounded-md border bg-white px-3 py-2 text-sm font-mono"
                            />
                            <button
                                @click="navigator.clipboard.writeText(collectionLink || '')"
                                class="rounded-md bg-gray-200 px-3 py-2 text-sm hover:bg-gray-300"
                                title="Copy link"
                            >
                                📋 Copy
                            </button>
                        </div>
                    </div>
                    
                    <div class="flex flex-col gap-3 sm:flex-row sm:justify-center">
                        <a
                            :href="collectionLink"
                            target="_blank"
                            class="inline-flex items-center justify-center rounded-lg bg-purple-600 px-6 py-3 text-white transition hover:bg-purple-700"
                        >
                            Open Verification Link
                        </a>
                        <a
                            :href="`/application/checkr-requests/${submittedRequestId}`"
                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-6 py-3 text-gray-700 transition hover:bg-gray-50"
                        >
                            View My Request
                        </a>
                    </div>
                </div>
                
                <!-- Standard Success Message -->
                <div v-else class="text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
                        <CheckCircle class="h-8 w-8 text-green-600" />
                    </div>
                    <h3 class="mb-2 text-xl font-semibold text-green-800">Request Submitted!</h3>
                    <p class="mb-6 text-gray-600">{{ props.model.success_message }}</p>
                    <a
                        :href="`/application/checkr-requests/${submittedRequestId}`"
                        class="inline-flex items-center rounded-lg bg-primary px-6 py-3 text-white transition hover:bg-primary/90"
                    >
                        View My Request
                    </a>
                </div>
            </div>

            <!-- Main Form -->
            <div v-else class="grid gap-8 lg:grid-cols-3">
                <!-- Package Info Sidebar -->
                <div class="order-2 lg:order-1 lg:col-span-1">
                    <div class="sticky top-24 rounded-xl border bg-white p-6 shadow-sm">
                        <div v-if="package_" class="space-y-4">
                            <div>
                                <h4 class="text-xl font-bold text-gray-900">{{ package_.title }}</h4>
                                <p v-if="package_.details" class="mt-1 text-sm text-gray-600">{{ package_.details }}</p>
                            </div>

                            <div class="border-t pt-4">
                                <!-- Subscription discount display -->
                                <div v-if="package_.subscription_discount" class="flex items-baseline gap-2">
                                    <span class="text-3xl font-bold text-primary">{{ formatPrice(package_.final_price) }}</span>
                                    <span class="text-lg text-gray-400 line-through">{{ formatPrice(package_.effective_price) }}</span>
                                </div>
                                <!-- Regular discount display -->
                                <div v-else-if="package_.has_discount" class="flex items-baseline gap-2">
                                    <span class="text-3xl font-bold text-primary">{{ formatPrice(package_.discount_price) }}</span>
                                    <span class="text-lg text-gray-400 line-through">{{ formatPrice(package_.price) }}</span>
                                </div>
                                <!-- No discount -->
                                <div v-else>
                                    <span class="text-3xl font-bold text-primary">{{ formatPrice(package_.price) }}</span>
                                </div>

                                <!-- Subscription discount badge -->
                                <div v-if="package_.subscription_discount" class="mt-2">
                                    <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">
                                        🎉 {{ package_.subscription_discount_percent }}% Subscriber Discount
                                    </span>
                                </div>
                                <!-- Regular discount badge -->
                                <div v-else-if="package_.discount_percentage" class="mt-2">
                                    <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                                        {{ package_.discount_percentage }}% OFF
                                    </span>
                                </div>
                            </div>

                            <div v-if="package_.processing_time" class="flex items-center gap-2 text-sm text-gray-500">
                                <Clock class="h-4 w-4" />
                                Processing: {{ package_.processing_time }}
                            </div>

                            <ul v-if="package_.features?.length" class="space-y-2 border-t pt-4">
                                <li v-for="feature in package_.features" :key="feature" class="flex items-center gap-2 text-sm">
                                    <ShieldCheck class="h-4 w-4 text-emerald-600" />
                                    {{ feature }}
                                </li>
                            </ul>

                            <div class="space-y-1 border-t pt-4 text-xs text-gray-500">
                                <p class="flex items-center gap-1.5">
                                    <ShieldCheck class="h-3.5 w-3.5 text-emerald-600" />
                                    Secure payment processing
                                </p>
                                <p>Email confirmation will be sent</p>
                            </div>
                        </div>

                        <div v-else class="py-8 text-center text-gray-500">
                            <p>No package selected</p>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Form -->
                <div class="order-1 lg:order-2 lg:col-span-2">
                    <div class="rounded-xl border bg-white p-6 shadow-sm md:p-8">
                        <h3 class="mb-6 text-lg font-semibold">{{ props.model.form_title || 'Your Information' }}</h3>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <!-- Render dynamic form fields based on package.form_fields -->
                            <div v-for="field in formFields" :key="field.key" :class="getWidthClass(field.width)" :data-field="field.key">
                                <label class="mb-1 block text-sm font-medium text-gray-700">
                                    {{ field.label }}
                                    <span v-if="field.required" class="text-red-500">*</span>
                                </label>

                                <!-- Text/Email/Tel inputs -->
                                <input
                                    v-if="['text', 'email', 'tel'].includes(field.type)"
                                    v-model="formData[field.key]"
                                    :type="field.type"
                                    :placeholder="field.placeholder || ''"
                                    :maxlength="field.maxlength"
                                    class="w-full rounded-lg border px-4 py-2.5 transition focus:ring-2 focus:ring-primary/40"
                                    :class="{ 'border-red-500': errors[field.key] }"
                                />

                                <!-- Date input -->
                                <input
                                    v-else-if="field.type === 'date'"
                                    v-model="formData[field.key]"
                                    type="date"
                                    class="w-full rounded-lg border px-4 py-2.5 transition focus:ring-2 focus:ring-primary/40"
                                    :class="{ 'border-red-500': errors[field.key] }"
                                />

                                <!-- State select -->
                                <select
                                    v-else-if="field.type === 'state_select'"
                                    v-model="formData[field.key]"
                                    class="w-full rounded-lg border px-4 py-2.5 transition focus:ring-2 focus:ring-primary/40"
                                    :class="{ 'border-red-500': errors[field.key] }"
                                >
                                    <option value="">Select State</option>
                                    <option v-for="state in usStates" :key="state.value" :value="state.value">
                                        {{ state.label }}
                                    </option>
                                </select>

                                <p v-if="field.hint" class="mt-1 text-xs text-gray-500">{{ field.hint }}</p>
                                <p v-if="errors[field.key]" class="mt-1 text-sm text-red-500">{{ errors[field.key][0] }}</p>
                            </div>
                        </div>

                        <!-- Proceed Button -->
                        <div class="mt-6 pt-4">
                            <button
                                type="button"
                                @click="openCheckoutModal"
                                :disabled="!package_"
                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3.5 font-medium text-white transition hover:bg-primary/90 focus:ring-4 focus:ring-primary/30 disabled:opacity-50"
                            >
                                <span>{{ props.model.button_text || 'Proceed to Checkout' }}</span>
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
                                </svg>
                            </button>
                        </div>

                        <!-- Checkout Footer Text -->
                        <div
                            v-if="props.model.checkout_footer_text"
                            class="prose prose-sm mt-4 max-w-none text-gray-600"
                            v-html="props.model.checkout_footer_text"
                        ></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Checkout Modal -->
        <div v-if="showCheckoutModal" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4">
                <!-- Backdrop -->
                <div class="fixed inset-0 bg-black/50 transition-opacity" @click="closeCheckoutModal"></div>

                <!-- Modal Content -->
                <div class="relative max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                    <!-- Modal Header -->
                    <div class="sticky top-0 z-10 flex items-center justify-between border-b bg-white px-6 py-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Complete Your Purchase</h3>
                            <p class="text-sm text-gray-500">{{ package_?.title }} - {{ formatPrice(package_?.final_price ?? package_?.effective_price ?? 0) }}</p>
                        </div>
                        <button @click="closeCheckoutModal" class="rounded-full p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="space-y-6 p-6">
                        <!-- Account Creation (only for non-authenticated users) -->
                        <div v-if="!isAuthenticated" class="space-y-4">
                            <div>
                                <h4 class="font-semibold text-gray-900">Create Your Account</h4>
                                <p class="text-sm text-gray-600">Create an account to track your verification requests.</p>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2" data-field="email">
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Email Address <span class="text-red-500">*</span></label>
                                    <input
                                        v-model="paymentData.email"
                                        type="email"
                                        class="w-full rounded-lg border px-4 py-2.5 transition focus:ring-2 focus:ring-primary/40"
                                        :class="{ 'border-red-500': errors.email }"
                                        placeholder="your@email.com"
                                    />
                                    <p v-if="errors.email" class="mt-1 text-sm text-red-500">{{ errors.email[0] }}</p>
                                </div>
                                <div data-field="password">
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Password <span class="text-red-500">*</span></label>
                                    <input
                                        v-model="paymentData.password"
                                        type="password"
                                        class="w-full rounded-lg border px-4 py-2.5 transition focus:ring-2 focus:ring-primary/40"
                                        :class="{ 'border-red-500': errors.password }"
                                        placeholder="Minimum 8 characters"
                                    />
                                    <p v-if="errors.password" class="mt-1 text-sm text-red-500">{{ errors.password[0] }}</p>
                                </div>
                                <div data-field="password_confirmation">
                                    <label class="mb-1 block text-sm font-medium text-gray-700"
                                        >Confirm Password <span class="text-red-500">*</span></label
                                    >
                                    <input
                                        v-model="paymentData.password_confirmation"
                                        type="password"
                                        class="w-full rounded-lg border px-4 py-2.5 transition focus:ring-2 focus:ring-primary/40"
                                        :class="{ 'border-red-500': errors.password_confirmation }"
                                        placeholder="Confirm your password"
                                    />
                                    <p v-if="errors.password_confirmation" class="mt-1 text-sm text-red-500">{{ errors.password_confirmation[0] }}</p>
                                </div>
                            </div>

                            <p class="text-sm text-gray-600">
                                Already have an account? <a href="/login" class="text-primary hover:underline">Log in</a>
                            </p>

                            <div class="border-t"></div>
                        </div>

                        <!-- Payment Information -->
                        <div class="space-y-4">
                            <div>
                                <h4 class="font-semibold text-gray-900">Payment Information</h4>
                                <p class="text-sm text-gray-600">Your payment is secured with industry-standard encryption.</p>
                            </div>

                            <!-- Show saved card for authenticated users -->
                            <div v-if="isAuthenticated && hasDefaultCard && !useNewCard">
                                <div class="rounded-lg border bg-gray-50 p-4">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <CreditCard class="h-6 w-6 text-gray-600" />
                                            <div>
                                                <p class="font-medium">{{ userPaymentMethod?.brand }} •••• {{ userPaymentMethod?.last4 }}</p>
                                                <p class="text-xs text-gray-500">Expires {{ userPaymentMethod?.exp }}</p>
                                            </div>
                                        </div>
                                        <button type="button" @click="useNewCard = true" class="text-sm text-primary hover:underline">
                                            Use different card
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Card input fields -->
                            <div v-if="!isAuthenticated || !hasDefaultCard || useNewCard" class="space-y-4">
                                <div v-if="isAuthenticated && useNewCard" class="flex justify-end">
                                    <button type="button" @click="useNewCard = false" class="text-sm text-gray-600 hover:text-gray-900">
                                        ← Use saved card
                                    </button>
                                </div>

                                <div data-field="card">
                                    <label class="mb-1 block text-sm font-medium text-gray-700"
                                        >Card Number <span class="text-red-500">*</span></label
                                    >
                                    <div class="relative">
                                        <input
                                            v-model="paymentData.card"
                                            type="text"
                                            inputmode="numeric"
                                            class="w-full rounded-lg border px-4 py-2.5 pr-12 transition focus:ring-2 focus:ring-primary/40"
                                            :class="{ 'border-red-500': errors.card }"
                                            placeholder="•••• •••• •••• ••••"
                                        />
                                        <div v-if="cardType" class="absolute inset-y-0 right-0 flex items-center pr-3">
                                            <img :src="`/images/card-brands/${cardType}.svg`" :alt="cardType" class="h-6 w-8 object-contain" />
                                        </div>
                                    </div>
                                    <p v-if="errors.card" class="mt-1 text-sm text-red-500">{{ errors.card[0] }}</p>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div data-field="exp">
                                        <label class="mb-1 block text-sm font-medium text-gray-700"
                                            >Expiration <span class="text-red-500">*</span></label
                                        >
                                        <input
                                            v-model="paymentData.exp"
                                            type="text"
                                            class="w-full rounded-lg border px-4 py-2.5 transition focus:ring-2 focus:ring-primary/40"
                                            :class="{ 'border-red-500': errors.exp }"
                                            placeholder="MM / YY"
                                        />
                                        <p v-if="errors.exp" class="mt-1 text-sm text-red-500">{{ errors.exp[0] }}</p>
                                    </div>
                                    <div data-field="cvv">
                                        <label class="mb-1 block text-sm font-medium text-gray-700">CVV <span class="text-red-500">*</span></label>
                                        <input
                                            v-model="paymentData.cvv"
                                            type="text"
                                            inputmode="numeric"
                                            class="w-full rounded-lg border px-4 py-2.5 transition focus:ring-2 focus:ring-primary/40"
                                            :class="{ 'border-red-500': errors.cvv }"
                                            placeholder="123"
                                        />
                                        <p v-if="errors.cvv" class="mt-1 text-sm text-red-500">{{ errors.cvv[0] }}</p>
                                    </div>
                                </div>

                                <p class="text-xs text-gray-500">Your card will be saved for future purchases.</p>
                            </div>
                        </div>

                        <!-- Terms (for non-authenticated users) -->
                        <div v-if="!isAuthenticated" data-field="terms">
                            <label class="flex cursor-pointer items-start gap-3 text-sm text-gray-700">
                                <input type="checkbox" v-model="paymentData.terms" class="mt-1 rounded" :class="{ 'border-red-500': errors.terms }" />
                                <span>
                                    I agree to the
                                    <a href="/terms" target="_blank" class="text-primary hover:underline">Terms and Conditions</a>
                                    and
                                    <a href="/privacy" target="_blank" class="text-primary hover:underline">Privacy Policy</a>.
                                </span>
                            </label>
                            <p v-if="errors.terms" class="mt-2 text-sm text-red-500">{{ errors.terms[0] }}</p>
                        </div>

                        <!-- Order Summary -->
                        <div class="space-y-2 rounded-lg bg-gray-50 p-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">Package:</span>
                                <span class="font-medium">{{ package_?.title }}</span>
                            </div>
                            <!-- Subscription discount display in summary -->
                            <div v-if="package_?.subscription_discount" class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">Original Price:</span>
                                <span class="text-gray-400 line-through">{{ formatPrice(package_?.effective_price || 0) }}</span>
                            </div>
                            <div v-if="package_?.subscription_discount" class="flex items-center justify-between text-sm text-blue-600">
                                <span>Subscriber Discount ({{ package_?.subscription_discount_percent }}%):</span>
                                <span>-{{ formatPrice(package_?.subscription_discount_amount || 0) }}</span>
                            </div>
                            <!-- Regular discount display -->
                            <div v-else-if="package_?.has_discount" class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">Original Price:</span>
                                <span class="text-gray-400 line-through">{{ formatPrice(package_?.price || 0) }}</span>
                            </div>
                            <div v-else-if="package_?.has_discount" class="flex items-center justify-between text-sm text-green-600">
                                <span>Discount:</span>
                                <span>-{{ formatPrice((package_?.price || 0) - (package_?.discount_price || 0)) }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t pt-2 text-lg font-bold">
                                <span>Total:</span>
                                <span class="text-primary">{{ formatPrice(package_?.final_price ?? package_?.effective_price ?? 0) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="sticky bottom-0 z-10 border-t bg-white px-6 py-4">
                        <button
                            type="button"
                            @click="submitCheckout"
                            :disabled="submitting || !package_"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3.5 font-medium text-white transition hover:bg-primary/90 focus:ring-4 focus:ring-primary/30 disabled:opacity-50"
                        >
                            <Loader2 v-if="submitting" class="h-5 w-5 animate-spin" />
                            <span v-if="submitting">Processing Payment...</span>
                            <span v-else>Pay {{ formatPrice(package_?.final_price ?? package_?.effective_price ?? 0) }}</span>
                        </button>

                        <div class="mt-3 flex items-center justify-center gap-2 text-xs text-gray-500">
                            <ShieldCheck class="h-4 w-4 text-emerald-600" />
                            <span>Secure payment • Your data is encrypted</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
