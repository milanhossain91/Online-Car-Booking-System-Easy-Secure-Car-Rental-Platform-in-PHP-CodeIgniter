<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { 
    Shield, 
    Zap, 
    Clock, 
    ChevronRight,
    RefreshCw,
    Infinity as InfinityIcon,
    TrendingUp,
    Activity,
    CheckCircle,
    XCircle,
    Loader2,
    ExternalLink,
    Filter
} from 'lucide-vue-next';

interface VerificationLogItem {
    id: number;
    reference_number: string;
    service_type: string;
    service_name: string;
    icon: string | null;
    status: string;
    status_label: string;
    status_color: string;
    payment_type: string;
    price: number | null;
    submitted_at: string;
    submitted_at_formatted: string;
    submitted_at_relative: string;
    completed_at: string | null;
    url: string;
}

interface UsageByType {
    id: number;
    service_type: string;
    title: string;
    icon: string | null;
    count: number;
}

interface SubscriptionSummary {
    id: number;
    plan_name: string;
    category: string;
    billing_type: string;
    billing_label: string;
    price: number;
    limit: number;
    used: number;
    remaining: number;
    reset_date: string | null;
    started_at: string;
}

const props = defineProps<{
    usage: {
        oneTime: { used: number; limit: number; remaining: number };
        monthly: { used: number; limit: number; remaining: number; resetDate: string | null };
        total: { used: number; limit: number; remaining: number };
        used: number;
        limit: number;
        resetDate: string | null;
    };
    history: Array<{ cycle: string; used: number; limit: number }>;
    verificationLog: VerificationLogItem[];
    usageByType: UsageByType[];
    subscriptions: SubscriptionSummary[];
    upgradeUrl: string;
}>();

const percent = computed(() => Math.min(100, Math.round((props.usage.used / props.usage.limit) * 100)));
const hasOneTime = computed(() => props.usage.oneTime.limit > 0);
const hasMonthly = computed(() => props.usage.monthly.limit > 0);
const hasAnyPlan = computed(() => hasOneTime.value || hasMonthly.value);

const progressColor = computed(() => {
    if (percent.value >= 90) return 'bg-red-500';
    if (percent.value >= 70) return 'bg-amber-500';
    return 'bg-primary';
});

// Filter for verification log
const logFilter = ref<string>('all');
const filteredLog = computed(() => {
    if (logFilter.value === 'all') return props.verificationLog;
    return props.verificationLog.filter(item => item.service_type === logFilter.value);
});

// Status icon component helper
const getStatusIcon = (status: string) => {
    switch(status) {
        case 'completed': return CheckCircle;
        case 'failed': return XCircle;
        case 'processing': 
        case 'awaiting_verification': return Loader2;
        default: return Clock;
    }
};

const getStatusClass = (status: string) => {
    switch(status) {
        case 'completed': return 'text-green-600 bg-green-50';
        case 'failed': return 'text-red-600 bg-red-50';
        case 'processing': 
        case 'awaiting_verification': return 'text-blue-600 bg-blue-50';
        default: return 'text-amber-600 bg-amber-50';
    }
};

