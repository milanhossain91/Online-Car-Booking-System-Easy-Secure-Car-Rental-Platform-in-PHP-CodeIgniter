<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    packages: any;
    filters?: any;
    serviceTypes: Record<string, string>;
}>();

const search = ref(props.filters?.search || '');

const performSearch = () => {
    router.get(
        route('admin.checkr-packages.index'),
        {
            search: search.value,
        },
        { preserveState: true, replace: true },
    );
};

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price);
};
</script>

<template>
    <Head title="Checkr Service Packages" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Dashboard', href: '/admin/dashboard' },
            { title: 'Checkr Packages', href: route('admin.checkr-packages.index') },
        ]"
    >
        <div class="space-y-6 bg-gray-50 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Checkr Service Packages</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Manage pricing and details for Checkr Trust services. Service types and form fields are fixed.
                    </p>
                </div>
            </div>

            <!-- Info Banner -->
            <div class="rounded-md border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
                <strong>ℹ️ Note:</strong> Service types are fixed by the Checkr Trust API. You can only edit pricing, descriptions, and status.
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-2 rounded-md border bg-white p-4">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search packages..."
                    class="min-w-[200px] flex-1 rounded border px-3 py-2 text-sm"
                    @keyup.enter="performSearch"
                />
                <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90">Search</button>
            </div>

            <!-- Packages Table -->
            <div class="overflow-x-auto rounded-md border bg-white">
                <table class="min-w-full divide-y">
                    <thead class="bg-gray-50">
                        <tr class="text-left">
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Service Type</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Title</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Price</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Discount</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Requests</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="pkg in packages.data" :key="pkg.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 capitalize"
                                >
                                    {{ serviceTypes[pkg.service_type] || pkg.service_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <Link :href="route('admin.checkr-packages.edit', pkg.id)" class="text-sm font-medium text-primary hover:underline">
                                    {{ pkg.title }}
                                </Link>
                                <p v-if="pkg.details" class="max-w-xs truncate text-xs text-gray-500">{{ pkg.details }}</p>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span :class="{ 'text-gray-400 line-through': pkg.discount_price }">{{ formatPrice(pkg.price) }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span v-if="pkg.discount_price" class="font-medium text-green-600">{{ formatPrice(pkg.discount_price) }}</span>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                                    {{ pkg.requests_count || 0 }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    :class="[
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                        pkg.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800',
                                    ]"
                                >
                                    {{ pkg.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Link
                                    :href="route('admin.checkr-packages.edit', pkg.id)"
                                    class="inline-flex items-center gap-1 rounded bg-primary px-3 py-1.5 text-sm text-white hover:bg-primary/90"
                                >
                                    Edit
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!packages.data || packages.data.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">
                                No packages found. Run the seeder to create default packages.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center gap-2" v-if="packages.links && packages.last_page > 1">
                <Link
                    v-for="link in packages.links"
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
