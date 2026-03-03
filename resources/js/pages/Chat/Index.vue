<template>
  <SiteLayout>
    <Head title="Chat Support" />

    <div class="container mx-auto max-w-7xl px-4 py-8">
      <div class="rounded-lg bg-white p-6 shadow-lg">
        <div class="mb-6">
          <h1 class="text-3xl font-bold text-gray-900">Chat Support</h1>
          <p class="mt-2 text-gray-600">
            Connect with our support team in real-time
          </p>
        </div>

        <!-- Full Page Chat Interface -->
        <div class="flex h-[700px] flex-col rounded-lg border border-gray-200 bg-gray-50">
          <!-- Header -->
          <div
            class="flex items-center justify-between rounded-t-lg bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-4 text-white"
          >
            <div class="flex items-center gap-3">
              <div class="relative">
                <div
                  class="flex h-12 w-12 items-center justify-center rounded-full bg-white/20"
                >
                  <MessageCircle :size="24" />
                </div>
                <div
                  v-if="isAdminOnline"
                  class="absolute bottom-0 right-0 h-4 w-4 rounded-full border-2 border-white bg-green-500"
                />
              </div>
              <div>
                <h2 class="text-lg font-semibold">Support Team</h2>
                <p class="text-sm opacity-90">
                  {{ isAdminOnline ? 'We\'re online' : 'Leave a message' }}
                </p>
              </div>
            </div>
            <div v-if="unreadCount > 0" class="flex items-center gap-2">
              <span
                class="rounded-full bg-red-500 px-3 py-1 text-sm font-semibold"
              >
                {{ unreadCount }} unread
              </span>
            </div>
          </div>

          <!-- Messages Area -->
          <div
            ref="messagesContainer"
            class="flex-1 space-y-4 overflow-y-auto p-6"
          >
            <div v-if="isLoading" class="flex items-center justify-center py-12">
              <div
                class="h-12 w-12 animate-spin rounded-full border-4 border-purple-600 border-t-transparent"
              />
            </div>

            <div v-else-if="messages.length === 0" class="py-12 text-center">
              <MessageCircle :size="64" class="mx-auto mb-4 text-gray-400" />
              <h3 class="text-xl font-semibold text-gray-900">
                Start a conversation
              </h3>
              <p class="mt-2 text-gray-600">Send us a message and we'll respond shortly!</p>
            </div>

            <TransitionGroup v-else name="message" tag="div" class="space-y-4">
              <ChatMessage
                v-for="message in messages"
                :key="message.id"
                :message="message"
              />
            </TransitionGroup>

            <!-- Typing Indicator -->
            <div
              v-if="isTyping"
              class="flex items-center gap-2 text-sm text-gray-600"
            >
              <div class="flex gap-1">
                <div
                  class="h-2 w-2 animate-bounce rounded-full bg-gray-400"
                  style="animation-delay: 0ms"
                />
                <div
                  class="h-2 w-2 animate-bounce rounded-full bg-gray-400"
                  style="animation-delay: 150ms"
                />
                <div
                  class="h-2 w-2 animate-bounce rounded-full bg-gray-400"
                  style="animation-delay: 300ms"
                />
              </div>
              <span>Support team is typing...</span>
            </div>
          </div>

          <!-- Input Area -->
          <div class="border-t border-gray-200 bg-white p-6">
            <form @submit.prevent="handleSendMessage" class="flex gap-3">
              <input
                v-model="messageInput"
                type="text"
                placeholder="Type your message..."
                class="flex-1 rounded-lg border border-gray-300 px-4 py-3 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20"
                :disabled="isSending"
                @input="handleTyping"
              />
              <button
                type="submit"
                :disabled="!messageInput.trim() || isSending"
                class="flex items-center justify-center rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-3 text-white transition-all hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-50"
              >
                <Send v-if="!isSending" :size="20" />
                <div
                  v-else
                  class="h-5 w-5 animate-spin rounded-full border-2 border-white border-t-transparent"
                />
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </SiteLayout>
</template>

<script setup lang="ts">
import { ref, nextTick, watch, onMounted, onUnmounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import { MessageCircle, Send } from 'lucide-vue-next'
import SiteLayout from '@/layouts/SiteLayout.vue'
import ChatMessage from '@/components/chat/ChatMessage.vue'
import { useChat } from '@/composables/useChat'
import { useChatSound, useChatNotifications } from '@/composables/useChat'

interface Props {
  conversation: any
  chatSettings?: any
}

const props = defineProps<Props>()

const messagesContainer = ref<HTMLDivElement | null>(null)
const messageInput = ref('')
let typingTimeout: number | null = null

const {
  conversation,
  messages,
  isLoading,
  isSending,
  unreadCount,
  isAdminOnline,
  isTyping,
  loadMessages,
  sendMessage,
  markAsRead,
  sendTypingIndicator,
} = useChat()

const { play: playSound } = useChatSound()
const { requestPermission, show: showNotification } = useChatNotifications()

const scrollToBottom = () => {
  nextTick(() => {
    if (messagesContainer.value) {
      messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
    }
  })
}

const handleSendMessage = async () => {
  if (!messageInput.value.trim() || isSending.value) return

  try {
    await sendMessage(messageInput.value)
    messageInput.value = ''
    sendTypingIndicator(false)
    scrollToBottom()
  } catch (error) {
    console.error('Failed to send message:', error)
  }
}

const handleTyping = () => {
  sendTypingIndicator(true)

  if (typingTimeout) {
    clearTimeout(typingTimeout)
  }

  typingTimeout = setTimeout(() => {
    sendTypingIndicator(false)
  }, 3000)
}

// Watch for new messages
watch(
  messages,
  (newMessages, oldMessages) => {
    if (!oldMessages || !Array.isArray(oldMessages)) {
      scrollToBottom()
      return
    }

    if (newMessages.length > oldMessages.length) {
      scrollToBottom()
      markAsRead()

      // Play sound and show notification for new messages from admin
      const latestMessage = newMessages[newMessages.length - 1]
      if (latestMessage && latestMessage.user_id !== conversation.value?.user_id) {
        playSound()
        showNotification('New Message from Support', {
          body: latestMessage.message,
        })
      }
    }
  },
)

onMounted(async () => {
  requestPermission()
  // Initial conversation data from server
  if (props.conversation) {
    conversation.value = props.conversation
  }
  await loadMessages()
  scrollToBottom()
  markAsRead()
})

onUnmounted(() => {
  if (typingTimeout) {
    clearTimeout(typingTimeout)
  }
})
</script>

<style scoped>
.message-enter-active {
  transition: all 0.3s ease;
}

.message-enter-from {
  opacity: 0;
  transform: translateY(10px);
}
</style>
