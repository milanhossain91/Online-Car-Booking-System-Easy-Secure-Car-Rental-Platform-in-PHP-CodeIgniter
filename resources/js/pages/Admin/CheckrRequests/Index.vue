<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    requests: any;
    filters?: any;
    statuses: string[];
    serviceTypes: Record<string, string>;
}>();

const search = ref(props.filters?.search || '');
const status = ref(props.filters?.status || '');
const serviceType = ref(props.filters?.service_type || '');

const performSearch = () => {
    router.get(
        route('admin.checkr-requests.index'),
        {
            search: search.value,
            status: status.value,
            service_type: serviceType.value,
        },
        { preserveState: true, replace: true },
    );
};

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price);
};

const statusColors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
    completed: 'bg-green-100 text-green-800',
    failed: 'bg-red-100 text-red-800',
};
</script>

<template>
    <Head title="Checkr Service Requests" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Dashboard', href: '/admin/dashboard' },
            { title: 'Checkr Requests', href: route('admin.checkr-requests.index') },
        ]"
    >
        <div class="space-y-6 bg-gray-50 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Checkr Service Requests</h1>
                    <p class="mt-1 text-sm text-gray-500">View and manage verification requests from users.</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-2 rounded-md border bg-white p-4">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search by reference or user..."
                    class="min-w-[200px] flex-1 rounded border px-3 py-2 text-sm"
                    @keyup.enter="performSearch"
                />
                <select v-model="status" class="rounded border px-3 py-2 text-sm">
                    <option value="">All Status</option>
                    <option v-for="s in statuses" :key="s" :value="s" class="capitalize">{{ s }}</option>
                </select>
                <select v-model="serviceType" class="rounded border px-3 py-2 text-sm">
                    <option value="">All Types</option>
                    <option v-for="(label, key) in serviceTypes" :key="key" :value="key">{{ label }}</option>
                </select>
                <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90">Search</button>
            </div>

            <!-- Requests Table -->
            <div class="overflow-x-auto rounded-md border bg-white">
                <table class="min-w-full divide-y">
                    <thead class="bg-gray-50">
                        <tr class="text-left">
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Reference</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">User</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Service Type</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="req in requests.data" :key="req.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <Link
                                    :href="route('admin.checkr-requests.show', req.id)"
                                    class="font-mono text-sm font-medium text-primary hover:underline"
                                >
                                    {{ req.reference_number }}
                                </Link>
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="req.user" class="text-sm">
                                    <p class="font-medium">{{ req.user.name }}</p>
                                    <p class="text-xs text-gray-500">{{ req.user.email }}</p>
                                </div>
                                <span v-else class="text-sm text-gray-400">-</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800">
                                    {{ serviceTypes[req.service_type] || req.service_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm font-medium">
                                {{ formatPrice(req.price_charged) }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    :class="[
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                                        statusColors[req.status] || 'bg-gray-100 text-gray-800',
                                    ]"
                                >
                                    {{ req.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">
                                {{ new Date(req.created_at).toLocaleDateString() }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Link
                                    :href="route('admin.checkr-requests.show', req.id)"
                                    class="inline-flex items-center gap-1 rounded bg-primary px-3 py-1.5 text-sm text-white hover:bg-primary/90"
                                >
                                    View
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!requests.data || requests.data.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">No requests found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center gap-2" v-if="requests.links && requests.last_page > 1">
                <Link
                    v-for="link in requests.links"
                    :key="link.url + link.label"
                    :href="link.url || '#'"
                    :class="[
                        'rounded px-3 py-1.5 text-sm',
                        {
                            'bg-primary text-white': link.active,
                            'border border-gray-300 bg-white hover:bg-gray-50': !link.active && link.url,
                            'pointer-events-none bg-gray-100 opacity-50': !link.url,
                        },
                    ]"
                    v-html="link.label"
                >
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
