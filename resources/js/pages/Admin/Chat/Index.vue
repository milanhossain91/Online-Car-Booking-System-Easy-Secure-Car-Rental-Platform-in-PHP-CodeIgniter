<template>
  <AppLayout>

    <Head title="Live Chat - Admin" />

    <template v-if="false" #header>
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Live Chat</h1>
          <p class="mt-1 text-sm text-gray-600">
            Manage customer conversations and support requests
          </p>
        </div>
        <div class="flex items-center gap-2">
          <span v-if="totalUnread > 0" class="rounded-full bg-red-500 px-3 py-1 text-sm font-semibold text-white">
            {{ totalUnread }} unread
          </span>
        </div>
      </div>
    </template>

    <div class="py-6">
      <!-- Header with Settings Button -->
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Live Chat</h1>
          <p class="mt-1 text-sm text-gray-600">
            Manage customer conversations and support requests
          </p>
        </div>
        <Link :href="route('admin.settings.chat')"
          class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
          <Settings class="h-4 w-4" />
          Chat Settings
        </Link>
      </div>

      <!-- Statistics Cards -->
      <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg bg-white p-6 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Total Chats</p>
              <p class="mt-2 text-3xl font-bold text-gray-900">
                {{ stats.total }}
              </p>
            </div>
            <div class="rounded-full bg-blue-100 p-3">
              <MessageCircle class="h-6 w-6 text-blue-600" />
            </div>
          </div>
        </div>

        <div class="rounded-lg bg-white p-6 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Unread</p>
              <p class="mt-2 text-3xl font-bold text-red-600">
                {{ stats.unread }}
              </p>
            </div>
            <div class="rounded-full bg-red-100 p-3">
              <Bell class="h-6 w-6 text-red-600" />
            </div>
          </div>
        </div>

        <div class="rounded-lg bg-white p-6 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Active</p>
              <p class="mt-2 text-3xl font-bold text-green-600">
                {{ stats.active }}
              </p>
            </div>
            <div class="rounded-full bg-green-100 p-3">
              <Users class="h-6 w-6 text-green-600" />
            </div>
          </div>
        </div>

        <div class="rounded-lg bg-white p-6 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Open</p>
              <p class="mt-2 text-3xl font-bold text-purple-600">
                {{ stats.open }}
              </p>
            </div>
            <div class="rounded-full bg-purple-100 p-3">
              <Inbox class="h-6 w-6 text-purple-600" />
            </div>
          </div>
        </div>
      </div>

      <!-- Chat Interface -->
      <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Conversations List -->
        <div class="lg:col-span-1">
          <div class="rounded-lg bg-white shadow-sm">
            <!-- Filters -->
            <div class="border-b border-gray-200 p-4">
              <div class="mb-3 flex gap-2">
                <button v-for="filter in filters" :key="filter.value" @click="currentFilter = filter.value"
                  class="rounded-lg px-3 py-1.5 text-sm font-medium transition-colors" :class="currentFilter === filter.value
                    ? 'bg-purple-600 text-white'
                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                    ">
                  {{ filter.label }}
                </button>
              </div>

              <!-- Search -->
              <div class="relative">
                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input v-model="searchQuery" type="text" placeholder="Search users..."
                  class="w-full rounded-lg border border-gray-300 py-2 pl-10 pr-4 text-sm focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20" />
              </div>
            </div>

            <!-- Conversations List -->
            <div class="max-h-[600px] overflow-y-auto">
              <ConversationList :conversations="filteredConversations" :selected-id="selectedConversation?.id"
                :loading="isLoading" @select="selectConversation" />
            </div>
          </div>
        </div>

        <!-- Chat Panel -->
        <div class="lg:col-span-2">
        <ChatPanel v-if="selectedConversation" :conversation="selectedConversation" :messages="messages"
            :loading="isLoading" :sending="isSending" :is-user-typing="isUserTyping" @send="handleSendMessage"
            @typing="handleUserTyping" />

          <!-- Empty State -->
          <div v-else class="flex h-[600px] items-center justify-center rounded-lg bg-white shadow-sm">
            <div class="text-center">
              <MessageCircle class="mx-auto h-16 w-16 text-gray-400" />
              <h3 class="mt-4 text-lg font-medium text-gray-900">
                No conversation selected
              </h3>
              <p class="mt-2 text-sm text-gray-600">
                Select a conversation from the list to start chatting
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import axios from 'axios'
import { io, type Socket } from 'socket.io-client'
import { MessageCircle, Settings, Bell, Users, Clock } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import ConversationList from './ConversationList.vue'
import ChatPanel from './ChatPanel.vue'
import { useChatSound } from '@/composables/useChat'
import type { ChatConversation, ChatFilter, ChatMessage } from '@/types/chat'

interface Props {
  stats: {
    total: number
    unread: number
    active: number
    open: number
  }
  conversations: {
    data: ChatConversation[]
  }
  conversation?: number
}