const page = usePage();
const Layout = computed(() => (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout);
const breadcrumbItems = [
    { title: 'Dashboard', href: '/application' },
    { title: 'Usage & Limits', href: '/application/usage' },
];
</script>

<template>
    <Head title="Usage & Limits" />
    <component :is="Layout" :breadcrumbs="breadcrumbItems">
        <CustomerLayout>
            <div class="space-y-6">
                <!-- Header -->
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Usage & Limits</h1>
                    <p class="mt-1 text-sm text-gray-500">Track your verification usage and activity across all subscriptions.</p>
                </div>

                <!-- Has Plans -->
                <template v-if="hasAnyPlan">
                    <!-- Total Usage Card -->
                    <div class="rounded-2xl border border-gray-200 bg-gradient-to-br from-white to-gray-50 p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center">
                                    <Shield class="w-6 h-6 text-primary" />
                                </div>
                                <div>
                                    <h2 class="text-lg font-semibold text-gray-900">Total Verifications</h2>
                                    <p class="text-sm text-gray-500">Across all subscriptions</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-3xl font-bold text-gray-900">{{ usage.total.remaining }}</div>
                                <div class="text-sm text-gray-500">remaining</div>
                            </div>
                        </div>
                        
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">{{ usage.used }} used of {{ usage.limit }}</span>
                                <span class="font-medium text-gray-900">{{ percent }}%</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-200">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="progressColor"
                                    :style="{ width: percent + '%' }"
                                ></div>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t">
                            <Link
                                :href="upgradeUrl"
                                class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:text-primary/80 transition"
                            >
                                <Zap class="w-4 h-4" />
                                Need more? Upgrade your plan
                                <ChevronRight class="w-4 h-4" />
                            </Link>
                        </div>
                    </div>

                    <!-- Usage By Type Grid -->
                    <div v-if="usageByType.length" class="rounded-2xl border border-gray-200 bg-white p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-lg bg-violet-100 flex items-center justify-center">
                                <Activity class="w-5 h-5 text-violet-600" />
                            </div>
                            <div>
                                <h2 class="font-semibold text-gray-900">Usage by Service Type</h2>
                                <p class="text-sm text-gray-500">Breakdown of verifications by category</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                            <div 
                                v-for="type in usageByType" 
                                :key="type.id"
                                class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 text-center hover:border-gray-200 transition"
                            >
                                <div class="text-2xl font-bold text-gray-900 mb-1">{{ type.count }}</div>
                                <div class="text-xs font-medium text-gray-500 truncate">{{ type.title }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Subscription Cards -->
                    <div class="grid gap-6 md:grid-cols-2">
                        <!-- One-Time (Permanent) Card -->
                        <div v-if="hasOneTime" class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50/50 to-white p-6">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="w-10 h-10 rounded-lg bg-emerald-100 flex items-center justify-center">
                                    <InfinityIcon class="w-5 h-5 text-emerald-600" />
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-900">Pay Per Verification</h3>
                                    <span class="text-xs font-medium rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5">Permanent</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-4 mb-4">
                                <div class="text-center p-3 rounded-xl bg-white border border-emerald-100">
                                    <div class="text-2xl font-bold text-gray-900">{{ usage.oneTime.used }}</div>
                                    <div class="text-xs text-gray-500 mt-1">Used</div>
                                </div>
                                <div class="text-center p-3 rounded-xl bg-white border border-emerald-100">
                                    <div class="text-2xl font-bold text-gray-900">{{ usage.oneTime.limit }}</div>
                                    <div class="text-xs text-gray-500 mt-1">Total</div>
                                </div>
                                <div class="text-center p-3 rounded-xl bg-emerald-100">
                                    <div class="text-2xl font-bold text-emerald-700">{{ usage.oneTime.remaining }}</div>
                                    <div class="text-xs text-emerald-600 mt-1">Left</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 text-xs text-gray-500 pt-3 border-t border-emerald-100">
                                <InfinityIcon class="w-3.5 h-3.5" />
                                <span>Never expires</span>
                            </div>
                        </div>

                        <!-- Monthly (Recurring) Card -->
                        <div v-if="hasMonthly" class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50/50 to-white p-6">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                                    <RefreshCw class="w-5 h-5 text-blue-600" />
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-900">Monthly Subscription</h3>
                                    <span class="text-xs font-medium rounded-full bg-blue-100 text-blue-700 px-2 py-0.5">Recurring</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-4 mb-4">
                                <div class="text-center p-3 rounded-xl bg-white border border-blue-100">
                                    <div class="text-2xl font-bold text-gray-900">{{ usage.monthly.used }}</div>
                                    <div class="text-xs text-gray-500 mt-1">Used</div>
                                </div>
                                <div class="text-center p-3 rounded-xl bg-white border border-blue-100">
                                    <div class="text-2xl font-bold text-gray-900">{{ usage.monthly.limit }}</div>
                                    <div class="text-xs text-gray-500 mt-1">Total</div>
                                </div>
                                <div class="text-center p-3 rounded-xl bg-blue-100">
                                    <div class="text-2xl font-bold text-blue-700">{{ usage.monthly.remaining }}</div>
                                    <div class="text-xs text-blue-600 mt-1">Left</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 text-xs text-gray-500 pt-3 border-t border-blue-100">
                                <Clock class="w-3.5 h-3.5" />
                                <span v-if="usage.monthly.resetDate">Resets {{ usage.monthly.resetDate }}</span>
                                <span v-else>No reset date</span>
                            </div>
                        </div>
                    </div>

                    <!-- Active Subscriptions -->
                    <div v-if="subscriptions.length" class="rounded-2xl border border-gray-200 bg-white p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                <Shield class="w-5 h-5 text-gray-600" />
                            </div>
                            <div>
                                <h2 class="font-semibold text-gray-900">Active Subscriptions</h2>
                                <p class="text-sm text-gray-500">Your current plans</p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div 
                                v-for="sub in subscriptions" 
                                :key="sub.id"
                                class="flex items-center justify-between p-4 rounded-xl border border-gray-100 bg-gray-50/50"
                            >
                                <div class="flex items-center gap-3">
                                    <div :class="[
                                        'w-8 h-8 rounded-lg flex items-center justify-center',
                                        sub.billing_type === 'one_time' ? 'bg-emerald-100' : 'bg-blue-100'
                                    ]">
                                        <InfinityIcon v-if="sub.billing_type === 'one_time'" class="w-4 h-4 text-emerald-600" />
                                        <RefreshCw v-else class="w-4 h-4 text-blue-600" />
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900">{{ sub.plan_name }}</div>
                                        <div class="text-xs text-gray-500">{{ sub.category }} • {{ sub.billing_label }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-semibold text-gray-900">{{ sub.remaining }}<span class="text-gray-400 font-normal">/{{ sub.limit }}</span></div>
                                    <div class="text-xs text-gray-500">{{ sub.reset_date ? `Resets ${sub.reset_date}` : 'Never expires' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Usage Priority Info -->
                    <div v-if="hasOneTime && hasMonthly" class="rounded-xl border border-blue-200 bg-blue-50/50 p-4 flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center flex-shrink-0">
                            <Zap class="w-4 h-4 text-blue-600" />
                        </div>
                        <div class="text-sm text-blue-800">
                            <strong>Usage Priority:</strong>
                            Monthly subscription verifications are used first, then one-time packages. This ensures you maximize the value of your permanent verifications.
                        </div>
                    </div>

                    <!-- Verification Activity Log -->
                    <div v-if="verificationLog.length" class="rounded-2xl border border-gray-200 bg-white p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center">
                                    <TrendingUp class="w-5 h-5 text-orange-600" />
                                </div>
                                <div>
                                    <h2 class="font-semibold text-gray-900">Verification Activity</h2>
                                    <p class="text-sm text-gray-500">Recent verification requests</p>
                                </div>
                            </div>

                            <!-- Filter -->
                            <div class="flex items-center gap-2">
                                <Filter class="w-4 h-4 text-gray-400" />
                                <select 
                                    v-model="logFilter"
                                    class="text-sm border-gray-200 rounded-lg focus:ring-primary focus:border-primary"
                                >
                                    <option value="all">All Types</option>
                                    <option v-for="type in usageByType" :key="type.service_type" :value="type.service_type">
                                        {{ type.title }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div 
                                v-for="log in filteredLog" 
                                :key="log.id"
                                class="flex items-center justify-between p-4 rounded-xl border border-gray-100 hover:border-gray-200 transition group"
                            >
                                <div class="flex items-center gap-4 flex-1 min-w-0">
                                    <div :class="[
                                        'w-10 h-10 rounded-lg flex items-center justify-center',
                                        getStatusClass(log.status)
                                    ]">
                                        <component 
                                            :is="getStatusIcon(log.status)" 
                                            :class="[
                                                'w-5 h-5',
                                                log.status === 'processing' || log.status === 'awaiting_verification' ? 'animate-spin' : ''
                                            ]"
                                        />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono text-sm font-medium text-gray-900">{{ log.reference_number }}</span>
                                            <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">{{ log.service_name }}</span>
                                            <span :class="[
                                                'text-xs font-medium px-2 py-0.5 rounded-full',
                                                getStatusClass(log.status)
                                            ]">{{ log.status_label }}</span>
                                        </div>
                                        <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                                            <Clock class="w-3 h-3" />
                                            <span>{{ log.submitted_at_formatted }}</span>
                                            <span class="text-gray-300">•</span>
                                            <span>{{ log.payment_type }}</span>
                                            <span v-if="log.price" class="text-gray-300">•</span>
                                            <span v-if="log.price">${{ log.price.toFixed(2) }}</span>
                                        </div>
                                    </div>
                                </div>
                                <Link 
                                    :href="log.url"
                                    class="flex items-center gap-1 text-sm text-gray-500 hover:text-primary transition opacity-0 group-hover:opacity-100"
                                >
                                    View
                                    <ExternalLink class="w-3.5 h-3.5" />
                                </Link>
                            </div>
                        </div>

                        <!-- Show more link -->
                        <div v-if="verificationLog.length >= 10" class="mt-4 pt-4 border-t text-center">
                            <Link 
                                href="/application/add-on-services"
                                class="text-sm text-primary hover:text-primary/80 font-medium"
                            >
                                View all verifications →
                            </Link>
                        </div>
                    </div>

                    <!-- Monthly History -->
                    <div v-if="hasMonthly && history.length" class="rounded-2xl border border-gray-200 bg-white p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                <TrendingUp class="w-5 h-5 text-gray-600" />
                            </div>
                            <div>
                                <h2 class="font-semibold text-gray-900">Monthly History</h2>
                                <p class="text-sm text-gray-500">Past billing cycles</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                            <div 
                                v-for="h in history" 
                                :key="h.cycle" 
                                class="rounded-xl border border-gray-100 bg-gray-50/50 p-3"
                            >
                                <div class="text-xs font-medium text-gray-500 mb-1">{{ h.cycle }}</div>
                                <div class="text-lg font-bold text-gray-900">{{ h.used }}<span class="text-sm font-normal text-gray-400">/{{ h.limit }}</span></div>
                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-200">
                                    <div 
                                        class="h-full rounded-full bg-primary transition-all" 
                                        :style="{ width: Math.min(100, Math.round((h.used / h.limit) * 100)) + '%' }"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- No Plans State -->
                <div v-else class="rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50/50 p-12">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 rounded-2xl bg-gray-200/50 flex items-center justify-center mb-4">
                            <Shield class="w-8 h-8 text-gray-400" />
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-2">No Active Plans</h3>
                        <p class="text-gray-500 mb-6 max-w-sm">
                            Subscribe to a plan to start running verifications and track your usage here.
                        </p>
                        <Link
                            :href="upgradeUrl"
                            class="inline-flex items-center gap-2 rounded-xl bg-primary px-6 py-3 font-medium text-white hover:bg-primary/90 shadow-sm transition"
                        >
                            <Zap class="w-4 h-4" />
                            Choose a Plan
                            <ChevronRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </CustomerLayout>
    </component>
</template>
