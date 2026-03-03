<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface ServicePackage {
    id: number;
    service_type: string;
    title: string;
    slug: string;
}

interface Service {
    id: number;
    type: 'background_check' | 'checkr_service';
    service_type: string;
    reference_number: string;
    service_name: string;
    status: string;
    status_label: string;
    price: number;
    payment_status: string;
    created_at: string;
    url: string;
}

const props = defineProps<{
    services: Service[];
    servicePackages: ServicePackage[];
    counts: {
        background_checks: number;
        checkr_services: number;
        total: number;
        by_type: Record<string, number>;
    };
}>();

const page = usePage();
const Layout = computed(() => ((page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout));
const breadcrumbItems = [
    { title: 'Dashboard', href: '/application' },
    { title: 'My Services', href: '/application/add-on-services' },
];

// Dynamic filter - 'all' or a specific service_type from servicePackages
const activeFilter = ref<string>('all');

const filteredServices = computed(() => {
    if (activeFilter.value === 'all') return props.services;
    return props.services.filter((s) => s.service_type === activeFilter.value);
});

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const getStatusClass = (status: string) => {
    switch (status) {
        case 'pending':
            return 'bg-yellow-100 text-yellow-800';
        case 'processing':
        case 'in_progress':
            return 'bg-blue-100 text-blue-800';
        case 'completed':
            return 'bg-green-100 text-green-800';
        case 'failed':
        case 'rejected':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

// Color palette for dynamic service packages
const packageColors = [
    { border: 'border-indigo-500', bg: 'bg-indigo-50', ring: 'ring-indigo-500', text: 'text-indigo-600' },
    { border: 'border-purple-500', bg: 'bg-purple-50', ring: 'ring-purple-500', text: 'text-purple-600' },
    { border: 'border-teal-500', bg: 'bg-teal-50', ring: 'ring-teal-500', text: 'text-teal-600' },
    { border: 'border-orange-500', bg: 'bg-orange-50', ring: 'ring-orange-500', text: 'text-orange-600' },
    { border: 'border-pink-500', bg: 'bg-pink-50', ring: 'ring-pink-500', text: 'text-pink-600' },
];

const getPackageColor = (index: number) => {
    return packageColors[index % packageColors.length];
};

const getTypeLabel = (serviceType: string) => {
    const pkg = props.servicePackages.find((p) => p.service_type === serviceType);
    return pkg?.title ?? serviceType;
};

const getTypeClass = (serviceType: string) => {
    const index = props.servicePackages.findIndex((p) => p.service_type === serviceType);
    if (index === -1) return 'bg-gray-100 text-gray-800';
    const color = getPackageColor(index);
    return `${color.bg} ${color.text}`;
};
</script>


<template>
    <Head title="My Services" />
    <component :is="Layout" :breadcrumbs="breadcrumbItems">
        <CustomerLayout>
            <div class="space-y-6">
                <!-- Header -->
                <div>
                    <h1 class="text-2xl font-semibold">My Services</h1>
                    <p class="mt-1 text-sm text-muted-foreground">View and track your verification services.</p>
                </div>

                <!-- Stats Cards -->
                <div class="flex flex-wrap gap-4">
                    <!-- Total Services Card -->
                    <button
                        @click="activeFilter = 'all'"
                        :class="[
                            'min-w-[140px] flex-1 rounded-lg border p-4 text-left transition',
                            activeFilter === 'all' ? 'border-primary bg-primary/5 ring-2 ring-primary' : 'bg-white hover:border-gray-300',
                        ]"
                    >
                        <p class="text-sm text-gray-500">Total Services</p>
                        <p class="text-2xl font-bold">{{ counts.total }}</p>
                    </button>
                    
                    <!-- Dynamic Service Package Cards -->
                    <button
                        v-for="(pkg, index) in servicePackages"
                        :key="pkg.id"
                        @click="activeFilter = pkg.service_type"
                        :class="[
                            'min-w-[140px] flex-1 rounded-lg border p-4 text-left transition',
                            activeFilter === pkg.service_type
                                ? `${getPackageColor(index).border} ${getPackageColor(index).bg} ring-2 ${getPackageColor(index).ring}`
                                : 'bg-white hover:border-gray-300',
                        ]"
                    >
                        <p class="text-sm text-gray-500">{{ pkg.title }}</p>
                        <p class="text-2xl font-bold" :class="getPackageColor(index).text">{{ counts.by_type[pkg.service_type] || 0 }}</p>
                    </button>
                </div>

                <!-- Services List -->
                <div v-if="filteredServices.length" class="space-y-4">
                    <div
                        v-for="item in filteredServices"
                        :key="`${item.type}-${item.id}`"
                        class="rounded-lg border bg-white p-4 transition hover:shadow-sm"
                    >
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="font-mono text-sm font-medium text-primary">{{ item.reference_number }}</span>
                                    <span
                                        :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', getTypeClass(item.service_type)]"
                                    >
                                        {{ getTypeLabel(item.service_type) }}
                                    </span>
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                            getStatusClass(item.status),
                                        ]"
                                    >
                                        {{ item.status_label }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-gray-600">{{ item.service_name }} • {{ item.payment_status === 'subscription' ? 'Subscription' : formatPrice(item.price) }}</p>
                                <p class="mt-1 text-xs text-gray-500">Submitted {{ formatDate(item.created_at) }}</p>
                            </div>

                            <div class="flex items-center gap-2">
                                <Link
                                    :href="item.url"
                                    class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90"
                                >
                                    View Details
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="rounded-lg border-2 border-dashed border-gray-300 bg-white p-12 text-center">
                    <div class="mb-4 flex justify-center">
                        <div class="rounded-full bg-gray-100 p-4">
                            <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                ></path>
                            </svg>
                        </div>
                    </div>
                    <h3 class="mb-1 text-lg font-medium text-gray-900">
                        {{ activeFilter === 'all' ? 'No services yet' : 'No ' + getTypeLabel(activeFilter).toLowerCase() + 's yet' }}
                    </h3>
                    <p class="mb-4 text-gray-500">
                        {{
                            activeFilter === 'all'
                                ? "You haven't purchased any services yet."
                                : "You haven't submitted any " + getTypeLabel(activeFilter).toLowerCase() + ' requests.'
                        }}
                    </p>
                </div>
            </div>
        </CustomerLayout>
    </component>
</template>
