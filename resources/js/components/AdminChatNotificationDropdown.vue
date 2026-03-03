<template>
  <DropdownMenu>
    <DropdownMenuTrigger as-child>
      <Button
        variant="ghost"
        size="icon"
        class="relative h-9 w-9 cursor-pointer"
        :title="`${totalUnread} unread chat message${totalUnread !== 1 ? 's' : ''}`"
      >
        <MessageSquare class="size-5 opacity-80 group-hover:opacity-100" />
        <!-- Unread Badge -->
        <Transition name="scale">
          <span
            v-if="totalUnread > 0"
            class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-xs font-bold text-white ring-2 ring-background animate-pulse"
          >
            {{ totalUnread > 99 ? '99+' : totalUnread }}
          </span>
        </Transition>
      </Button>
    </DropdownMenuTrigger>
    
    <DropdownMenuContent align="end" class="w-80">
      <!-- Header -->
      <div class="flex items-center justify-between border-b px-4 py-3">
        <h3 class="font-semibold">Chat Messages</h3>
        <Link :href="route('admin.chat.index')"
          class="text-xs text-primary hover:underline"
        >
          View All
        </Link>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="flex items-center justify-center py-8">
        <div class="h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" />
      </div>

      <!-- Conversations List -->
      <div v-else-if="conversations.length > 0" class="max-h-96 overflow-y-auto">
        <Link
          v-for="conversation in conversations.slice(0, 5)"
          :key="conversation.id"
          :href="route('admin.chat.index', { conversation: conversation.id })"
          class="flex items-start gap-3 border-b px-4 py-3 transition-colors hover:bg-accent"
          :class="{ 'bg-accent/50': conversation.unread_count_admin > 0 }"
        >
          <!-- Avatar -->
          <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-purple-600 to-blue-600 text-sm font-semibold text-white">
            {{ getUserInitials(conversation.user?.name) }}
          </div>

          <!-- Content -->
          <div class="flex-1 overflow-hidden">
            <div class="flex items-start justify-between gap-2">
              <p class="font-medium text-sm" :class="{ 'font-bold': conversation.unread_count_admin > 0 }">
                {{ conversation.user?.name || 'Unknown User' }}
              </p>
              <span class="text-xs text-muted-foreground whitespace-nowrap">
                {{ formatTime(conversation.last_message_at || undefined) }}
              </span>
            </div>
            
            <p class="text-sm text-muted-foreground truncate mt-1">
              {{ conversation.last_message?.message || 'No messages yet' }}
            </p>

            <!-- Unread Badge -->
            <span
              v-if="conversation.unread_count_admin > 0"
              class="mt-1 inline-flex items-center rounded-full bg-red-500 px-2 py-0.5 text-xs font-semibold text-white"
            >
              {{ conversation.unread_count_admin }} new
            </span>
          </div>
        </Link>
      </div>

      <!-- Empty State -->
      <div v-else class="flex flex-col items-center justify-center py-8 text-center">
        <MessageSquare class="h-12 w-12 text-muted-foreground mb-2" />
        <p class="text-sm text-muted-foreground">No chat messages</p>
      </div>
    </DropdownMenuContent>
  </DropdownMenu>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { MessageSquare } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { route } from 'ziggy-js'
import axios from 'axios'
import type { ChatConversation } from '@/types/chat'

const conversations = ref<ChatConversation[]>([])
const isLoading = ref(false)
// Track subscribed channel IDs to avoid duplicate subscriptions and prevent disconnecting other listeners
const subscribedChannelIds = ref<Set<number>>(new Set())
let soundEnabled = true
let refreshInterval: number | null = null

// Audio for notifications
const playNotificationSound = () => {
  if (!soundEnabled) return
  
  try {
    const audioContext = new AudioContext()
    
    // Resume AudioContext if suspended (browser autoplay policy)
    if (audioContext.state === 'suspended') {
      audioContext.resume().catch(err => {
        console.warn('AudioContext resume failed:', err)
        return
      })
    }
    
    const oscillator = audioContext.createOscillator()
    const gainNode = audioContext.createGain()

    oscillator.connect(gainNode)
    gainNode.connect(audioContext.destination)

    oscillator.type = 'sine'
    oscillator.frequency.setValueAtTime(800, audioContext.currentTime)
    oscillator.frequency.exponentialRampToValueAtTime(600, audioContext.currentTime + 0.1)

    gainNode.gain.setValueAtTime(0, audioContext.currentTime)
    gainNode.gain.linearRampToValueAtTime(0.3, audioContext.currentTime + 0.01)
    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3)

    oscillator.start(audioContext.currentTime)
    oscillator.stop(audioContext.currentTime + 0.3)
  } catch (err: any) {
    // Silently fail - sound is not critical
    console.warn('Notification sound disabled:', err?.message || 'Audio not available')
  }
}

