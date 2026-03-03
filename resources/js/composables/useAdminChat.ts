import { ref, computed, onUnmounted } from 'vue'
import axios from 'axios'
import type {
  ChatConversation,
  ChatMessage,
  ChatStats,
  ChatFilter,
  PaginatedResponse,
} from '@/types/chat'

export function useAdminChat() {
  const conversations = ref<ChatConversation[]>([])
  const currentConversation = ref<ChatConversation | null>(null)
  const messages = ref<ChatMessage[]>([])
  const stats = ref<ChatStats>({
    total: 0,
    unread: 0,
    active: 0,
    open: 0,
  })
  const isLoading = ref(false)
  const isSending = ref(false)
  const error = ref<string | null>(null)
  const currentFilter = ref<ChatFilter>('all')
  const searchQuery = ref('')
  const isUserTyping = ref(false)
  let echoChannel: any = null
  let typingTimer: number | null = null

  // Load all conversations
  const loadConversations = async (filter: ChatFilter = 'all', search = '') => {
    isLoading.value = true
    error.value = null

    try {
      const response = await axios.get<PaginatedResponse<ChatConversation>>(
        '/admin/chat/conversations',
        {
          params: {
            status: filter !== 'all' ? filter : undefined,
            search: search || undefined,
          },
        },
      )

      conversations.value = response.data.data
      currentFilter.value = filter
      searchQuery.value = search
    } catch (err: any) {
      error.value =
        err.response?.data?.message || 'Failed to load conversations'
      console.error('Failed to load conversations:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Load specific conversation with messages
  const loadConversation = async (conversationId: number) => {
    isLoading.value = true
    error.value = null

    try {
      const response = await axios.get<{
        conversation: ChatConversation
        messages: PaginatedResponse<ChatMessage>
      }>(`/admin/chat/conversation/${conversationId}`)

      currentConversation.value = response.data.conversation
      messages.value = response.data.messages.data
      
      // Setup WebSocket listeners for this conversation
      setupWebSocketListeners(conversationId)
    } catch (err: any) {
      error.value =
        err.response?.data?.message || 'Failed to load conversation'
      console.error('Failed to load conversation:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Setup WebSocket listeners for real-time updates
  const setupWebSocketListeners = (conversationId: number) => {
    if (!conversationId || !window.Echo) {
      console.warn('Admin: Echo not available or no conversation ID')
      return
    }

    // Leave previous channel if exists with delay to prevent race conditions
    if (echoChannel) {
      cleanupWebSocketListeners()
      // Add delay to ensure cleanup completes before joining new channel
      setTimeout(() => {
        joinChannel(conversationId)
      }, 100)
    } else {
      joinChannel(conversationId)
    }
  }

  // Join channel helper function
  const joinChannel = (conversationId: number) => {
    console.log('Admin: Joining channel for conversation', conversationId)

    try {
      // Join the private channel for this conversation
      echoChannel = window.Echo.private(`chat.conversation.${conversationId}`)

      // Listen for new messages
      echoChannel.listen('.message.sent', (event: any) => {
        console.log('Admin WebSocket: New message received', event)
        console.log('Admin: Current messages count before:', messages.value.length)
        console.log('Admin: Event message ID:', event.message?.id)
        
        // Only add if not already in the list (avoid duplicates)
        const exists = messages.value.some(m => m.id === event.message.id)
        console.log('Admin: Message already exists?', exists)
        
        if (!exists) {
          console.log('Admin: Adding message to array...')
          messages.value.push(event.message)
          console.log('Admin: Messages count after:', messages.value.length)
          console.log('Admin: Messages array:', JSON.stringify(messages.value.map(m => ({ id: m.id, message: m.message }))))
          
          // Update current conversation
          if (currentConversation.value && event.conversation) {
            currentConversation.value.unread_count_user = event.conversation.unread_count_user
            currentConversation.value.unread_count_admin = event.conversation.unread_count_admin
            currentConversation.value.last_message_at = event.conversation.last_message_at
          }

          // Update in conversations list
          const convIndex = conversations.value.findIndex(c => c.id === conversationId)
          if (convIndex !== -1 && event.conversation) {
            conversations.value[convIndex].unread_count_admin = event.conversation.unread_count_admin
            conversations.value[convIndex].last_message_at = event.conversation.last_message_at
            
            // Move to top of list
            const [conv] = conversations.value.splice(convIndex, 1)
            conversations.value.unshift(conv)
          }
        } else {
          console.log('Admin: Skipping duplicate message')
        }
      })

      // Listen for user typing indicator
      echoChannel.listen('.user.typing', (event: any) => {
        console.log('Admin WebSocket: User typing', event)
        isUserTyping.value = event.is_typing
        
        // Auto-clear typing indicator after 3 seconds
        if (event.is_typing) {
          if (typingTimer) clearTimeout(typingTimer)
          typingTimer = setTimeout(() => {
            isUserTyping.value = false
          }, 3000)
        }
      })

      // Listen for connection errors
      echoChannel.error((error: any) => {
        console.error('Admin WebSocket: Connection error', error)
      })
    } catch (error) {
      console.error('Admin: Failed to join channel', error)
    }
  }

  // Cleanup WebSocket listeners
  const cleanupWebSocketListeners = () => {
    if (echoChannel && currentConversation.value?.id) {
      console.log('Admin: Leaving channel for conversation', currentConversation.value.id)
      try {
        window.Echo.leave(`chat.conversation.${currentConversation.value.id}`)
      } catch (error) {
        console.error('Admin: Error leaving channel', error)
      }
      echoChannel = null
    }
    if (typingTimer) {
      clearTimeout(typingTimer)
      typingTimer = null
    }
    isUserTyping.value = false
  }

  // Send message to user
  const sendMessage = async (conversationId: number, messageText: string) => {
    if (!messageText.trim()) return

    isSending.value = true
    error.value = null

    try {
      const response = await axios.post<{
        success: boolean
        message: ChatMessage
        conversation: ChatConversation
      }>('/admin/chat/send', {
        conversation_id: conversationId,
        message: messageText,
      })

      if (response.data.success) {
        messages.value.push(response.data.message)
        currentConversation.value = response.data.conversation

        // Update conversation in list
        const index = conversations.value.findIndex(
          (c) => c.id === conversationId,
        )
        if (index !== -1) {
          conversations.value[index] = response.data.conversation
        }
      }
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to send message'
      console.error('Failed to send message:', err)
      throw err
    } finally {
      isSending.value = false
    }
  }

  // Mark conversation as read
  const markAsRead = async (conversationId: number) => {
    try {
      await axios.post('/admin/chat/mark-read', {
        conversation_id: conversationId,
      })

      if (currentConversation.value?.id === conversationId) {
        currentConversation.value.unread_count_admin = 0
      }

      // Update in list
      const conversation = conversations.value.find((c) => c.id === conversationId)
      if (conversation) {
        conversation.unread_count_admin = 0
      }
    } catch (err) {
      console.error('Failed to mark as read:', err)
    }
  }

  // Close conversation
  const closeConversation = async (conversationId: number) => {
    try {
      const response = await axios.post<{
        success: boolean
        conversation: ChatConversation
      }>(`/admin/chat/close/${conversationId}`)

      if (response.data.success) {
        if (currentConversation.value?.id === conversationId) {
          currentConversation.value = response.data.conversation
        }

        // Update in list
        const index = conversations.value.findIndex(
          (c) => c.id === conversationId,
        )
        if (index !== -1) {
          conversations.value[index] = response.data.conversation
        }
      }
    } catch (err: any) {
      error.value =
        err.response?.data?.message || 'Failed to close conversation'
      console.error('Failed to close conversation:', err)
      throw err
    }
  }

  // Assign conversation to admin
  const assignConversation = async (
    conversationId: number,
    adminId: number,
  ) => {
    try {
      const response = await axios.post<{
        success: boolean
        conversation: ChatConversation
      }>(`/admin/chat/assign/${conversationId}`, {
        admin_id: adminId,
      })

      if (response.data.success) {
        if (currentConversation.value?.id === conversationId) {
          currentConversation.value = response.data.conversation
        }

        // Update in list
        const index = conversations.value.findIndex(
          (c) => c.id === conversationId,
        )
        if (index !== -1) {
          conversations.value[index] = response.data.conversation
        }
      }
    } catch (err: any) {
      error.value =
        err.response?.data?.message || 'Failed to assign conversation'
      console.error('Failed to assign conversation:', err)
      throw err
    }
  }

  // Send typing indicator
  const sendTypingIndicator = async (
    conversationId: number,
    isTyping: boolean,
  ) => {
    try {
      await axios.post('/admin/chat/typing', {
        conversation_id: conversationId,
        typing: isTyping,
      })
    } catch (err) {
      console.error('Failed to send typing indicator:', err)
    }
  }

  // Computed properties
  const totalUnread = computed(() =>
    conversations.value.reduce(
      (sum, conv) => sum + conv.unread_count_admin,
      0,
    ),
  )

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

  // Cleanup on unmount
  onUnmounted(() => {
    cleanupWebSocketListeners()
  })

  return {
    conversations,
    currentConversation,
    messages,
    stats,
    isLoading,
    isSending,
    error,
    currentFilter,
    searchQuery,
    totalUnread,
    filteredConversations,
    isUserTyping,
    loadConversations,
    loadConversation,
    sendMessage,
    markAsRead,
    closeConversation,
    assignConversation,
    sendTypingIndicator,
    cleanupWebSocketListeners,
  }
}
