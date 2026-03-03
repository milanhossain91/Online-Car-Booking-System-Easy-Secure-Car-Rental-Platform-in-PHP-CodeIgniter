<script setup lang="ts">
import { Link, usePage, router } from '@inertiajs/vue3';
import { onMounted, onBeforeUnmount, ref, computed } from 'vue'
import type { BreadcrumbItemType } from '@/types';
import Flash from '@/components/Flash.vue';
import ChatWidget from '@/components/chat/ChatWidget.vue';

interface Props {
  breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
  breadcrumbs: () => [],
});

// Show bottom border only when header is in "stuck" state (page scrolled)
const stuck = ref(false)
const sentinel = ref<HTMLElement | null>(null)
const menuOpen = ref(false)
const mobileNavOpen = ref(false)
const mobileAccountOpen = ref(false)
const notificationOpen = ref(false)
const mobileSubMenuOpen = ref<Set<number>>(new Set())
const mobileSubMenuL2Open = ref<Set<string>>(new Set()) // Tracks L2 submenus by "parentIdx-childIdx" key
const notifications = ref<any[]>([])
const unreadCount = ref(0)

function toggleMobileSubmenu(idx: number) {
  const s = new Set(mobileSubMenuOpen.value)
  if (s.has(idx)) s.delete(idx)
  else s.add(idx)
  mobileSubMenuOpen.value = s
}

function toggleMobileSubmenuL2(parentIdx: number, childIdx: number) {
  const key = `${parentIdx}-${childIdx}`
  const s = new Set(mobileSubMenuL2Open.value)
  if (s.has(key)) s.delete(key)
  else s.add(key)
  mobileSubMenuL2Open.value = s
}

const page = usePage()
const authUser = computed(() => (page.props as any)?.auth?.user)
const isAdmin = computed(() => (page.props as any)?.auth?.is_admin)
const isAffiliate = computed(() => (page.props as any)?.auth?.is_affiliate)
const isImpersonating = computed(() => (page.props as any)?.auth?.is_impersonating)
// Settings shared via Inertia from config('settings')
const settings = computed(() => (page.props as any)?.settings ?? {})
const copyrightText = computed(() => settings.value?.copyright || `© ${new Date().getFullYear()} InsureVerifyAI. All rights reserved.`)

// Menus shared via Inertia: { primary: MenuItem[], footer: MenuItem[], secondary: MenuItem[] }
const menus = computed(() => (page.props as any)?.menus ?? { primary: [], footer: [], secondary: [] })

function isExternal(url?: string): boolean {
  if (!url) return false
  return /^https?:\/\//i.test(url)
}

function isDivider(item: any): boolean {
  return item.item_model === 'divider'
}

function isHeading(item: any): boolean {
  return item.item_model === 'heading'
}

function onDocumentClick(e: MouseEvent) {
  const target = e.target as HTMLElement
  const menu = document.getElementById('user-menu')
  const trigger = document.getElementById('user-menu-button')
  const notifMenu = document.getElementById('notification-menu')
  const notifTrigger = document.getElementById('notification-button')

  if (menu && trigger && !menu.contains(target) && !trigger.contains(target)) {
    menuOpen.value = false
  }
  if (notifMenu && notifTrigger && !notifMenu.contains(target) && !notifTrigger.contains(target)) {
    notificationOpen.value = false
  }
}

async function fetchNotifications() {
  if (!authUser.value) return
  try {
    const response = await fetch(route('app.notifications.header'))
    const data = await response.json()
    notifications.value = data.notifications
    unreadCount.value = data.unreadCount
  } catch (error) {
    console.error('Failed to fetch notifications:', error)
  }
}

async function markAsRead(notificationId: number) {
  try {
    await fetch(route('app.notifications.mark-read', notificationId), {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      }
    })
    // Update local state
    const notification = notifications.value.find(n => n.id === notificationId)
    if (notification && !notification.read) {
      notification.read = true
      unreadCount.value = Math.max(0, unreadCount.value - 1)
    }
  } catch (error) {
    console.error('Failed to mark notification as read:', error)
  }
}

function handleNotificationClick(notification: any) {
  markAsRead(notification.id)
  if (notification.action_url) {
    router.visit(notification.action_url)
  }
  notificationOpen.value = false
}

function getNotificationIcon(type: string) {
  const icons = {
    announcement: 'fa-bullhorn',
    info: 'fa-circle-info',
    warning: 'fa-triangle-exclamation',
    success: 'fa-circle-check',
    error: 'fa-circle-exclamation',
  }
  return icons[type as keyof typeof icons] || 'fa-bell'
}

function getNotificationColor(type: string) {
  const colors = {
    announcement: 'text-blue-600',
    info: 'text-sky-600',
    warning: 'text-orange-600',
    success: 'text-green-600',
    error: 'text-red-600',
  }
  return colors[type as keyof typeof colors] || 'text-gray-600'
}

let observer: IntersectionObserver | null = null
onMounted(() => {
  if (!sentinel.value) return
  observer = new IntersectionObserver(
    ([entry]) => {
      stuck.value = !entry.isIntersecting
    },
    { rootMargin: '0px 0px 0px 0px', threshold: [0, 1] }
  )
  observer.observe(sentinel.value)
  document.addEventListener('click', onDocumentClick)

  // Fetch notifications if user is logged in
  if (authUser.value) {
    fetchNotifications()
  }
})

onBeforeUnmount(() => {
  observer?.disconnect()
  document.removeEventListener('click', onDocumentClick)
})

// Smooth slide-in transitions for mobile menu
function mobileMenuEnter(el: Element) {
  const e = el as HTMLElement
  e.style.transform = 'translateX(100%)'
  e.style.opacity = '0'
  requestAnimationFrame(() => {
    e.style.transition = 'transform 350ms cubic-bezier(0.4, 0, 0.2, 1), opacity 350ms ease'
    e.style.transform = 'translateX(0)'
    e.style.opacity = '1'
  })
}

function mobileMenuAfterEnter(el: Element) {
  const e = el as HTMLElement
  e.style.transform = ''
  e.style.opacity = ''
  e.style.transition = ''
}