const totalUnread = computed(() => 
  conversations.value.reduce((sum, conv) => sum + conv.unread_count_admin, 0)
)

const loadConversations = async () => {
  isLoading.value = true
  try {
    const response = await axios.get('/admin/chat/conversations', {
      params: { per_page: 10 }
    })
    conversations.value = response.data.data
  } catch (error) {
    console.error('Failed to load chat conversations:', error)
  } finally {
    isLoading.value = false
  }
}

const getUserInitials = (name?: string) => {
  if (!name) return 'U'
  return name
    .split(' ')
    .map((n) => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2)
}

const formatTime = (dateString?: string) => {
  if (!dateString) return ''
  
  const date = new Date(dateString)
  const now = new Date()
  const diffMs = now.getTime() - date.getTime()
  const diffMins = Math.floor(diffMs / 60000)
  
  if (diffMins < 1) return 'Just now'
  if (diffMins < 60) return `${diffMins}m ago`
  if (diffMins < 1440) return `${Math.floor(diffMins / 60)}h ago`
  return date.toLocaleDateString()
}

// Setup WebSocket listeners for NEW conversations only (don't re-subscribe existing)
const setupWebSocketListeners = () => {
  if (!window.Echo) {
    console.warn('Echo not available for admin chat notifications')
    return
  }

  // Only subscribe to conversations we haven't subscribed to yet
  conversations.value.forEach((conversation) => {
    if (subscribedChannelIds.value.has(conversation.id)) {
      // Already subscribed, skip to avoid duplicate listeners
      return
    }
    
    console.log('AdminChatNotification: Subscribing to conversation', conversation.id)
    subscribedChannelIds.value.add(conversation.id)
    
    const channel = window.Echo.private(`chat.conversation.${conversation.id}`)
    
    channel.listen('.message.sent', (event: any) => {
      console.log('Admin notification: New message received', event)
      
      // Find and update conversation
      const convIndex = conversations.value.findIndex(c => c.id === conversation.id)
      if (convIndex !== -1) {
        // Update conversation data
        if (event.conversation) {
          conversations.value[convIndex].unread_count_admin = event.conversation.unread_count_admin
          conversations.value[convIndex].last_message_at = event.conversation.last_message_at
        }
        
        // Move to top
        const [conv] = conversations.value.splice(convIndex, 1)
        conversations.value.unshift(conv)
        
        // Play sound for new message
        playNotificationSound()
      } else {
        // New conversation, reload list
        loadConversations()
        playNotificationSound()
      }
    })
  })
}

// Cleanup WebSocket listeners - ONLY call this on unmount
const cleanupWebSocketListeners = () => {
  if (!window.Echo) return
  
  subscribedChannelIds.value.forEach((conversationId) => {
    console.log('AdminChatNotification: Leaving channel', conversationId)
    window.Echo.leave(`chat.conversation.${conversationId}`)
  })
  subscribedChannelIds.value.clear()
}

onMounted(async () => {
  await loadConversations()
  setupWebSocketListeners()
  
  // Refresh conversations every 30 seconds as fallback
  // NOTE: Do NOT cleanup channels during refresh to avoid disconnecting the chat panel's listeners
  refreshInterval = window.setInterval(async () => {
    await loadConversations()
    // Only setup listeners for NEW conversations, don't cleanup existing ones
    setupWebSocketListeners()
  }, 30000)
})

onUnmounted(() => {
  if (refreshInterval) {
    clearInterval(refreshInterval)
    refreshInterval = null
  }
  cleanupWebSocketListeners()
})
</script>

<style scoped>
.scale-enter-active,
.scale-leave-active {
  transition: all 0.2s ease;
}

.scale-enter-from,
.scale-leave-to {
  opacity: 0;
  transform: scale(0.5);
}
</style>