const props = defineProps<Props>()

const conversations = ref<ChatConversation[]>(props.conversations.data || [])
const selectedConversation = ref<ChatConversation | null>(null)
const messages = ref<ChatMessage[]>([])
const isLoading = ref(false)
const isSending = ref(false)
const isUserTyping = ref(false)
const currentFilter = ref<ChatFilter>('all')
const searchQuery = ref('')
const socket = ref<Socket | null>(null)
let typingTimer: ReturnType<typeof setTimeout> | null = null
let previousConversationsLength = conversations.value.length

const { play: playSound } = useChatSound()
const user = JSON.parse(localStorage.getItem('user') || '{}')
const filters = [
  { label: 'All', value: 'all' as ChatFilter },
  { label: 'Unread', value: 'unread' as ChatFilter },
  { label: 'Active', value: 'active' as ChatFilter },
  { label: 'Open', value: 'open' as ChatFilter },
]

// Live stats computed from actual conversations
const stats = computed(() => {
  const total = conversations.value.length
  const unread = conversations.value.filter(c => c.unread_count_admin > 0).length
  const active = conversations.value.filter(c => c.status === 'active').length
  const open = conversations.value.filter(c => c.status === 'open').length

  return {
    total,
    unread,
    active,
    open
  }
})

const totalUnread = computed(() =>
  conversations.value.reduce((sum, conv) => sum + (conv.unread_count_admin || 0), 0),
)

const SOCKET_URL =
  typeof window !== 'undefined'
    ? import.meta.env.VITE_SOCKET_URL || `${window.location.protocol}//${window.location.host}`
    : ''

const SOCKET_EVENTS = {
  join: 'set user',
  send: 'admin message sent',
  receive: 'admin message receive',
  typing: 'admin:chat:typing',
  messageSent: '.message.sent',
  userTyping: '.user.typing',
}

const normalizeMessage = (raw: any, fallbackUserId?: number | null, created_at?: string|null
) => {
  if (!raw) return null

  const base =
    typeof raw === 'string'
      ? { message: raw }
      : { ...raw }

  if (!base.user_id) {
    base.user_id = base.user_id ?? base.sender_id ?? base.senderId ?? fallbackUserId ?? base.user?.id
  }

  if (!base.created_at && base.timestamp) {
    base.created_at = base.timestamp
  }
  if (!base.created_at && created_at) {
    base.created_at = created_at
  }

  return base as ChatMessage
}

const cleanupSocket = () => {
  if (typingTimer) {
    clearTimeout(typingTimer)
    typingTimer = null
  }
  socket.value?.removeAllListeners()
  socket.value?.disconnect()
  socket.value = null
}

const connectSocket = (conversationId: number) => {
  if (!conversationId || !SOCKET_URL) return

  cleanupSocket()

  socket.value = io(SOCKET_URL, { transports: ['websocket', 'polling'], withCredentials: true })

  socket.value.on('connect', () => {
    if (user?.id) {
      socket.value?.emit(SOCKET_EVENTS.join, user?.id)
    }
    // socket.value?.emit(SOCKET_EVENTS.join, { conversationId })
  })

  socket.value.on(SOCKET_EVENTS.messageSent, (event: any) => {
    const normalized = normalizeMessage(event?.message, user?.id)
    if (!normalized) return

    const exists = normalized.id
      ? messages.value.some((m) => m.id === normalized.id)
      : false
    if (!exists) {
      messages.value.push(normalized)
    }

    // Update conversation state
    if (event?.conversation) {
      if (selectedConversation.value?.id === event.conversation.id) {
        selectedConversation.value = event.conversation
      }
      const idx = conversations.value.findIndex((c) => c.id === event.conversation.id)
      if (idx !== -1) {
        conversations.value[idx] = { ...conversations.value[idx], ...event.conversation }
        const [conv] = conversations.value.splice(idx, 1)
        conversations.value.unshift(conv)
      }
    }
  })
  // Listen for "client message receive" event from server
  socket.value.on(SOCKET_EVENTS.receive, (data: any) => {
    console.log(data, 'data received....................................');
    
    const normalized = normalizeMessage(data?.message, selectedConversation.value?.user_id, data?.created_at)
    if (!normalized) return

    messages.value.push(normalized)
    console.log(data)
  })

  socket.value.on(SOCKET_EVENTS.userTyping, (event: any) => {
    isUserTyping.value = !!event?.is_typing
    if (isUserTyping.value) {
      if (typingTimer) clearTimeout(typingTimer)
      typingTimer = setTimeout(() => {
        isUserTyping.value = false
      }, 3000)
    }
  })

  socket.value.on('disconnect', () => {
    isUserTyping.value = false
  })
}

const loadConversations = async (filter: ChatFilter = 'all', search = '') => {
  isLoading.value = true
  try {
    const response = await axios.get('/admin/chat/conversations', {
      params: {
        status: filter !== 'all' ? filter : undefined,
        search: search || undefined,
      },
    })
    conversations.value = response.data.data
    currentFilter.value = filter
    searchQuery.value = search
  } catch (error) {
    console.error('Failed to load conversations', error)
  } finally {
    isLoading.value = false
  }
}