function mobileMenuLeave(el: Element) {
  const e = el as HTMLElement
  e.style.transform = 'translateX(0)'
  e.style.opacity = '1'
  requestAnimationFrame(() => {
    e.style.transition = 'transform 300ms cubic-bezier(0.4, 0, 0.2, 1), opacity 300ms ease'
    e.style.transform = 'translateX(100%)'
    e.style.opacity = '0'
  })
}

function mobileMenuAfterLeave(el: Element) {
  const e = el as HTMLElement
  e.style.transform = ''
  e.style.opacity = ''
  e.style.transition = ''
}

// Smooth expand/collapse transitions for other mobile panels (account, notifications)
function panelEnter(el: Element) {
  const e = el as HTMLElement
  e.style.height = '0px'
  e.style.opacity = '0'
  e.style.overflow = 'hidden'
  // measure target height
  const target = e.scrollHeight
  // start transition
  requestAnimationFrame(() => {
    e.style.transition = 'height 220ms ease, opacity 220ms ease'
    e.style.height = target + 'px'
    e.style.opacity = '1'
  })
}

function panelAfterEnter(el: Element) {
  const e = el as HTMLElement
  e.style.height = ''
  e.style.opacity = ''
  e.style.transition = ''
  e.style.overflow = ''
}

function panelLeave(el: Element) {
  const e = el as HTMLElement
  e.style.overflow = 'hidden'
  e.style.height = e.scrollHeight + 'px'
  e.style.opacity = '1'
  requestAnimationFrame(() => {
    e.style.transition = 'height 180ms ease, opacity 180ms ease'
    e.style.height = '0px'
    e.style.opacity = '0'
  })
}

function panelAfterLeave(el: Element) {
  const e = el as HTMLElement
  e.style.height = ''
  e.style.opacity = ''
  e.style.transition = ''
  e.style.overflow = ''
}
</script>

