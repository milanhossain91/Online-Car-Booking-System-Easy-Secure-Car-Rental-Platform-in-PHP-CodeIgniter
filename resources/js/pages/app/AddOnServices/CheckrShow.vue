<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface CheckrRequest {
    id: number;
    reference_number: string;
    service_type: string;
    service_type_name: string;
    status: string;
    status_label: string;
    price_charged: number;
    payment_status: string;
    created_at: string;
    updated_at: string;
    completed_at: string | null;
    collection_link?: string | null;
    webhook_received_at?: string | null;
    package: {
        id: number;
        title: string;
        service_type: string;
    } | null;
    result_summary: string | null;
    response_data: any;
}

const props = defineProps<{
    request: CheckrRequest;
}>();

const page = usePage();
const Layout = computed(() => ((page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout));
const breadcrumbItems = [
    { title: 'Dashboard', href: '/application' },
    { title: 'My Services', href: '/application/add-on-services' },
    { title: props.request.reference_number, href: '#' },
];

const showJsonViewer = ref(true);

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price);
};

const formatDate = (date: string) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const getStatusClass = (status: string) => {
    switch (status) {
        case 'pending':
            return 'bg-yellow-100 text-yellow-800';
        case 'processing':
            return 'bg-blue-100 text-blue-800';
        case 'awaiting_verification':
            return 'bg-purple-100 text-purple-800';
        case 'completed':
            return 'bg-green-100 text-green-800';
        case 'failed':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

// Digital Footprint Check specific
const isDigitalFootprint = computed(() => props.request.service_type === 'digital_footprint_check');
const showCollectionLink = computed(() => isDigitalFootprint.value && props.request.collection_link && props.request.status === 'awaiting_verification');

const getPaymentStatusClass = (status: string) => {
    switch (status) {
        case 'paid':
            return 'bg-green-100 text-green-800';
        case 'pending':
            return 'bg-yellow-100 text-yellow-800';
        case 'failed':
            return 'bg-red-100 text-red-800';
        case 'refunded':
            return 'bg-purple-100 text-purple-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

// Format JSON with syntax highlighting
const formatJson = (obj: any): string => {
    if (!obj) return '';
    const json = JSON.stringify(obj, null, 2);
    return json
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"([^"]+)":/g, '<span class="json-key">"$1"</span>:')
        .replace(/:\s*"([^"]*)"/g, ': <span class="json-string">"$1"</span>')
        .replace(/:\s*(true|false)/g, ': <span class="json-boolean">$1</span>')
        .replace(/:\s*(null)/g, ': <span class="json-null">$1</span>')
        .replace(/:\s*(\d+\.?\d*)/g, ': <span class="json-number">$1</span>');
};

// Extract key results for summary display
const resultsSummary = computed(() => {
    const data = props.request.response_data;
    if (!data) return null;

    const summary: Record<string, any> = {};

    // Common fields
    if (data.id) summary['Check ID'] = data.id;
    if (data.check_type) summary['Check Type'] = data.check_type;
    if (data.status) summary['Status'] = data.status;
    if (data.completed_at) summary['Completed At'] = formatDate(data.completed_at);

    // Results info
    if (data.results_info) {
        if (data.results_info.records_found !== undefined) {
            summary['Records Found'] = data.results_info.records_found;
        }
        if (data.results_info.records_returned !== undefined) {
            summary['Records Returned'] = data.results_info.records_returned;
        }
    }

    // Driver license results
    if (data.results?.passenger?.validity) {
        summary['License Validity'] = data.results.passenger.validity;
    }

    // MVR specific
    if (data.results?.driver_information) {
        const dl = data.results.driver_information;
        if (dl.name) {
            summary['Driver Name'] = `${dl.name.first} ${dl.name.middle || ''} ${dl.name.last}`.trim();
        }
        if (dl.license?.number) summary['License Number'] = dl.license.number;
        if (dl.license?.jurisdiction) summary['State'] = dl.license.jurisdiction;
    }

    if (data.results?.driver_events?.length) {
        summary['Driving Events'] = data.results.driver_events.length;
    }

    // PII Validation
    if (data.results?.overall_score !== undefined) {
        summary['Overall Score'] = (data.results.overall_score * 100).toFixed(0) + '%';
    }

    return Object.keys(summary).length > 0 ? summary : null;
});

// Get criminal records if instant search
const criminalRecords = computed(() => {
    const data = props.request.response_data;
    if (!data?.results || !Array.isArray(data.results)) return [];
    return data.results.slice(0, 10); // Show first 10 records
});

// Get driver license check result
const driverLicenseResult = computed(() => {
    const data = props.request.response_data;
    if (!data || props.request.service_type !== 'driver_license_check') return null;
    if (!data.results) return null;

    return {
        checkId: data.id,
        checkType: data.check_type,
        completedAt: data.completed_at,
        requestedProfile: data.results?.requested_profile || null,
        passengerValidity: data.results?.passenger?.validity || 'UNKNOWN',
    };
});

// Get MVR result
const mvrResult = computed(() => {
    const data = props.request.response_data;
    if (!data || props.request.service_type !== 'mvr') return null;
    if (!data.results) return null;

    const licenses = data.results?.licenses || [];
    const currentLicense = licenses.find((l: any) => l.type === 'PASSENGER') || null;

    return {
        checkId: data.id,
        checkType: data.check_type,
        completedAt: data.completed_at,
        orderDetails: data.results?.order_details || null,
        driverInfo: data.results?.driver_information || null,
        driverEvents: data.results?.driver_events || [],
        licenses: licenses,
        currentLicense: currentLicense,
        miscellaneous: data.results?.miscellaneous || [],
    };
});

const getValidityClass = (validity: string) => {
    switch (validity?.toUpperCase()) {
        case 'VALID':
            return 'bg-green-100 text-green-800 border-green-200';
        case 'INVALID':
        case 'EXPIRED':
        case 'REVOKED':
        case 'SUSPENDED':
            return 'bg-red-100 text-red-800 border-red-200';
        default:
            return 'bg-yellow-100 text-yellow-800 border-yellow-200';
    }
};
</script>

<template>
    <Head :title="`Checkr Request - ${request.reference_number}`" />
    <component :is="Layout" :breadcrumbs="breadcrumbItems">
        <CustomerLayout>
            <div class="space-y-6">
                <!-- Header -->
                <div class="flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-3">
                            <Link :href="route('app.add-on-services')" class="text-gray-500 hover:text-gray-700">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                </svg>
                            </Link>
                            <h1 class="text-2xl font-semibold">{{ request.reference_number }}</h1>
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ request.service_type_name }} • Submitted {{ formatDate(request.created_at) }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <span :class="['inline-flex items-center rounded-full px-3 py-1 text-sm font-medium', getStatusClass(request.status)]">
                            {{ request.status_label }}
                        </span>
                    </div>
                </div>

                <!-- Details Card -->
                <div class="rounded-lg border bg-white shadow-sm">
                    <div class="border-b p-6">
                        <h2 class="text-lg font-semibold">Request Details</h2>
                    </div>
                    <div class="p-6">
                        <dl class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <dt class="text-sm text-gray-500">Reference Number</dt>
                                <dd class="mt-1 font-mono font-medium">{{ request.reference_number }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Service Type</dt>
                                <dd class="mt-1 font-medium">{{ request.service_type_name }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Package</dt>
                                <dd class="mt-1">{{ request.package?.title || 'N/A' }}</dd>
                            </div>
                            <div v-if="request.payment_status !== 'subscription'">
                                <dt class="text-sm text-gray-500">Amount Paid</dt>
                                <dd class="mt-1 font-bold text-primary">{{ formatPrice(request.price_charged) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Payment Status</dt>
                                <dd class="mt-1">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                                            getPaymentStatusClass(request.payment_status),
                                        ]"
                                    >
                                        {{ request.payment_status }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Status</dt>
                                <dd class="mt-1">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                            getStatusClass(request.status),
                                        ]"
                                    >
                                        {{ request.status_label }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Submitted At</dt>
                                <dd class="mt-1">{{ formatDate(request.created_at) }}</dd>
                            </div>
                            <div v-if="request.completed_at">
                                <dt class="text-sm text-gray-500">Completed At</dt>
                                <dd class="mt-1">{{ formatDate(request.completed_at) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Document Verification Card (Digital Footprint Check) -->
                <div v-if="showCollectionLink" class="rounded-lg border-2 border-purple-200 bg-gradient-to-br from-purple-50 to-indigo-50 shadow-sm">
                    <div class="border-b border-purple-200 p-6">
                        <div class="flex items-center gap-3">
                            <div class="rounded-full bg-purple-100 p-2">
                                <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-purple-900">Action Required: Document Verification</h2>
                                <p class="text-sm text-purple-700">Complete your identity verification to proceed</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="mb-6 rounded-lg bg-white p-4 shadow-sm">
                            <p class="mb-4 text-sm text-gray-700">
                                <strong>What to do:</strong> Click the button below or scan the QR code with your phone to complete the document verification process. You'll need to take photos of your ID and a selfie.
                            </p>
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                                <a
                                    :href="request.collection_link"
                                    target="_blank"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-purple-600 px-6 py-3 text-sm font-medium text-white shadow-sm hover:bg-purple-700 transition-colors"
                                >
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                    </svg>
                                    Start Verification
                                </a>
                                <span class="text-sm text-gray-500">or scan the QR code on mobile</span>
                            </div>
                        </div>
                        
                        <!-- QR Code if available -->
                        <div v-if="request.response_data?.results?.collection_link?.qr_code" class="flex flex-col items-center rounded-lg border border-gray-200 bg-white p-6">
                            <p class="mb-4 text-sm text-gray-600">Scan with your phone camera</p>
                            <img 
                                :src="request.response_data.results.collection_link.qr_code" 
                                alt="Verification QR Code"
                                class="h-40 w-40 rounded border"
                            />
                        </div>
                        
                        <div class="mt-4 rounded-lg bg-purple-100/50 p-4">
                            <p class="text-xs text-purple-700">
                                <strong>Note:</strong> An SMS with the verification link was sent to your phone. Once you complete the verification, this page will automatically update with your results.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Digital Footprint Results (when completed) -->
                <div v-if="isDigitalFootprint && request.status === 'completed' && request.response_data?.results" class="overflow-hidden rounded-lg border bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b p-4">
                        <h2 class="text-lg font-semibold">Document Verification Results</h2>
                        <span
                            :class="[
                                'inline-flex items-center rounded-full border px-4 py-1.5 text-sm font-bold',
                                request.response_data.results.result === 'accept' ? 'bg-green-100 text-green-800 border-green-200' : 'bg-red-100 text-red-800 border-red-200',
                            ]"
                        >
                            <svg v-if="request.response_data.results.result === 'accept'" class="mr-1.5 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            {{ (request.response_data.results.result || 'Unknown').toUpperCase() }}
                        </span>
                    </div>
                    <div class="p-6">
                        <dl class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div v-if="request.response_data.results.document_type?.type">
                                <dt class="text-sm text-gray-500">Document Type</dt>
                                <dd class="mt-1 font-medium">{{ request.response_data.results.document_type.type }}</dd>
                            </div>
                            <div v-if="request.response_data.results.document_type?.state">
                                <dt class="text-sm text-gray-500">Issuing State</dt>
                                <dd class="mt-1 font-medium">{{ request.response_data.results.document_type.state }}</dd>
                            </div>
                            <div v-if="request.response_data.results.document_data?.full_name">
                                <dt class="text-sm text-gray-500">Name on Document</dt>
                                <dd class="mt-1 font-medium">{{ request.response_data.results.document_data.full_name }}</dd>
                            </div>
                            <div v-if="request.response_data.results.document_data?.expiration_date">
                                <dt class="text-sm text-gray-500">Document Expiration</dt>
                                <dd class="mt-1 font-medium">{{ request.response_data.results.document_data.expiration_date }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Response Summary Card -->
                <div v-if="resultsSummary && request.response_data" class="overflow-hidden rounded-lg border bg-slate-800 text-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-700 p-4">
                        <h2 class="text-lg font-semibold">Response Summary</h2>
                        <span class="rounded-full bg-emerald-500/20 px-3 py-1 text-sm font-medium text-emerald-400"> API Response </span>
                    </div>
                    <div class="border-b border-slate-700 bg-slate-800/50 p-6">
                        <dl class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                            <div v-for="(value, key) in resultsSummary" :key="key" class="rounded-lg bg-slate-700/50 p-3">
                                <dt class="text-xs tracking-wider text-slate-400 uppercase">{{ key }}</dt>
                                <dd class="mt-1 text-sm font-medium text-white">{{ value }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Driver License Check Results -->
                <div v-if="driverLicenseResult" class="overflow-hidden rounded-lg border bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b p-4">
                        <h2 class="text-lg font-semibold">Driver License Status Check</h2>
                        <span
                            :class="[
                                'inline-flex items-center rounded-full border px-4 py-1.5 text-sm font-bold',
                                getValidityClass(driverLicenseResult.passengerValidity),
                            ]"
                        >
                            <svg
                                v-if="driverLicenseResult.passengerValidity === 'VALID'"
                                class="mr-1.5 h-4 w-4"
                                fill="currentColor"
                                viewBox="0 0 20 20"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <svg v-else class="mr-1.5 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            {{ driverLicenseResult.passengerValidity }}
                        </span>
                    </div>

                    <div class="p-6">
                        <div class="mb-6 flex items-center gap-4 rounded-lg p-4" :class="getValidityClass(driverLicenseResult.passengerValidity)">
                            <div class="flex-shrink-0">
                                <svg
                                    v-if="driverLicenseResult.passengerValidity === 'VALID'"
                                    class="h-12 w-12"
                                    fill="currentColor"
                                    viewBox="0 0 20 20"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                                <svg v-else class="h-12 w-12" fill="currentColor" viewBox="0 0 20 20">
                                    <path
                                        fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold">Driver's License is {{ driverLicenseResult.passengerValidity }}</h3>
                                <p class="text-sm opacity-80">
                                    {{
                                        driverLicenseResult.passengerValidity === 'VALID'
                                            ? 'The driver license status check has been verified successfully.'
                                            : 'Please review the license status and take appropriate action.'
                                    }}
                                </p>
                            </div>
                        </div>

                        <h4 class="mb-3 text-sm font-semibold tracking-wider text-gray-500 uppercase">Requested Profile</h4>
                        <dl v-if="driverLicenseResult.requestedProfile" class="grid grid-cols-2 gap-4 md:grid-cols-3">
                            <div class="rounded-lg bg-gray-50 p-3">
                                <dt class="text-xs text-gray-500">First Name</dt>
                                <dd class="font-medium text-gray-900">{{ driverLicenseResult.requestedProfile.first_name || 'N/A' }}</dd>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <dt class="text-xs text-gray-500">Last Name</dt>
                                <dd class="font-medium text-gray-900">{{ driverLicenseResult.requestedProfile.last_name || 'N/A' }}</dd>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <dt class="text-xs text-gray-500">Date of Birth</dt>
                                <dd class="font-mono font-medium text-gray-900">{{ driverLicenseResult.requestedProfile.dob || 'N/A' }}</dd>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <dt class="text-xs text-gray-500">License Number</dt>
                                <dd class="font-mono font-medium text-gray-900">
                                    {{ driverLicenseResult.requestedProfile.driver_license_number || 'N/A' }}
                                </dd>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <dt class="text-xs text-gray-500">State</dt>
                                <dd class="font-medium text-gray-900">{{ driverLicenseResult.requestedProfile.driver_license_state || 'N/A' }}</dd>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <dt class="text-xs text-gray-500">Passenger License</dt>
                                <dd
                                    class="font-medium"
                                    :class="driverLicenseResult.passengerValidity === 'VALID' ? 'text-green-600' : 'text-red-600'"
                                >
                                    {{ driverLicenseResult.passengerValidity }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- MVR Results -->
                <div v-if="mvrResult" class="overflow-hidden rounded-lg border bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b p-4">
                        <h2 class="text-lg font-semibold">Motor Vehicle Report</h2>
                        <span
                            v-if="mvrResult.orderDetails?.result_code"
                            :class="[
                                'inline-flex items-center rounded-full px-3 py-1 text-sm font-medium',
                                mvrResult.orderDetails.result_code === 'FOUND' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800',
                            ]"
                        >
                            {{ mvrResult.orderDetails.result_code }}
                        </span>
                    </div>

                    <div class="space-y-6 p-6">
                        <!-- Current License Status Card -->
                        <div
                            v-if="mvrResult.currentLicense"
                            class="rounded-lg border-2 p-4"
                            :class="getValidityClass(mvrResult.currentLicense.validity)"
                        >
                            <div class="flex items-center gap-4">
                                <div class="flex-shrink-0">
                                    <svg
                                        v-if="mvrResult.currentLicense.validity === 'VALID'"
                                        class="h-10 w-10"
                                        fill="currentColor"
                                        viewBox="0 0 20 20"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    <svg v-else class="h-10 w-10" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-lg font-bold">
                                        {{ mvrResult.currentLicense.class_code }} - {{ mvrResult.currentLicense.status_description }}
                                    </h3>
                                    <p class="text-sm opacity-80">{{ mvrResult.currentLicense.class_description }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-medium">Expires: {{ mvrResult.currentLicense.expires_on }}</p>
                                    <p class="text-xs opacity-70">Issued: {{ mvrResult.currentLicense.issued_on }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Driver Information -->
                        <div v-if="mvrResult.driverInfo">
                            <h4 class="mb-3 text-sm font-semibold tracking-wider text-gray-500 uppercase">Driver Information</h4>
                            <dl class="grid grid-cols-2 gap-4 md:grid-cols-4">
                                <div class="rounded-lg bg-gray-50 p-3">
                                    <dt class="text-xs text-gray-500">Full Name</dt>
                                    <dd class="font-medium text-gray-900">
                                        {{ mvrResult.driverInfo.name?.first }} {{ mvrResult.driverInfo.name?.middle }}
                                        {{ mvrResult.driverInfo.name?.last }}
                                    </dd>
                                </div>
                                <div class="rounded-lg bg-gray-50 p-3">
                                    <dt class="text-xs text-gray-500">Date of Birth</dt>
                                    <dd class="font-mono font-medium text-gray-900">{{ mvrResult.driverInfo.date_of_birth || 'N/A' }}</dd>
                                </div>
                                <div class="rounded-lg bg-gray-50 p-3">
                                    <dt class="text-xs text-gray-500">License Number</dt>
                                    <dd class="font-mono font-medium text-gray-900">{{ mvrResult.driverInfo.license?.number || 'N/A' }}</dd>
                                </div>
                                <div class="rounded-lg bg-gray-50 p-3">
                                    <dt class="text-xs text-gray-500">Jurisdiction</dt>
                                    <dd class="font-medium text-gray-900">{{ mvrResult.driverInfo.license?.jurisdiction || 'N/A' }}</dd>
                                </div>
                            </dl>
                        </div>

                        <!-- Driver Events / Violations -->
                        <div v-if="mvrResult.driverEvents.length > 0">
                            <h4 class="mb-3 flex items-center gap-2 text-sm font-semibold tracking-wider text-gray-500 uppercase">
                                Driving Events
                                <span class="rounded-full bg-orange-100 px-2 py-0.5 text-xs text-orange-700">{{
                                    mvrResult.driverEvents.length
                                }}</span>
                            </h4>
                            <div class="space-y-3">
                                <div
                                    v-for="(event, idx) in mvrResult.driverEvents"
                                    :key="idx"
                                    class="rounded-lg border-l-4 bg-gray-50 p-4"
                                    :class="event.type === 'VIOLATION' ? 'border-orange-400' : 'border-gray-300'"
                                >
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="flex-1">
                                            <p class="font-medium text-gray-900">{{ event.description }}</p>
                                            <div class="mt-1 flex flex-wrap gap-2 text-sm text-gray-500">
                                                <span v-if="event.location">📍 {{ event.location }}</span>
                                                <span v-if="event.date">📅 {{ event.date }}</span>
                                                <span v-if="event.jurisdiction">🏛️ {{ event.jurisdiction }}</span>
                                            </div>
                                        </div>
                                        <span
                                            class="flex-shrink-0 rounded px-2 py-1 text-xs font-medium"
                                            :class="event.type === 'VIOLATION' ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-600'"
                                        >
                                            {{ event.type }}
                                        </span>
                                    </div>
                                    <div v-if="event.disposition || event.points" class="mt-2 flex gap-4 text-xs text-gray-500">
                                        <span v-if="event.disposition" class="rounded bg-gray-100 px-2 py-1">{{ event.disposition }}</span>
                                        <span v-if="event.points" class="rounded bg-gray-100 px-2 py-1">Points: {{ event.points }}</span>
                                        <span v-if="event.disposition_date" class="rounded bg-gray-100 px-2 py-1"
                                            >Disposed: {{ event.disposition_date }}</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-else class="py-4 text-center text-gray-500">
                            <svg class="mx-auto mb-2 h-12 w-12 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <p class="font-medium text-green-600">No driving violations found</p>
                        </div>

                        <!-- License History -->
                        <div v-if="mvrResult.licenses.length > 1">
                            <h4 class="mb-3 text-sm font-semibold tracking-wider text-gray-500 uppercase">License History</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Class</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Issued</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <tr
                                            v-for="(lic, idx) in mvrResult.licenses"
                                            :key="idx"
                                            :class="lic.type === 'PASSENGER' ? 'bg-green-50' : ''"
                                        >
                                            <td class="px-4 py-2 text-sm">
                                                <span :class="lic.type === 'PASSENGER' ? 'font-bold text-green-700' : 'text-gray-600'">{{
                                                    lic.type
                                                }}</span>
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-900">{{ lic.class_code }}</td>
                                            <td class="px-4 py-2 text-sm">
                                                <span
                                                    v-if="lic.validity"
                                                    :class="lic.validity === 'VALID' ? 'font-medium text-green-600' : 'text-gray-500'"
                                                    >{{ lic.validity }}</span
                                                >
                                                <span v-else class="text-gray-400">-</span>
                                            </td>
                                            <td class="px-4 py-2 font-mono text-sm text-gray-500">{{ lic.issued_on || '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-500">{{ lic.comments?.join(', ') || '-' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Miscellaneous Info -->
                        <div v-if="mvrResult.miscellaneous.length > 0">
                            <h4 class="mb-3 text-sm font-semibold tracking-wider text-gray-500 uppercase">Additional Information</h4>
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                <div
                                    v-for="(misc, idx) in mvrResult.miscellaneous.filter((m) => m.description !== 'Other')"
                                    :key="idx"
                                    class="rounded-lg bg-gray-50 p-3"
                                >
                                    <dt class="text-xs text-gray-500 uppercase">{{ misc.description }}</dt>
                                    <dd class="text-sm text-gray-900">
                                        {{ misc.comments?.join(' • ') || misc.date }}
                                    </dd>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Criminal Records (if instant search) -->
                <div v-if="criminalRecords.length > 0" class="overflow-hidden rounded-lg border bg-white shadow-sm">
                    <div class="border-b p-4">
                        <h2 class="text-lg font-semibold">Records Found</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Showing {{ criminalRecords.length }} of
                            {{ request.response_data?.results_info?.records_found || criminalRecords.length }} records
                        </p>
                    </div>
                    <div class="divide-y">
                        <div v-for="(record, idx) in criminalRecords" :key="idx" class="p-4 hover:bg-gray-50">
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium">{{ record.person?.full_name || 'Unknown' }}</span>
                                        <span class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-600 capitalize">{{ record.category }}</span>
                                    </div>
                                    <p v-if="record.source" class="mt-1 text-sm text-gray-500">
                                        Source: {{ record.source.name }} ({{ record.source.state }})
                                    </p>
                                </div>
                                <span v-if="record.cases?.length" class="text-xs text-gray-400">{{ record.cases.length }} case(s)</span>
                            </div>
                            <div v-if="record.cases?.length" class="mt-3 space-y-2">
                                <div v-for="(caseItem, cIdx) in record.cases" :key="cIdx" class="border-l-2 border-gray-200 pl-4">
                                    <p class="text-sm font-medium text-gray-700">{{ caseItem.case_number }}</p>
                                    <p v-if="caseItem.court_name" class="text-xs text-gray-500">{{ caseItem.court_name }}</p>
                                    <div v-if="caseItem.charges?.length" class="mt-1">
                                        <span
                                            v-for="(charge, chIdx) in caseItem.charges"
                                            :key="chIdx"
                                            :class="[
                                                'mr-1 mb-1 inline-block rounded px-2 py-0.5 text-xs',
                                                charge.type === 'felony'
                                                    ? 'bg-red-100 text-red-700'
                                                    : charge.type === 'misdemeanor'
                                                      ? 'bg-orange-100 text-orange-700'
                                                      : 'bg-gray-100 text-gray-600',
                                            ]"
                                        >
                                            {{ charge.description }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Full Response JSON -->
                <div v-if="request.response_data" class="overflow-hidden rounded-lg border bg-slate-800 text-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-700 p-4">
                        <h4 class="font-semibold">Full API Response</h4>
                        <button
                            @click="showJsonViewer = !showJsonViewer"
                            class="rounded bg-slate-700 px-3 py-1 text-xs text-slate-400 transition-colors hover:bg-slate-600 hover:text-white"
                        >
                            {{ showJsonViewer ? 'Hide' : 'Show' }}
                        </button>
                    </div>
                    <div v-if="showJsonViewer" class="p-4">
                        <div class="max-h-96 overflow-auto rounded-lg bg-slate-900 p-4">
                            <pre class="font-mono text-sm whitespace-pre-wrap" v-html="formatJson(request.response_data)"></pre>
                        </div>
                    </div>
                </div>

                <!-- Status Messages -->
                <div v-if="request.status === 'pending'" class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                    <div class="flex">
                        <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                            <path
                                fill-rule="evenodd"
                                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd"
                            ></path>
                        </svg>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-yellow-800">Pending Review</h3>
                            <p class="mt-1 text-sm text-yellow-700">Your request is pending and will be processed shortly.</p>
                        </div>
                    </div>
                </div>

                <div v-else-if="request.status === 'processing'" class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                    <div class="flex">
                        <svg class="h-5 w-5 animate-spin text-blue-400" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                            ></path>
                        </svg>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-blue-800">Processing</h3>
                            <p class="mt-1 text-sm text-blue-700">Your verification is currently being processed. This may take a few minutes.</p>
                        </div>
                    </div>
                </div>

                <div v-else-if="request.status === 'failed'" class="rounded-lg border border-red-200 bg-red-50 p-4">
                    <div class="flex">
                        <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                clip-rule="evenodd"
                            ></path>
                        </svg>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-red-800">Request Failed</h3>
                            <p class="mt-1 text-sm text-red-700">
                                There was an issue processing your request. Please contact support for assistance.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </CustomerLayout>
    </component>
</template>

<style scoped>
.json-key {
    color: #92278f;
}
.json-string {
    color: #3ab54a;
}
.json-number {
    color: #25aae2;
}
.json-boolean {
    color: #f98280;
}
.json-null {
    color: #f1592a;
}
</style>
