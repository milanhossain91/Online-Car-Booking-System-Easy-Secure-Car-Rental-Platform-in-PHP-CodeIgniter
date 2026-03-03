<template>
  <div class="fixed bottom-4 right-4 z-50">
    <!-- Unread Badge - Only show when chat is closed -->
    <Transition name="scale">
      <div
        v-if="!isOpen && unreadCount > 0"
        class="absolute -top-2 -right-2 flex h-6 min-w-6 items-center justify-center rounded-full bg-red-500 px-1.5 text-xs font-bold text-white shadow-lg ring-2 ring-white animate-bounce"
      >
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </div>
    </Transition>

    <!-- Chat Button -->
    <button
      @click="toggleChat"
      class="group relative flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-purple-600 to-blue-600 text-white shadow-lg transition-all hover:scale-110 hover:shadow-xl"
      :class="{ 'ring-4 ring-red-500 ring-opacity-50': !isOpen && unreadCount > 0 }"
      :title="unreadCount > 0 ? `${unreadCount} unread message${unreadCount > 1 ? 's' : ''}` : 'Open chat'"
    >
      <Transition name="fade" mode="out-in">
        <MessageCircle
          v-if="!isOpen"
          :size="24"
          class="transition-transform group-hover:scale-110"
        />
        <X v-else :size="24" />
      </Transition>
    </button>

    <!-- Chat Window -->
    <Transition name="slide-up">
      <ChatWindow v-if="isOpen" @close="toggleChat" />
    </Transition>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { MessageCircle, X } from 'lucide-vue-next'
import ChatWindow from './ChatWindow.vue'
import { useChat, useChatSound } from '@/composables/useChat'

const isOpen = ref(false)
const { conversation, messages, loadMessages } = useChat()
const { play: playSound } = useChatSound()
let pollInterval: number | null = null
let previousUnreadCount = 0

const unreadCount = computed(() => conversation.value?.unread_count_user || 0)

const toggleChat = () => {
  isOpen.value = !isOpen.value
  if (isOpen.value) {
    loadMessages()
    previousUnreadCount = unreadCount.value
  }
}

// Poll for new messages every 30 seconds when widget is closed
const startPolling = () => {
  if (pollInterval) return
  
  pollInterval = window.setInterval(() => {
    if (!isOpen.value) {
      loadMessages()
    }
  }, 30000) // 30 seconds
}

const stopPolling = () => {
  if (pollInterval) {
    clearInterval(pollInterval)
    pollInterval = null
  }
}

// Watch for unread count changes and play sound
watch(unreadCount, (newCount, oldCount) => {
  // Play sound only when chat is closed and unread count increases
  if (!isOpen.value && newCount > oldCount && newCount > previousUnreadCount) {
    playSound()
    console.log('ChatWidget: New message notification sound played')
  }
})

// Watch messages for WebSocket updates
watch(messages, (newMessages, oldMessages) => {
  // Add null checks to prevent errors when messages are undefined
  const newLen = newMessages?.length ?? 0
  const oldLen = oldMessages?.length ?? 0
  
  if (!isOpen.value && newLen > oldLen) {
    playSound()
    console.log('ChatWidget: New message received via WebSocket')
  }
}, { deep: true })

onMounted(() => {
  // Load initial data
  loadMessages()
  previousUnreadCount = unreadCount.value
  // Start polling for new messages
  startPolling()
})

onUnmounted(() => {
  stopPolling()
})
</script>

<style scoped>
.slide-up-enter-active,
.slide-up-leave-active {
  transition: all 0.3s ease;
}

.slide-up-enter-from {
  opacity: 0;
  transform: translateY(20px);
}

.slide-up-leave-to {
  opacity: 0;
  transform: translateY(20px);
}

.scale-enter-active,
.scale-leave-active {
  transition: all 0.2s ease;
}

.scale-enter-from,
.scale-leave-to {
  opacity: 0;
  transform: scale(0.5);
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