<template>
  <div class="min-h-screen flex flex-col bg-background text-foreground">
    <!-- Sentinel used to detect when header becomes sticky -->
    <div ref="sentinel" class="h-0"></div>
    <!-- Header -->
    <header
      :class="['sticky top-0 z-50 px-3 md:px-12 bg-black text-gray-200 border-b', stuck ? 'border-sky-600' : 'border-transparent']">
      <div class="container mx-auto h-16 flex justify-between">
        <!-- Left: Logo -->
        <div class="flex items-center">
          <Link :href="route('home')" class="inline-flex items-center gap-2">
            <img :src="settings.logo || '/images/insureverify-ai-logo.png'" alt="InsureVerifyAI"
              class="h-10 w-auto object-contain" />
          </Link>
        </div>

        <!-- Center: Main Nav -->
        <nav class="hidden sm:flex items-center justify-center gap-6 text-sm">
          <template v-for="(item, idx) in menus.primary" :key="idx">
            <!-- Divider (Level 1) -->
            <span v-if="isDivider(item)" 
              class="inline-block h-4 border-l" 
              :style="{ 
                borderWidth: (item.width || 1) + 'px', 
                borderColor: item.divider_color || '#6b7280',
                marginTop: (item.gap_top || 0) + 'px',
                marginBottom: (item.gap_bottom || 0) + 'px'
              }"></span>
            <!-- Heading (Level 1) -->
            <span v-else-if="isHeading(item)" 
              class="font-semibold px-2 py-1 rounded select-none"
              :style="{ 
                color: item.text_color || '#e5e7eb',
                backgroundColor: item.bg_color === 'transparent' ? 'transparent' : (item.bg_color || 'transparent'),
                fontSize: (item.font_size || 14) + 'px'
              }">{{ item.name }}</span>
            <!-- Item with children - dropdown (Level 1) -->
            <div v-else-if="item.children && item.children.length" class="relative group/l1">
              <button type="button"
                class="inline-flex items-center gap-1 text-gray-300 hover:text-sky-500 transition-colors">
                {{ item.name }}
                <i class="fa fa-chevron-down text-[10px] transition-transform group-hover/l1:rotate-180"></i>
              </button>
              <!-- Level 2 Dropdown panel -->
              <div
                class="absolute left-1/2 -translate-x-1/2 top-full pt-2 opacity-0 invisible group-hover/l1:opacity-100 group-hover/l1:visible transition-all duration-200 z-50">
                 <div class="bg-gray-900 border border-gray-700 rounded-lg shadow-xl py-2 min-w-[250px]">
                  <template v-for="(child, cidx) in item.children" :key="cidx">
                    <!-- Divider (Level 2) -->
                    <div v-if="isDivider(child)" 
                      class="border-t mx-2"
                      :style="{ 
                        borderTopWidth: (child.width || 1) + 'px', 
                        borderColor: child.divider_color || '#374151',
                        marginTop: (child.gap_top || 8) + 'px',
                        marginBottom: (child.gap_bottom || 8) + 'px'
                      }"></div>
                    <!-- Heading (Level 2) -->
                    <div v-else-if="isHeading(child)" 
                      class="px-4 py-2 font-semibold select-none"
                      :style="{ 
                        color: child.text_color || '#9ca3af',
                        backgroundColor: child.bg_color === 'transparent' ? 'transparent' : (child.bg_color || 'transparent'),
                        fontSize: (child.font_size || 12) + 'px'
                      }">{{ child.name }}</div>
                    <!-- Level 2 item with children - flyout -->
                    <div v-else-if="child.children && child.children.length" class="relative group/l2">
                      <button type="button"
                        class="w-full flex items-center justify-between px-4 py-2 text-gray-300 hover:text-white hover:bg-white/10 transition-colors">
                        <span>
                          <i v-if="child.icon" :class="child.icon" class="mr-2 text-sky-500"></i>
                          {{ child.name }}
                        </span>
                        <i class="fa fa-chevron-right text-[10px] text-gray-500"></i>
                      </button>
                      <!-- Level 3 Flyout panel -->
                      <div
                        class="absolute left-full top-0 pl-2 opacity-0 invisible group-hover/l2:opacity-100 group-hover/l2:visible transition-all duration-200">
                        <div class="bg-gray-800 border border-gray-600 rounded-lg shadow-xl py-2 min-w-[180px]">
                          <template v-for="(subChild, scidx) in child.children" :key="scidx">
                            <!-- Divider (Level 3) -->
                            <div v-if="isDivider(subChild)" 
                              class="border-t mx-2"
                              :style="{ 
                                borderWidth: (subChild.width || 1) + 'px', 
                                borderColor: subChild.divider_color || '#4b5563',
                                marginTop: (subChild.gap_top || 6) + 'px',
                                marginBottom: (subChild.gap_bottom || 6) + 'px'
                              }"></div>
                            <!-- Heading (Level 3) -->
                            <div v-else-if="isHeading(subChild)" 
                              class="px-4 py-1 text-xs font-semibold uppercase select-none"
                              :style="{ 
                                color: subChild.text_color || '#9ca3af',
                                backgroundColor: subChild.bg_color === 'transparent' ? 'transparent' : (subChild.bg_color || 'transparent'),
                                fontSize: (subChild.font_size || 11) + 'px'
                              }">{{ subChild.name }}</div>
                            <a v-else-if="isExternal(subChild.url)" :href="subChild.url" target="_blank"
                              rel="noopener noreferrer"
                              class="block px-4 py-2 text-gray-300 hover:text-white hover:bg-white/10 transition-colors">
                              <i v-if="subChild.icon" :class="subChild.icon" class="mr-2 text-purple-400"></i>
                              {{ subChild.name }}
                            </a>
                            <Link v-else :href="subChild.url || '#'"
                              class="block px-4 py-2 text-gray-300 hover:text-white hover:bg-white/10 transition-colors">
                              <i v-if="subChild.icon" :class="subChild.icon" class="mr-2 text-purple-400"></i>
                              {{ subChild.name }}
                            </Link>
                          </template>
                        </div>
                      </div>
                    </div>
                    <!-- Level 2 item without children -->
                    <a v-else-if="isExternal(child.url)" :href="child.url" target="_blank" rel="noopener noreferrer"
                      class="block px-4 py-2 text-gray-300 hover:text-white hover:bg-white/10 transition-colors">
                      <i v-if="child.icon" :class="child.icon" class="mr-2 text-sky-500"></i>
                      {{ child.name }}
                    </a>
                    <Link v-else :href="child.url || '#'"
                      class="block px-4 py-2 text-gray-300 hover:text-white hover:bg-white/10 transition-colors">
                      <i v-if="child.icon" :class="child.icon" class="mr-2 text-sky-500"></i>
                      {{ child.name }}
                    </Link>
                  </template>
                </div>
              </div>
            </div>
            <!-- Simple item without children -->
            <a v-else-if="isExternal(item.url)" :href="item.url" target="_blank" rel="noopener noreferrer"
              class="text-gray-300 hover:text-sky-500 transition-colors">{{ item.name }}</a>
            <Link v-else :href="item.url || '#'" class="text-gray-300 hover:text-sky-500 transition-colors">{{ item.name
              }}</Link>
          </template>
        </nav>

        <!-- Right: Auth Links / User Dropdown -->
        <div class="hidden sm:flex items-center justify-end gap-3 text-sm relative">
          <template v-if="authUser">
            <!-- Notification Bell -->
            <div class="relative">
              <button id="notification-button" type="button" @click="notificationOpen = !notificationOpen"
                class="relative inline-flex items-center justify-center rounded-md p-2 text-gray-300 hover:text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-sky-500"
                aria-label="Notifications">
                <i class="fa-regular fa-bell text-xl"></i>
                <span v-if="unreadCount > 0"
                  class="absolute top-0 right-0 inline-flex items-center justify-center w-5 h-5 text-xs font-bold text-white bg-red-600 rounded-full">
                  {{ unreadCount > 9 ? '9+' : unreadCount }}
                </span>
              </button>

              <!-- Notification Dropdown -->
              <div v-show="notificationOpen" id="notification-menu"
                class="absolute right-0 top-12 w-96 bg-white text-gray-700 rounded-md shadow-lg border border-gray-200 z-50 max-h-[500px] overflow-hidden flex flex-col">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                  <h3 class="font-semibold text-gray-900">Notifications</h3>
                  <Link :href="route('app.notifications')" class="text-xs text-primary hover:underline">
                    View All
                  </Link>
                </div>

                <div class="overflow-y-auto flex-1">
                  <template v-if="notifications.length > 0">
                    <button v-for="notification in notifications" :key="notification.id"
                      @click="handleNotificationClick(notification)" :class="[
                        'w-full text-left px-4 py-3 border-b border-gray-100 hover:bg-gray-50 transition',
                        !notification.read ? 'bg-blue-50' : ''
                      ]">
                      <div class="flex items-start gap-3">
                        <div :class="['flex-shrink-0 mt-0.5', getNotificationColor(notification.type)]">
                          <i :class="['fa-solid', getNotificationIcon(notification.type)]"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                          <p class="text-sm font-medium text-gray-900 truncate">{{ notification.title }}</p>
                          <p class="text-xs text-gray-600 mt-0.5 line-clamp-2">{{ notification.message }}</p>
                          <p class="text-xs text-gray-400 mt-1">{{ notification.date }}</p>
                        </div>
                        <div v-if="!notification.read" class="flex-shrink-0">
                          <span class="w-2 h-2 bg-blue-600 rounded-full inline-block"></span>
                        </div>
                      </div>
                    </button>
                  </template>
                  <div v-else class="px-4 py-8 text-center text-sm text-gray-500">
                    <i class="fa-regular fa-bell-slash text-3xl text-gray-300 mb-2"></i>
                    <p>No notifications</p>
                  </div>
                </div>

                <div v-if="notifications.length > 0" class="px-4 py-2 border-t border-gray-200 bg-gray-50">
                  <Link :href="route('app.notifications')"
                    class="text-xs text-center text-primary hover:underline block">
                    View all notifications
                  </Link>
                </div>
              </div>
            </div>

            <button id="user-menu-button" type="button" @click="menuOpen = !menuOpen"
              class="inline-flex items-center gap-2 px-3 py-2 rounded hover:bg-white/10 focus:outline-none">
              <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/20 text-white">
                <i class="fa-regular fa-user"></i>
              </span>
              <span class="hidden md:inline text-gray-200">{{ authUser.name ?? (authUser.first_name + ' ' +
                authUser.last_name)
                }}</span>
              <i class="fa-solid fa-chevron-down text-gray-400 text-xs"></i>
            </button>
            <div id="user-menu" v-show="menuOpen"
              class="absolute right-0 top-12 w-48 bg-white text-gray-700 rounded-md shadow border border-gray-200 py-1 z-50">
              <Link :href="isAdmin ? route('admin.dashboard') : route('app.dashboard')"
                class="flex items-center gap-2 px-3 py-2 hover:bg-gray-50">
                <i class="fa-solid fa-house w-4 text-gray-500"></i>
                <span>Dashboard</span>
              </Link>
              <template v-if="!isAdmin">
                <Link :href="route('profile.edit')" class="flex items-center gap-2 px-3 py-2 hover:bg-gray-50">
                  <i class="fa-regular fa-id-card w-4 text-gray-500"></i>
                  <span>Profile</span>
                </Link>
                <Link :href="route('appearance')" class="flex items-center gap-2 px-3 py-2 hover:bg-gray-50">
                  <i class="fa-solid fa-gear w-4 text-gray-500"></i>
                  <span>Settings</span>
                </Link>
                <Link v-if="isAffiliate" href="/affiliate/dashboard" class="flex items-center gap-2 px-3 py-2 hover:bg-gray-50">
                  <i class="fa-solid fa-handshake w-4 text-sky-500"></i>
                  <span>Affiliate Dashboard</span>
                </Link>
              </template>
              <Link v-if="isImpersonating" :href="route('leave-impersonation')" method="post" as="button"
                class="w-full text-left flex items-center gap-2 px-3 py-2 hover:bg-gray-50 bg-orange-50 border-t border-orange-200">
                <i class="fa-solid fa-arrow-right-from-bracket w-4 text-orange-600"></i>
                <span class="text-orange-600 font-medium">Back to Admin</span>
              </Link>
              <Link :href="route('logout')" method="post" as="button"
                class="w-full text-left flex items-center gap-2 px-3 py-2 hover:bg-gray-50">
                <i class="fa-solid fa-arrow-right-from-bracket w-4 text-gray-500"></i>
                <span>Logout</span>
              </Link>
            </div>
          </template>
          <template v-else>
            <Link :href="route('login')" class="text-gray-300 hover:text-sky-500">Login</Link>
            <Link :href="route('signup')" class="btn-primary px-4 py-2 rounded">Sign Up</Link>
          </template>
        </div>

        <!-- Mobile: Hamburger + Notification + Account -->
        <div class="sm:hidden flex items-center">
          <button type="button"
            class="inline-flex items-center justify-center rounded-md p-2 text-gray-300 hover:text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-sky-500"
            aria-label="Open main menu" @click="mobileNavOpen = !mobileNavOpen">
            <svg v-if="!mobileNavOpen" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
            <svg v-else class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>

          <button v-if="authUser" type="button" @click="notificationOpen = !notificationOpen"
            class="relative inline-flex items-center justify-center rounded-md text-gray-300 hover:text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-sky-500"
            aria-label="Notifications">
            <i class="fa-regular fa-bell text-xl"></i>
            <span v-if="unreadCount > 0"
              class="absolute top-0 right-0 inline-flex items-center justify-center w-5 h-5 text-xs font-bold text-white bg-red-600 rounded-full">
              {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
          </button>

          <button type="button"
            class="inline-flex items-center justify-center rounded-md text-gray-300 hover:text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-sky-500"
            aria-label="Open account menu" @click="mobileAccountOpen = !mobileAccountOpen">

            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/20 text-white">
              <i class="fa-regular fa-user"></i>
            </span>
          </button>
        </div>
      </div>


    </header>

    <div v-if="breadcrumbs && breadcrumbs.length" class="border-t border-gray-100 bg-gray-50">
      <div
        class="container mx-auto py-2 text-sm text-gray-600 flex items-center gap-2 overflow-x-auto whitespace-nowrap">
        <template v-for="(bc, idx) in breadcrumbs" :key="idx">
          <Link v-if="bc.href" :href="bc.href" class="hover:text-primary">{{ bc.title }}</Link>
          <span v-else>{{ bc.title }}</span>
          <span v-if="idx < breadcrumbs.length - 1" class="text-gray-400">/</span>
        </template>
      </div>
    </div>

    <!-- Mobile Menu Backdrop -->
    <Transition enter-active-class="transition-opacity duration-300 ease-out" enter-from-class="opacity-0"
      enter-to-class="opacity-100" leave-active-class="transition-opacity duration-250 ease-in"
      leave-from-class="opacity-100" leave-to-class="opacity-0">
      <div v-show="mobileNavOpen" class="sm:hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-40"
        @click="mobileNavOpen = false"></div>
    </Transition>

    <!-- Mobile: Full-Screen Sliding Nav Panel -->
    <Transition :css="false" @enter="mobileMenuEnter" @after-enter="mobileMenuAfterEnter" @leave="mobileMenuLeave"
      @after-leave="mobileMenuAfterLeave">
      <div v-show="mobileNavOpen"
        class="sm:hidden fixed top-0 right-0 bottom-0 w-full max-w-sm z-50 bg-gradient-to-br from-gray-900 via-gray-900 to-black text-gray-200 shadow-2xl overflow-hidden flex flex-col">
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-5 border-b border-white/10 bg-black/30 backdrop-blur-sm">
          <h2 class="text-lg font-semibold text-white flex items-center gap-2">
            <i class="fa fa-bars text-sky-500"></i>
            Menu
          </h2>
          <button type="button" @click="mobileNavOpen = false"
            class="inline-flex items-center justify-center w-10 h-10 rounded-full text-gray-300 hover:text-white hover:bg-white/10 transition-all duration-200"
            aria-label="Close menu">
            <i class="fa fa-times text-xl"></i>
          </button>
        </div>

        <!-- Scrollable Navigation Content -->
        <nav class="flex-1 overflow-y-auto px-4 py-6">
          <ul class="space-y-2">
            <template v-for="(item, idx) in menus.primary" :key="idx">
              <!-- Mobile Level 1: Divider -->
              <li v-if="isDivider(item)">
                <div 
                  class="border-t mx-2"
                  :style="{ 
                    borderWidth: (item.width || 1) + 'px', 
                    borderColor: item.divider_color || '#374151',
                    marginTop: (item.gap_top || 12) + 'px',
                    marginBottom: (item.gap_bottom || 12) + 'px'
                  }"></div>
              </li>
              <!-- Mobile Level 1: Heading -->
              <li v-else-if="isHeading(item)">
                <div 
                  class="px-5 py-3 font-bold uppercase tracking-wide select-none"
                  :style="{ 
                    color: item.text_color || '#9ca3af',
                    backgroundColor: item.bg_color === 'transparent' ? 'transparent' : (item.bg_color || 'transparent'),
                    fontSize: (item.font_size || 12) + 'px'
                  }">{{ item.name }}</div>
              </li>
              <!-- Level 1: Item with children -->
              <li v-else-if="item.children && item.children.length">
                <button type="button" @click="toggleMobileSubmenu(idx)"
                  class="w-full flex items-center justify-between px-5 py-4 rounded-2xl bg-gradient-to-r from-white/5 to-white/10 hover:from-white/10 hover:to-white/15 active:scale-[0.98] transition-all duration-200 shadow-lg">
                  <span class="flex items-center gap-3">
                    <i v-if="item.icon" :class="item.icon" class="text-sky-400 w-5 text-lg"></i>
                    <span class="font-semibold text-white">{{ item.name }}</span>
                  </span>
                  <span class="flex items-center gap-2">
                    <span class="text-xs text-gray-300 bg-sky-500/30 px-2.5 py-1 rounded-full font-medium hidden">{{
                      item.children.length }}</span>
                    <i class="fa fa-chevron-down text-sm text-gray-400 transition-transform duration-300"
                      :class="mobileSubMenuOpen.has(idx) ? 'rotate-180' : ''"></i>
                  </span>
                </button>

                <!-- Level 2 submenu with smooth expand -->
                <Transition enter-active-class="transition-all duration-300 ease-out"
                  enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0"
                  leave-active-class="transition-all duration-200 ease-in" leave-from-class="opacity-100 translate-y-0"
                  leave-to-class="opacity-0 -translate-y-2">
                  <ul v-show="mobileSubMenuOpen.has(idx)"
                    class="mt-3 ml-4 pl-5 border-l-2 border-sky-500/50 space-y-1.5">
                    <template v-for="(child, cidx) in item.children" :key="cidx">
                      <!-- Mobile Level 2: Divider -->
                      <li v-if="isDivider(child)">
                        <div 
                          class="border-t mx-2"
                          :style="{ 
                            borderWidth: (child.width || 1) + 'px', 
                            borderColor: child.divider_color || '#4b5563',
                            marginTop: (child.gap_top || 8) + 'px',
                            marginBottom: (child.gap_bottom || 8) + 'px'
                          }"></div>
                      </li>
                      <!-- Mobile Level 2: Heading -->
                      <li v-else-if="isHeading(child)">
                        <div 
                          class="px-4 py-2 text-xs font-bold uppercase tracking-wide select-none"
                          :style="{ 
                            color: child.text_color || '#6b7280',
                            backgroundColor: child.bg_color === 'transparent' ? 'transparent' : (child.bg_color || 'transparent'),
                            fontSize: (child.font_size || 11) + 'px'
                          }">{{ child.name }}</div>
                      </li>
                      <!-- Level 2 item with children -->
                      <li v-else-if="child.children && child.children.length">
                        <button type="button" @click="toggleMobileSubmenuL2(idx, cidx)"
                          class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-white/5 active:bg-white/10 transition-all duration-150">
                          <span class="flex items-center gap-3">
                            <span class="w-2 h-2 rounded-full bg-sky-400 shadow-lg shadow-sky-400/50"></span>
                            <span class="text-gray-200 font-medium">{{ child.name }}</span>
                          </span>
                          <span class="flex items-center gap-2">
                            <span class="text-xs text-gray-400 bg-white/10 px-2 py-0.5 rounded-full hidden">{{
                              child.children.length }}</span>
                            <i class="fa fa-chevron-down text-xs text-gray-500 transition-transform duration-300"
                              :class="mobileSubMenuL2Open.has(`${idx}-${cidx}`) ? 'rotate-180' : ''"></i>
                          </span>
                        </button>

                        <!-- Level 3 submenu -->
                        <Transition enter-active-class="transition-all duration-250 ease-out"
                          enter-from-class="opacity-0" enter-to-class="opacity-100"
                          leave-active-class="transition-all duration-150 ease-in" leave-from-class="opacity-100"
                          leave-to-class="opacity-0">
                          <ul v-show="mobileSubMenuL2Open.has(`${idx}-${cidx}`)"
                            class="mt-2 ml-6 pl-4 border-l-2 border-purple-500/40 space-y-1">
                            <template v-for="(subChild, scidx) in child.children" :key="scidx">
                              <!-- Mobile Level 3: Divider -->
                              <li v-if="isDivider(subChild)">
                                <div 
                                  class="border-t mx-2"
                                  :style="{ 
                                    borderWidth: (subChild.width || 1) + 'px', 
                                    borderColor: subChild.divider_color || '#6b7280',
                                    marginTop: (subChild.gap_top || 6) + 'px',
                                    marginBottom: (subChild.gap_bottom || 6) + 'px'
                                  }"></div>
                              </li>
                              <!-- Mobile Level 3: Heading -->
                              <li v-else-if="isHeading(subChild)">
                                <div 
                                  class="px-4 py-1 text-xs font-semibold uppercase select-none"
                                  :style="{ 
                                    color: subChild.text_color || '#6b7280',
                                    backgroundColor: subChild.bg_color === 'transparent' ? 'transparent' : (subChild.bg_color || 'transparent'),
                                    fontSize: (subChild.font_size || 10) + 'px'
                                  }">{{ subChild.name }}</div>
                              </li>
                              <!-- Level 3 regular items -->
                              <li v-else>
                                <a v-if="isExternal(subChild.url)" :href="subChild.url" target="_blank"
                                  rel="noopener noreferrer"
                                  class="flex items-center gap-3 px-4 py-2.5 rounded-lg hover:bg-white/5 active:bg-white/10 transition-colors group">
                                  <span
                                    class="w-1.5 h-1.5 rounded-full bg-purple-400 shadow-sm shadow-purple-400/50"></span>
                                  <span class="text-gray-300 text-sm group-hover:text-white transition-colors">{{
                                    subChild.name }}</span>
                                  <i
                                    class="fa fa-external-link text-xs text-gray-600 ml-auto group-hover:text-gray-400 transition-colors"></i>
                                </a>
                                <Link v-else :href="subChild.url || '#'" @click="mobileNavOpen = false"
                                  class="flex items-center gap-3 px-4 py-2.5 rounded-lg hover:bg-white/5 active:bg-white/10 transition-colors group">
                                  <span
                                    class="w-1.5 h-1.5 rounded-full bg-purple-400 shadow-sm shadow-purple-400/50"></span>
                                  <span class="text-gray-300 text-sm group-hover:text-white transition-colors">{{
                                    subChild.name }}</span>
                                </Link>
                              </li>
                            </template>
                          </ul>
                        </Transition>
                      </li>

                      <!-- Level 2 item without children -->
                      <li v-else>
                        <a v-if="isExternal(child.url)" :href="child.url" target="_blank" rel="noopener noreferrer"
                          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/5 active:bg-white/10 transition-colors group">
                          <span class="w-2 h-2 rounded-full bg-sky-400 shadow-lg shadow-sky-400/50"></span>
                          <span class="text-gray-200 group-hover:text-white transition-colors">{{ child.name }}</span>
                          <i
                            class="fa fa-external-link text-xs text-gray-600 ml-auto group-hover:text-gray-400 transition-colors"></i>
                        </a>
                        <Link v-else :href="child.url || '#'" @click="mobileNavOpen = false"
                          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/5 active:bg-white/10 transition-colors group">
                          <span class="w-2 h-2 rounded-full bg-sky-400 shadow-lg shadow-sky-400/50"></span>
                          <span class="text-gray-200 group-hover:text-white transition-colors">{{ child.name }}</span>
                        </Link>
                      </li>
                    </template>
                  </ul>
                </Transition>
              </li>

              <!-- Level 1: Simple item without children -->
              <li v-else>
                <a v-if="isExternal(item.url)" :href="item.url" target="_blank" rel="noopener noreferrer"
                  class="flex items-center gap-3 px-5 py-4 rounded-2xl bg-gradient-to-r from-white/5 to-white/10 hover:from-white/10 hover:to-white/15 active:scale-[0.98] transition-all duration-200 shadow-lg group">
                  <i v-if="item.icon" :class="item.icon" class="text-sky-400 w-5 text-lg"></i>
                  <span class="font-semibold text-white">{{ item.name }}</span>
                  <i
                    class="fa fa-external-link text-xs text-gray-500 ml-auto group-hover:text-gray-400 transition-colors"></i>
                </a>
                <Link v-else :href="item.url || '#'" @click="mobileNavOpen = false"
                  class="flex items-center gap-3 px-5 py-4 rounded-2xl bg-gradient-to-r from-white/5 to-white/10 hover:from-white/10 hover:to-white/15 active:scale-[0.98] transition-all duration-200 shadow-lg">
                  <i v-if="item.icon" :class="item.icon" class="text-sky-400 w-5 text-lg"></i>
                  <span class="font-semibold text-white">{{ item.name }}</span>
                </Link>
              </li>
            </template>
          </ul>
        </nav>

        <!-- Footer with branding -->
        <div class="px-6 py-4 border-t border-white/10 bg-black/30 backdrop-blur-sm">
          <p class="text-xs text-gray-400 text-center">InsureVerifyAI © {{ new Date().getFullYear() }}</p>
        </div>
      </div>
    </Transition>

    <!-- Mobile: Collapsible Account (Overlay) -->
    <Transition :css="false" @enter="panelEnter" @after-enter="panelAfterEnter" @leave="panelLeave"
      @after-leave="panelAfterLeave">
      <div v-show="mobileAccountOpen"
        class="sm:hidden fixed top-16 left-0 right-0 z-40 border-t border-white/10 bg-black/95 text-gray-200 shadow-lg">
        <div class="px-4 py-3 space-y-2 text-sm">
          <template v-if="authUser">
            <div class="grid grid-cols-1 gap-2 text-right">
              <Link :href="isAdmin ? route('admin.dashboard') : route('app.dashboard')"
                class="block px-3 py-2 rounded hover:bg-white/10">
                <span class="flex items-center justify-end gap-2"><span>Dashboard</span><i
                    class="fa-solid fa-gauge w-4"></i></span>
              </Link>
              <template v-if="!isAdmin">
                <Link :href="route('profile.edit')" class="block px-3 py-2 rounded hover:bg-white/10">
                  <span class="flex items-center justify-end gap-2"><span>Profile</span><i
                      class="fa-regular fa-id-card w-4"></i></span>
                </Link>
                <Link :href="route('appearance')" class="block px-3 py-2 rounded hover:bg-white/10">
                  <span class="flex items-center justify-end gap-2"><span>Settings</span><i
                      class="fa-solid fa-gear w-4"></i></span>
                </Link>
              </template>
              <Link v-if="isImpersonating" :href="route('leave-impersonation')" method="post" as="button"
                class="block w-full px-3 py-2 rounded bg-orange-600 hover:bg-orange-700 text-right">
                <span class="flex items-center justify-end gap-2 font-medium"><span>Back to Admin</span><i
                    class="fa-solid fa-arrow-right-from-bracket w-4"></i></span>
              </Link>
              <Link :href="route('logout')" method="post" as="button"
                class="block w-full px-3 py-2 rounded hover:bg-white/10 text-right">
                <span class="flex items-center justify-end gap-2"><span>Logout</span><i
                    class="fa-solid fa-arrow-right-from-bracket w-4"></i></span>
              </Link>
            </div>
          </template>
          <template v-else>
            <div class="grid grid-cols-1 gap-2 text-right">
              <Link :href="route('login')" class="block px-3 py-2 rounded hover:bg-white/10">
                <span class="flex items-center justify-end gap-2"><span>Login</span><i
                    class="fa-solid fa-right-to-bracket w-4"></i></span>
              </Link>
              <Link :href="route('signup')" class="block px-3 py-2 rounded hover:bg-white/10">
                <span class="flex items-center justify-end gap-2"><span>Sign Up</span><i
                    class="fa-solid fa-user-plus w-4"></i></span>
              </Link>
            </div>
          </template>
        </div>
      </div>
    </Transition>

    <!-- Mobile/Desktop: Notification Dropdown (Overlay) -->
    <Transition :css="false" @enter="panelEnter" @after-enter="panelAfterEnter" @leave="panelLeave"
      @after-leave="panelAfterLeave">
      <div v-show="notificationOpen"
        class="sm:hidden fixed top-16 left-0 right-0 z-40 border-t border-white/10 bg-white text-gray-700 shadow-lg max-h-[70vh] overflow-hidden flex flex-col">
        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between bg-gray-50">
          <h3 class="font-semibold text-gray-900">Notifications</h3>
          <Link :href="route('app.notifications')" class="text-xs text-primary hover:underline"
            @click="notificationOpen = false">
            View All
          </Link>
        </div>

        <div class="overflow-y-auto flex-1">
          <template v-if="notifications.length > 0">
            <button v-for="notification in notifications" :key="notification.id"
              @click="handleNotificationClick(notification)" :class="[
                'w-full text-left px-4 py-3 border-b border-gray-100 hover:bg-gray-50 transition',
                !notification.read ? 'bg-blue-50' : ''
              ]">
              <div class="flex items-start gap-3">
                <div :class="['flex-shrink-0 mt-0.5', getNotificationColor(notification.type)]">
                  <i :class="['fa-solid', getNotificationIcon(notification.type)]"></i>
                </div>
                <div class="flex-1 min-w-0">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ notification.title }}</p>
                  <p class="text-xs text-gray-600 mt-0.5 line-clamp-2">{{ notification.message }}</p>
                  <p class="text-xs text-gray-400 mt-1">{{ notification.date }}</p>
                </div>
                <div v-if="!notification.read" class="flex-shrink-0">
                  <span class="w-2 h-2 bg-blue-600 rounded-full inline-block"></span>
                </div>
              </div>
            </button>
          </template>
          <div v-else class="px-4 py-8 text-center text-sm text-gray-500">
            <i class="fa-regular fa-bell-slash text-3xl text-gray-300 mb-2"></i>
            <p>No notifications</p>
          </div>
        </div>

        <div v-if="notifications.length > 0" class="px-4 py-2 border-t border-gray-200 bg-gray-50">
          <Link :href="route('app.notifications')" class="text-xs text-center text-primary hover:underline block"
            @click="notificationOpen = false">
            View all notifications
          </Link>
        </div>
      </div>
    </Transition>

    <!-- Flash messages -->
    <Flash />

    <!-- Content -->
    <main class="flex-1">
      <slot />
    </main>

    <!-- Footer -->
    <footer class="bg-black text-white pt-12 sm:pt-16 pb-6 sm:pb-6 px-6 md:px-12">
      <div class="container mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-y-10 gap-x-10">
        <!-- Brand and description -->
        <div class="max-w-xl">
          <Link :href="route('home')" class="text-2xl font-bold text-white inline-block">
            <img src="/images/insureverify-ai-logo.png" alt="InsureVerifyAI Logo" class="object-contain h-10 w-auto" />
          </Link>
          <p class="text-gray-400 mt-4 text-sm leading-6">
            {{ settings.footer_description }}
          </p>
        </div>

        <!-- Quick Links -->
        <div>
          <p class="text-white font-semibold mb-4">Quick Links</p>
          <ul class="space-y-2 text-sm text-gray-400">
            <li v-for="(item, idx) in menus.footer" :key="idx">
              <a v-if="isExternal(item.url)" :href="item.url" target="_blank" rel="noopener noreferrer"
                class="hover:text-sky-500">{{ item.name }}</a>
              <Link v-else :href="item.url || '#'" class="hover:text-sky-500">{{ item.name }}</Link>
            </li>
          </ul>
          <div class="flex flex-wrap gap-3 mt-6">
            <a v-if="settings.social?.facebook"
              class="bg-white/10 hover:bg-sky-600 text-white p-2 rounded-full transition" aria-label="Facebook"
              :href="settings.social.facebook" target="_blank" rel="noopener noreferrer">
              <svg stroke="currentColor" fill="currentColor" viewBox="0 0 320 512" height="16" width="16"
                xmlns="http://www.w3.org/2000/svg">
                <path
                  d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 12.42-50.06 52.24-50.06h40.42V6.26S260.43 0 225.36 0c-73.22 0-121.08 44.38-121.08 124.72v70.62H22.89V288h81.39v224h100.17V288z" />
              </svg>
            </a>
            <a v-if="settings.social?.linkedin"
              class="bg-white/10 hover:bg-sky-600 text-white p-2 rounded-full transition" aria-label="LinkedIn"
              :href="settings.social.linkedin" target="_blank" rel="noopener noreferrer">
              <svg stroke="currentColor" fill="currentColor" viewBox="0 0 448 512" height="16" width="16"
                xmlns="http://www.w3.org/2000/svg">
                <path
                  d="M100.28 448H7.4V148.9h92.88zM53.79 108.1C24.09 108.1 0 83.5 0 53.8a53.79 53.79 0 0 1 107.58 0c0 29.7-24.1 54.3-53.79 54.3zM447.9 448h-92.68V302.4c0-34.7-.7-79.2-48.29-79.2-48.29 0-55.69 37.7-55.69 76.7V448h-92.78V148.9h89.08v40.8h1.3c12.4-23.5 42.69-48.3 87.88-48.3 94 0 111.28 61.9 111.28 142.3V448z" />
              </svg>
            </a>
            <a v-if="settings.social?.twitter"
              class="bg-white/10 hover:bg-sky-600 text-white p-2 rounded-full transition" aria-label="X (Twitter)"
              :href="settings.social.twitter" target="_blank" rel="noopener noreferrer">
              <svg stroke="currentColor" fill="currentColor" viewBox="0 0 512 512" height="16" width="16"
                xmlns="http://www.w3.org/2000/svg">
                <path
                  d="M389.2 48h70.6L305.6 224.2 487 464H345L233.7 318.6 106.5 464H35.8L200.7 275.5 26.8 48H172.4L272.9 180.9 389.2 48zM364.4 421.8h39.1L151.1 88h-42L364.4 421.8z" />
              </svg>
            </a>
            <a v-if="settings.social?.instagram"
              class="bg-white/10 hover:bg-sky-600 text-white p-2 rounded-full transition" aria-label="Instagram"
              :href="settings.social.instagram" target="_blank" rel="noopener noreferrer">
              <svg stroke="currentColor" fill="currentColor" viewBox="0 0 448 512" height="16" width="16"
                xmlns="http://www.w3.org/2000/svg">
                <path
                  d="M224.1 141c-63.6 0-114.9 51.3-114.9 114.9s51.3 114.9 114.9 114.9S339 319.5 339 255.9 287.7 141 224.1 141zm0 189.6c-41.1 0-74.7-33.5-74.7-74.7s33.5-74.7 74.7-74.7 74.7 33.5 74.7 74.7-33.6 74.7-74.7 74.7zm146.4-194.3c0 14.9-12 26.8-26.8 26.8-14.9 0-26.8-12-26.8-26.8s12-26.8 26.8-26.8 26.8 12 26.8 26.8zm76.1 27.2c-1.7-35.9-9.9-67.7-36.2-93.9-26.2-26.2-58-34.4-93.9-36.2-37-2.1-147.9-2.1-184.9 0-35.8 1.7-67.6 9.9-93.9 36.1s-34.4 58-36.2 93.9c-2.1 37-2.1 147.9 0 184.9 1.7 35.9 9.9 67.7 36.2 93.9s58 34.4 93.9 36.2c37 2.1 147.9 2.1 184.9 0 35.9-1.7 67.7-9.9 93.9-36.2 26.2-26.2 34.4-58 36.2-93.9 2.1-37 2.1-147.8 0-184.8zM398.8 388c-7.8 19.6-22.9 34.7-42.6 42.6-29.5 11.7-99.5 9-132.1 9s-102.7 2.6-132.1-9c-19.6-7.8-34.7-22.9-42.6-42.6-11.7-29.5-9-99.5-9-132.1s-2.6-102.7 9-132.1c7.8-19.6 22.9-34.7 42.6-42.6 29.5-11.7 99.5-9 132.1-9s102.7-2.6 132.1 9c19.6 7.8 34.7 22.9 42.6 42.6 11.7 29.5 9 99.5 9 132.1s2.7 102.7-9 132.1z" />
              </svg>
            </a>
            <a v-if="settings.social?.youtube"
              class="bg-white/10 hover:bg-sky-600 text-white p-2 rounded-full transition" aria-label="YouTube"
              :href="settings.social.youtube" target="_blank" rel="noopener noreferrer">
              <svg stroke="currentColor" fill="currentColor" viewBox="0 0 576 512" height="16" width="16"
                xmlns="http://www.w3.org/2000/svg">
                <path
                  d="M549.655 124.083c-6.281-23.65-24.787-42.276-48.284-48.597C458.624 64 288 64 288 64s-170.624 0-213.371 11.486c-23.497 6.322-42.003 24.947-48.284 48.597C16.859 166.916 16 224 16 224s.859 57.084 10.345 99.917c6.281 23.65 24.787 42.276 48.284 48.597C117.376 384 288 384 288 384s170.624 0 213.371-11.486c23.497-6.322 42.003-24.947 48.284-48.597C559.141 281.084 560 224 560 224s-.859-57.084-10.345-99.917zM232 312V136l142 88-142 88z" />
              </svg>
            </a>
          </div>
        </div>

        <!-- Legal -->
        <div>
          <p class="text-white font-semibold mb-4">Legal</p>
          <ul class="space-y-2 text-sm text-gray-400">
            <li v-for="(item, idx) in menus.secondary" :key="idx">
              <a v-if="isExternal(item.url)" :href="item.url" target="_blank" rel="noopener noreferrer"
                class="hover:text-sky-500">{{ item.name }}</a>
              <Link v-else :href="item.url || '#'" class="hover:text-sky-500">{{ item.name }}</Link>
            </li>
          </ul>
        </div>

        <!-- Contact -->
        <div>
          <p class="text-white font-semibold mb-4">Contact Us</p>
          <p v-if="settings.contact_email" class="text-sm text-gray-400 mb-1">Email: {{ settings.contact_email }}</p>
          <p v-if="settings.business_hours" class="text-sm text-gray-400 mb-1">Business Hours: {{
            settings.business_hours }}
          </p>
        </div>
      </div>
      <div class="mt-10 sm:mt-12 border-t border-gray-800 pt-6 text-center text-xs sm:text-sm text-gray-500">{{
        copyrightText }}</div>
    </footer>

    <!-- Chat Widget for authenticated non-admin users -->
    <ChatWidget v-if="authUser && !isAdmin" />
  </div>
</template>