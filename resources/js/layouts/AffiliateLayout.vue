<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Flash from '@/components/Flash.vue'

const page = usePage()
const user = computed(() => (page.props as any)?.auth?.user)
const affiliate = computed(() => (page.props as any)?.auth?.affiliate)
const settings = computed(() => (page.props as any)?.settings ?? {})

const sidebarCollapsed = ref(false)
const mobileMenuOpen = ref(false)

const sidebarItems = [
  { label: 'Dashboard', href: '/affiliate/dashboard', icon: 'fa-home', name: 'affiliate.dashboard' },
  { label: 'Referrals', href: '/affiliate/referrals', icon: 'fa-link', name: 'affiliate.referrals' },
  { label: 'Conversions', href: '/affiliate/conversions', icon: 'fa-chart-line', name: 'affiliate.conversions' },
  { label: 'Payouts', href: '/affiliate/payouts', icon: 'fa-money-bill', name: 'affiliate.payouts' },
  // { label: 'Marketing', href: '/affiliate/materials', icon: 'fa-bullhorn', name: 'affiliate.materials' },
  { label: 'Profile', href: '/affiliate/profile', icon: 'fa-user', name: 'affiliate.profile' },
  { label: 'Settings', href: '/affiliate/settings', icon: 'fa-cog', name: 'affiliate.settings' },
]

const currentRoute = computed(() => (page.props as any)?.ziggy?.location ?? '')

const isActive = (href: string) => {
  return currentRoute.value.includes(href)
}

const toggleSidebar = () => {
  sidebarCollapsed.value = !sidebarCollapsed.value
}
</script>

<template>
  <div class="min-h-screen flex bg-gray-100">
    <!-- Sidebar -->
    <aside 
      :class="[
        'fixed inset-y-0 left-0 z-50 flex flex-col bg-gray-900 text-white transition-all duration-300',
        sidebarCollapsed ? 'w-20' : 'w-64',
        mobileMenuOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'
      ]"
    >
      <!-- Logo -->
      <div class="flex items-center justify-between h-16 px-4 border-b border-gray-700">
        <Link href="/" class="flex items-center gap-2">
          <img :src="settings.logo || '/images/insureverify-ai-logo.png'" alt="Logo" class="h-8 w-auto" />
          <span v-if="!sidebarCollapsed" class="text-lg font-bold text-white">Affiliate</span>
        </Link>
        <button @click="toggleSidebar" class="hidden md:block text-gray-400 hover:text-white">
          <i :class="['fa-solid', sidebarCollapsed ? 'fa-chevron-right' : 'fa-chevron-left']"></i>
        </button>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 overflow-y-auto py-4">
        <ul class="space-y-1 px-3">
          <li v-for="item in sidebarItems" :key="item.href">
            <Link 
              :href="item.href"
              :class="[
                'flex items-center gap-3 px-3 py-3 rounded-lg transition-colors',
                isActive(item.href) 
                  ? 'bg-sky-600 text-white' 
                  : 'text-gray-300 hover:bg-gray-800 hover:text-white'
              ]"
            >
              <i :class="['fa-solid', item.icon, 'w-5 text-center']"></i>
              <span v-if="!sidebarCollapsed">{{ item.label }}</span>
            </Link>
          </li>
        </ul>
      </nav>

      <!-- User/Affiliate Switcher -->
      <div class="border-t border-gray-700 p-4">
        <Link 
          href="/application" 
          class="flex items-center gap-3 px-3 py-2 text-sm text-gray-400 hover:text-white rounded-lg hover:bg-gray-800 transition-colors"
        >
          <i class="fa-solid fa-arrow-right-arrow-left w-5 text-center"></i>
          <span v-if="!sidebarCollapsed">Switch to User Dashboard</span>
        </Link>
      </div>
    </aside>

    <!-- Mobile Overlay -->
    <div 
      v-if="mobileMenuOpen" 
      class="fixed inset-0 bg-black/50 z-40 md:hidden"
      @click="mobileMenuOpen = false"
    ></div>

    <!-- Main Content -->
    <div :class="['flex-1 flex flex-col transition-all duration-300', sidebarCollapsed ? 'md:ml-20' : 'md:ml-64']">
      <!-- Top Header -->
      <header class="sticky top-0 z-30 bg-white shadow-sm h-16 flex items-center justify-between px-4 md:px-6">
        <div class="flex items-center gap-4">
          <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden text-gray-600">
            <i class="fa-solid fa-bars text-xl"></i>
          </button>
          <h1 class="text-lg font-semibold text-gray-800">Affiliate Portal</h1>
        </div>

        <div class="flex items-center gap-4">
          <span class="text-sm text-gray-600">{{ user?.name }}</span>
          <span 
            v-if="affiliate?.status === 'approved'" 
            class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full"
          >
            Active
          </span>
          <span 
            v-else-if="affiliate?.status === 'pending'" 
            class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full"
          >
            Pending
          </span>
          <Link 
            :href="route('affiliate.logout')" 
            method="post" 
            as="button" 
            class="text-sm text-red-600 hover:text-red-800"
          >
            <i class="fa-solid fa-sign-out-alt mr-1"></i>
            Logout
          </Link>
        </div>
      </header>

      <!-- Flash Messages -->
      <Flash />

      <!-- Page Content -->
      <main class="flex-1 p-4 md:p-6">
        <slot />
      </main>

      <!-- Footer -->
      <footer class="bg-white border-t border-gray-200 px-6 py-4 text-center text-sm text-gray-500">
        © {{ new Date().getFullYear() }} InsureVerifyAI. All rights reserved.
      </footer>
    </div>
  </div>
</template>
