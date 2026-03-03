<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    request: any;
}>();

const statusForm = useForm({
    status: props.request.status,
    error_message: props.request.error_message || '',
});

const isRefreshing = ref(false);

const updateStatus = () => {
    statusForm.put(route('admin.checkr-requests.update-status', props.request.id), {
        preserveScroll: true,
    });
};

const refreshStatus = () => {
    isRefreshing.value = true;
    router.post(route('admin.checkr-requests.refresh-status', props.request.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price);
};

const statusColors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
    awaiting_verification: 'bg-purple-100 text-purple-800',
    completed: 'bg-green-100 text-green-800',
    failed: 'bg-red-100 text-red-800',
};

const isDigitalFootprint = props.request.service_type === 'digital_footprint_check';
const showCollectionLink = isDigitalFootprint && props.request.collection_link && props.request.status === 'awaiting_verification';
</script>

<template>
    <Head :title="`Checkr Request ${request.reference_number}`" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Dashboard', href: '/admin/dashboard' },
            { title: 'Checkr Requests', href: route('admin.checkr-requests.index') },
            { title: request.reference_number, href: route('admin.checkr-requests.show', request.id) },
        ]"
    >
        <div class="bg-gray-50 p-6">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="font-mono text-xl font-semibold">{{ request.reference_number }}</h1>
                    <p class="mt-1 text-sm text-gray-500">{{ request.service_type_name }}</p>
                </div>
                <Link
                    :href="route('admin.checkr-requests.index')"
                    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm hover:bg-gray-50"
                >
                    ← Back to List
                </Link>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Main Content -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Collection Link Card (Digital Footprint Check) -->
                    <div v-if="showCollectionLink" class="rounded-lg border-2 border-purple-200 bg-purple-50 p-6">
                        <h2 class="mb-4 text-lg font-semibold text-purple-900">Document Verification Link</h2>
                        <p class="mb-4 text-sm text-purple-700">
                            The user needs to complete identity verification using the link below. An SMS was sent to their phone.
                        </p>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-purple-700">Verification URL</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="text"
                                        :value="request.collection_link"
                                        readonly
                                        class="flex-1 rounded border bg-white px-3 py-2 text-sm font-mono"
                                    />
                                    <a
                                        :href="request.collection_link"
                                        target="_blank"
                                        class="rounded bg-purple-600 px-4 py-2 text-sm text-white hover:bg-purple-700"
                                    >
                                        Open Link
                                    </a>
                                </div>
                            </div>
                            
                            <!-- QR Code placeholder -->
                            <div v-if="request.response_data?.results?.collection_link?.qr_code" class="mt-4">
                                <label class="mb-2 block text-xs font-medium text-purple-700">QR Code</label>
                                <img 
                                    :src="request.response_data.results.collection_link.qr_code" 
                                    alt="Verification QR Code"
                                    class="h-32 w-32 rounded border bg-white p-2"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Request Details -->
                    <div class="rounded-lg border bg-white p-6">
                        <h2 class="mb-4 text-lg font-semibold">Request Details</h2>

                        <dl class="grid gap-4 md:grid-cols-2">
                            <div>
                                <dt class="text-sm text-gray-500">Reference Number</dt>
                                <dd class="font-mono font-medium">{{ request.reference_number }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Service Type</dt>
                                <dd>
                                    <span
                                        class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800"
                                    >
                                        {{ request.service_type_name }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Package</dt>
                                <dd>{{ request.package?.title || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Amount Charged</dt>
                                <dd class="font-medium text-green-600">{{ formatPrice(request.price_charged) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Payment Status</dt>
                                <dd>
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                                            request.payment_status === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800',
                                        ]"
                                    >
                                        {{ request.payment_status }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Submitted At</dt>
                                <dd>{{ request.submitted_at ? new Date(request.submitted_at).toLocaleString() : '-' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- User Info -->
                    <div class="rounded-lg border bg-white p-6">
                        <h2 class="mb-4 text-lg font-semibold">User Information</h2>

                        <dl v-if="request.user" class="grid gap-4 md:grid-cols-2">
                            <div>
                                <dt class="text-sm text-gray-500">Name</dt>
                                <dd class="font-medium">{{ request.user.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Email</dt>
                                <dd>{{ request.user.email }}</dd>
                            </div>
                            <div v-if="request.user.phone">
                                <dt class="text-sm text-gray-500">Phone</dt>
                                <dd>{{ request.user.phone }}</dd>
                            </div>
                        </dl>
                        <p v-else class="text-gray-500">User information not available.</p>
                    </div>

                    <!-- Submitted Data (Masked) -->
                    <div class="rounded-lg border bg-white p-6">
                        <h2 class="mb-4 text-lg font-semibold">Submitted Data</h2>
                        <p class="mb-4 text-xs text-gray-500">Sensitive PII data is masked for security.</p>

                        <dl v-if="request.masked_payload" class="grid gap-3 md:grid-cols-2">
                            <div v-for="(value, key) in request.masked_payload" :key="key" class="rounded bg-gray-50 px-3 py-2">
                                <dt class="text-xs text-gray-500 capitalize">{{ String(key).replace(/_/g, ' ') }}</dt>
                                <dd class="text-sm font-medium">{{ value || '-' }}</dd>
                            </div>
                        </dl>
                        <p v-else class="text-gray-500">No submitted data available.</p>
                    </div>

                    <!-- Result Summary -->
                    <div v-if="request.result_summary" class="rounded-lg border bg-white p-6">
                        <h2 class="mb-4 text-lg font-semibold">Result Summary</h2>

                        <dl class="grid gap-3 md:grid-cols-2">
                            <div v-for="(value, key) in request.result_summary" :key="key" class="rounded bg-gray-50 px-3 py-2">
                                <dt class="text-xs text-gray-500 capitalize">{{ String(key).replace(/_/g, ' ') }}</dt>
                                <dd class="text-sm font-medium">{{ value }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Error Message -->
                    <div v-if="request.error_message" class="rounded-lg border border-red-200 bg-red-50 p-6">
                        <h2 class="mb-2 text-lg font-semibold text-red-800">Error</h2>
                        <p class="text-red-700">{{ request.error_message }}</p>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- Status Card -->
                    <div class="rounded-lg border bg-white p-6">
                        <h3 class="mb-4 text-lg font-semibold">Status</h3>

                        <div class="mb-4">
                            <span
                                :class="[
                                    'inline-flex items-center rounded-full px-3 py-1 text-sm font-medium capitalize',
                                    statusColors[request.status],
                                ]"
                            >
                                {{ request.status.replace(/_/g, ' ') }}
                            </span>
                        </div>

                        <!-- Refresh Status Button (Digital Footprint Only) -->
                        <div v-if="isDigitalFootprint && request.status === 'awaiting_verification'" class="mb-4">
                            <button
                                @click="refreshStatus"
                                :disabled="isRefreshing"
                                class="w-full rounded bg-purple-600 px-4 py-2 text-sm text-white hover:bg-purple-700 disabled:opacity-50"
                            >
                                {{ isRefreshing ? 'Checking...' : '🔄 Refresh Verification Status' }}
                            </button>
                            <p class="mt-2 text-xs text-gray-500">
                                Click to check if user has completed document verification.
                            </p>
                        </div>

                        <form @submit.prevent="updateStatus" class="space-y-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Update Status</label>
                                <select v-model="statusForm.status" class="w-full rounded border px-3 py-2 text-sm">
                                    <option value="pending">Pending</option>
                                    <option value="processing">Processing</option>
                                    <option value="awaiting_verification">Awaiting Verification</option>
                                    <option value="completed">Completed</option>
                                    <option value="failed">Failed</option>
                                </select>
                            </div>

                            <div v-if="statusForm.status === 'failed'">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Error Message</label>
                                <textarea
                                    v-model="statusForm.error_message"
                                    rows="3"
                                    class="w-full rounded border px-3 py-2 text-sm"
                                    placeholder="Describe the error..."
                                ></textarea>
                            </div>

                            <button
                                type="submit"
                                :disabled="statusForm.processing"
                                class="w-full rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90 disabled:opacity-50"
                            >
                                {{ statusForm.processing ? 'Updating...' : 'Update Status' }}
                            </button>
                        </form>
                    </div>

                    <!-- Timeline -->
                    <div class="rounded-lg border bg-white p-6">
                        <h3 class="mb-4 text-lg font-semibold">Timeline</h3>

                        <div class="space-y-4 text-sm">
                            <div class="flex items-center gap-3">
                                <div class="h-2 w-2 rounded-full bg-green-500"></div>
                                <div>
                                    <p class="font-medium">Created</p>
                                    <p class="text-xs text-gray-500">{{ new Date(request.created_at).toLocaleString() }}</p>
                                </div>
                            </div>
                            <div v-if="request.paid_at" class="flex items-center gap-3">
                                <div class="h-2 w-2 rounded-full bg-blue-500"></div>
                                <div>
                                    <p class="font-medium">Payment Received</p>
                                    <p class="text-xs text-gray-500">{{ new Date(request.paid_at).toLocaleString() }}</p>
                                </div>
                            </div>
                            <div v-if="request.webhook_received_at" class="flex items-center gap-3">
                                <div class="h-2 w-2 rounded-full bg-purple-500"></div>
                                <div>
                                    <p class="font-medium">Webhook Received</p>
                                    <p class="text-xs text-gray-500">{{ new Date(request.webhook_received_at).toLocaleString() }}</p>
                                </div>
                            </div>
                            <div v-if="request.completed_at" class="flex items-center gap-3">
                                <div class="h-2 w-2 rounded-full bg-green-500"></div>
                                <div>
                                    <p class="font-medium">Completed</p>
                                    <p class="text-xs text-gray-500">{{ new Date(request.completed_at).toLocaleString() }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Checkr IDs -->
                    <div v-if="request.checkr_profile_id || request.checkr_request_id" class="rounded-lg border bg-white p-6">
                        <h3 class="mb-4 text-lg font-semibold">Checkr API IDs</h3>

                        <dl class="space-y-2 text-sm">
                            <div v-if="request.checkr_profile_id">
                                <dt class="text-gray-500">Profile ID</dt>
                                <dd class="font-mono text-xs break-all">{{ request.checkr_profile_id }}</dd>
                            </div>
                            <div v-if="request.checkr_request_id">
                                <dt class="text-gray-500">Request ID</dt>
                                <dd class="font-mono text-xs break-all">{{ request.checkr_request_id }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