const loadConversation = async (conversationId: number) => {
  if (!conversationId) return
  isLoading.value = true
  try {
    const response = await axios.get(`/admin/chat/conversation/${conversationId}`)
    selectedConversation.value = response.data.conversation
    messages.value = Object.values(response.data.messages)
    connectSocket(conversationId)
    await markAsRead(conversationId)
  } catch (error) {
    console.error('Failed to load conversation', error)
  } finally {
    isLoading.value = false
  }
}

const markAsRead = async (conversationId: number) => {
  try {
    await axios.post('/admin/chat/mark-read', { conversation_id: conversationId })
    const idx = conversations.value.findIndex((c) => c.id === conversationId)
    if (idx !== -1) {
      conversations.value[idx].unread_count_admin = 0
    }
    if (selectedConversation.value?.id === conversationId) {
      selectedConversation.value.unread_count_admin = 0
    }
  } catch (error) {
    console.error('Failed to mark as read', error)
  }
}

const sendMessage = async (conversationId: number, text: string) => {
  if (!text.trim()) return
  isSending.value = true
  try {
    const payload = { senderId: user?.id, receiverId: selectedConversation.value?.user_id, conversation_id: conversationId, message: text }

    const sendViaSocket = () =>
      new Promise<void>((resolve, reject) => {
        if (!socket.value?.connected) {
          reject(new Error('Socket not connected'))
          return
        }

        socket.value.timeout(5000).emit(SOCKET_EVENTS.send, payload, (response: any) => {
          if (response?.success && response.message) {
            const normalized = normalizeMessage(response.message, user?.id)
          
            
            if (normalized) {
              messages.value.push(normalized)
            }
            if (response.conversation) {
              selectedConversation.value = response.conversation
            }
            resolve()
          } else {
            reject(new Error(response?.error || 'Socket send failed'))
          }
        })
      })

    try {
      await sendViaSocket()
    } catch {
      const response = await axios.post('/admin/chat/send', payload)
      if (response.data?.message) {
        const normalized = normalizeMessage(response.data.message, user?.id)
        if (normalized) {
          messages.value.push(normalized)
        }
        if (response.data.conversation) {
          selectedConversation.value = response.data.conversation
        }
      }
    }
  } catch (error) {
    console.error('Failed to send message', error)
  } finally {
    isSending.value = false
  }
}

const sendTyping = (conversationId: number, typing: boolean) => {
  if (socket.value?.connected) {
    socket.value.emit(SOCKET_EVENTS.typing, { conversationId, is_typing: typing })
  } else {
    axios.post('/admin/chat/typing', { conversation_id: conversationId, typing }).catch(() => { })
  }
}

const filteredConversations = computed(() => {
  let filtered = conversations.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(
      (conv) =>
        conv.user?.name.toLowerCase().includes(query) ||
        conv.user?.email.toLowerCase().includes(query),
    )
  }

  return filtered
})

const selectConversation = async (conversation: ChatConversation) => {
  await loadConversation(conversation.id)
}

const handleSendMessage = async (message: string) => {
  if (!selectedConversation.value) return
  await sendMessage(selectedConversation.value.id, message)
}

const handleUserTyping = (typing: boolean) => {
  if (!selectedConversation.value) return
  sendTyping(selectedConversation.value.id, typing)
}

// Close conversation feature disabled - conversations always remain open

// Watch filter changes
watch(currentFilter, (newFilter) => {
  loadConversations(newFilter, searchQuery.value)
})

// Watch search query with debounce
watch(searchQuery, (newQuery) => {
  // Simple debounce - in production, use a proper debounce function
  setTimeout(() => {
    loadConversations(currentFilter.value, newQuery)
  }, 300)
})

// Watch for new conversations or unread changes to play sound
watch(
  conversations,
  (newConversations, oldConversations) => {
    if (!oldConversations || oldConversations.length === 0) {
      previousConversationsLength = newConversations.length
      return
    }

    // Check if any conversation has new unread messages
    newConversations.forEach((newConv) => {
      const oldConv = oldConversations.find((c) => c.id === newConv.id)
      if (oldConv && newConv.unread_count_admin > oldConv.unread_count_admin) {
        playSound()
      }
    })

    // Check if there's a new conversation
    if (newConversations.length > previousConversationsLength) {
      playSound()
    }

    previousConversationsLength = newConversations.length
  },
  { deep: true },
)

onMounted(async () => {
  conversations.value = props.conversations.data
  previousConversationsLength = conversations.value.length

  if (props.conversation) {
    const conv = conversations.value.find((c) => c.id === props.conversation)
    if (conv) {
      await selectConversation(conv)
    }
  }
})

onUnmounted(() => {
  cleanupSocket()
})
</script>
