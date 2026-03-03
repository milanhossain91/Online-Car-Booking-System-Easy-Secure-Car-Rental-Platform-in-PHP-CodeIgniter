<template>
  <div class="flex h-[600px] flex-col rounded-lg bg-white shadow-sm">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
      <div class="flex items-center gap-3">
        <div
          class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-purple-600 to-blue-600 text-sm font-semibold text-white"
        >
          {{ userInitials }}
        </div>
        <div>
          <h3 class="font-semibold text-gray-900">{{ conversation.user?.name }}</h3>
          <p class="text-sm text-gray-600">{{ conversation.user?.email }}</p>
        
        </div>
      </div>

      <div class="flex items-center gap-2">
        <!-- Status Badge -->
        <span
          class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium"
          :class="statusClass"
        >
          {{ conversation.status }}
        </span>

        <!-- Close Chat feature disabled - conversations always remain open -->
      </div>
    </div>

    <!-- Messages Area -->
    <div
      ref="messagesContainer"
      class="flex-1 space-y-4 overflow-y-auto bg-gray-50 p-6"
    >
      <div v-if="loading" class="flex items-center justify-center py-8">
        <div
          class="h-8 w-8 animate-spin rounded-full border-4 border-purple-600 border-t-transparent"
        />
      </div>

      <div v-else-if="messages.length === 0" class="py-12 text-center">
        <MessageCircle class="mx-auto h-12 w-12 text-gray-400" />
        <p class="mt-3 text-gray-600">No messages yet</p>
        <p class="text-sm text-gray-500">Start the conversation by sending a message</p>
      </div>

      <TransitionGroup v-else name="message" tag="div" class="space-y-4">
        <div
          v-for="message in messages"
          :key="message.id"
          class="flex"
          :class="isFromAdmin(message) ? 'justify-end' : 'justify-start'"
        >
          <div
            class="flex max-w-[75%] gap-2"
            :class="isFromAdmin(message) ? 'flex-row-reverse' : 'flex-row'"
          >
            <!-- Avatar -->
            <div
              class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white"
              :class="
                isFromAdmin(message)
                  ? 'bg-purple-600'
                  : 'bg-blue-600'
              "
            >
              {{ getMessageInitials(message) }}
            </div>

            <!-- Message Bubble -->
            <div class="flex flex-col gap-1">
              <div
                class="rounded-2xl px-4 py-2 shadow-sm"
                :class="
                  isFromAdmin(message)
                    ? 'rounded-tr-none bg-gradient-to-r from-purple-600 to-blue-600 text-white'
                    : 'rounded-tl-none bg-white text-gray-800'
                "
              >
                <p class="whitespace-pre-wrap break-words text-sm leading-relaxed">
                  {{ message.message || message }}
                </p>
              </div>


              <!-- Timestamp -->
              <div
                class="px-2 text-xs text-gray-500"
                :class="isFromAdmin(message) ? 'text-right' : 'text-left'"
              >
                {{ message?.message ? formatMessageTime(message.created_at) : 'just now' }}
              
          
                  <!-- no time to show now -->
                
              </div>
              
            </div>
          </div>
        </div>
      </TransitionGroup>


      <!-- Typing Indicator -->
      <div v-if="isUserTyping" class="flex items-center gap-2 text-sm text-gray-600">
        <div class="flex gap-1">
          <div class="h-2 w-2 animate-bounce rounded-full bg-gray-400" style="animation-delay: 0ms" />
          <div class="h-2 w-2 animate-bounce rounded-full bg-gray-400" style="animation-delay: 150ms" />
          <div class="h-2 w-2 animate-bounce rounded-full bg-gray-400" style="animation-delay: 300ms" />
        </div>
        <span>{{ conversation.user?.name || 'User' }} is typing...</span>
      </div>
    </div>

    <!-- Input Area -->
    <div class="border-t border-gray-200 bg-white p-4">
      <form @submit.prevent="handleSend" class="flex gap-3">
        <textarea
          v-model="messageInput"
          placeholder="Type your message..."
          rows="1"
          class="flex-1 resize-none rounded-lg border border-gray-300 px-4 py-2 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20"
          :disabled="sending || conversation.status === 'closed'"
          @keydown.enter.exact.prevent="handleSend"
        />
        <button
          type="submit"
          :disabled="!messageInput.trim() || sending || conversation.status === 'closed'"
          class="flex h-auto items-center justify-center self-end rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-2 font-medium text-white transition-all hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-50"
        >
          <Send v-if="!sending" class="h-5 w-5" />
          <div
            v-else
            class="h-5 w-5 animate-spin rounded-full border-2 border-white border-t-transparent"
          />
        </button>
      </form>
      <p v-if="conversation.status === 'closed'" class="mt-2 text-center text-xs text-gray-500">
        This conversation is closed
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, watch, onMounted } from 'vue'
import { MessageCircle, Send } from 'lucide-vue-next'
import type { ChatConversation, ChatMessage } from '@/types/chat'

interface Props {
  conversation: ChatConversation
  messages: ChatMessage[]
  loading?: boolean
  sending?: boolean
  isUserTyping?: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  send: [message: string]
}>()

const messagesContainer = ref<HTMLDivElement | null>(null)
const messageInput = ref('')

// Get current admin user from localStorage
const currentAdmin = computed(() => {
  if (typeof window === 'undefined') return null
  try {
    return JSON.parse(localStorage.getItem('user') || '{}')
  } catch {
    return null
  }
})

const userInitials = computed(() => {
  const name = props.conversation.user?.name || (props.conversation.user as any)?.first_name || 'U'
  return name
    .split(' ')
    .map((n: string) => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2)
})

const statusClass = computed(() => {
  switch (props.conversation.status) {
    case 'active':
      return 'bg-green-100 text-green-700'
    case 'open':
      return 'bg-blue-100 text-blue-700'
    case 'closed':
      return 'bg-gray-100 text-gray-700'
    default:
      return 'bg-gray-100 text-gray-700'
  }
})

const isFromAdmin = (message: ChatMessage) => {
  // Message is from admin if user_id matches current admin's ID
  // or if user_id doesn't match conversation user_id (admin's ID is different)
  const adminId = currentAdmin.value?.id
  return message.user_id === adminId || message.user_id !== props.conversation.user_id
}

const getMessageInitials = (message: ChatMessage) => {
  if (isFromAdmin(message)) {
    // Admin's initials - get from current admin user
    const admin = currentAdmin.value
    const name = admin?.name || (admin as any)?.first_name || 'AD'
    return name
      .split(' ')
      .map((n: string) => n[0])
      .join('')
      .toUpperCase()
      .slice(0, 2)
  } else {
    // Client user's initials - get from message user
    const name = message.user?.name || (message.user as any)?.first_name || props.conversation.user?.name || 'U'
    return name
      .split(' ')
      .map((n: string) => n[0])
      .join('')
      .toUpperCase()
      .slice(0, 2)
  }
}

const formatMessageTime = (dateString: string) => {
  const date = new Date(dateString)
  return date.toLocaleTimeString('en-US', {
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  })
}

// Auto-scroll to bottom
const scrollToBottom = (force = false) => {
  nextTick(() => {
    if (messagesContainer.value) {
      messagesContainer.value.scrollTo({
        top: messagesContainer.value.scrollHeight,
        behavior: force ? 'auto' : 'smooth'
      })
    }
  })
}

const handleSend = () => {
  if (!messageInput.value.trim() || props.sending) return
  emit('send', messageInput.value.trim())
  messageInput.value = ''
}

// Watch for new messages and auto-scroll
watch(() => props.messages, (newMessages, oldMessages) => {
  if (!oldMessages || newMessages.length > oldMessages.length) {
    scrollToBottom()
  }
}, { deep: true })

// Watch for conversation changes and scroll to bottom
watch(() => props.conversation.id, () => {
  nextTick(() => scrollToBottom(true))
})

onMounted(() => {
  scrollToBottom(true)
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
