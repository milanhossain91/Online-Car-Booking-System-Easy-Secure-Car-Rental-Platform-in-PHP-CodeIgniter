import { ref, computed, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import type {
  ChatConversation,
  ChatMessage,
  ChatSettings,
  PaginatedResponse,
} from '@/types/chat'

export function useChat() {
  const conversation = ref<ChatConversation | null>(null)
  const messages = ref<ChatMessage[]>([])
  const isLoading = ref(false)
  const isSending = ref(false)
  const error = ref<string | null>(null)
  const settings = ref<ChatSettings | null>(null)
  const isTyping = ref(false)
  let echoChannel: any = null
  let typingTimer: number | null = null

  // Load conversation and messages
  const loadMessages = async () => {
    isLoading.value = true
    error.value = null

    try {
      const response = await axios.get<{
        messages: PaginatedResponse<ChatMessage>
        conversation: ChatConversation
      }>('/chat/messages')

      // Add null safety checks
      messages.value = response.data?.messages?.data ?? []
      conversation.value = response.data?.conversation ?? null
      
      // Setup WebSocket listeners after loading conversation
      if (conversation.value) {
        setupWebSocketListeners()
      }
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to load messages'
      console.error('Failed to load messages:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Setup WebSocket listeners for real-time updates
  const setupWebSocketListeners = (retryCount = 0) => {
    if (!conversation.value?.id || !window.Echo) {
      if (retryCount < 3) {
        // Retry with exponential backoff
        console.log(`Subscriber: Retrying WebSocket setup (attempt ${retryCount + 1}/3)`)
        setTimeout(() => {
          setupWebSocketListeners(retryCount + 1)
        }, Math.pow(2, retryCount) * 1000) // 1s, 2s, 4s
      } else {
        console.warn('Subscriber: Echo not available after 3 retries')
      }
      return
    }

    // Leave previous channel if exists
    if (echoChannel) {
      try {
        window.Echo.leave(`chat.conversation.${conversation.value.id}`)
      } catch (error) {
        console.error('Subscriber: Error leaving previous channel', error)
      }
    }

    console.log('Subscriber: Joining channel for conversation', conversation.value.id)

    try {
      // Join the private channel for this conversation
      echoChannel = window.Echo.private(`chat.conversation.${conversation.value.id}`)

      // Listen for new messages
      echoChannel.listen('.message.sent', (event: any) => {
        console.log('Subscriber WebSocket: New message received', event)
        
        // Only add if not already in the list (avoid duplicates)
        const exists = messages.value.some(m => m.id === event.message.id)
        if (!exists) {
          messages.value.push(event.message)
          
          // Update conversation unread count
          if (conversation.value && event.conversation) {
            conversation.value.unread_count_user = event.conversation.unread_count_user
            conversation.value.unread_count_admin = event.conversation.unread_count_admin
            conversation.value.last_message_at = event.conversation.last_message_at
          }
        }
      })

      // Listen for admin typing indicator
      echoChannel.listen('.admin.typing', (event: any) => {
        console.log('Subscriber WebSocket: Admin typing', event)
        isTyping.value = event.is_typing
        
        // Auto-clear typing indicator after 3 seconds
        if (event.is_typing) {
          if (typingTimer) clearTimeout(typingTimer)
          typingTimer = setTimeout(() => {
            isTyping.value = false
          }, 3000)
        }
      })

      // Listen for connection errors
      echoChannel.error((error: any) => {
        console.error('Subscriber WebSocket: Connection error', error)
        // Attempt to reconnect
        if (retryCount === 0) {
          setupWebSocketListeners(1)
        }
      })

      console.log('Subscriber: Successfully joined WebSocket channel')
    } catch (error) {
      console.error('Subscriber: Failed to setup WebSocket', error)
      // Retry on error
      if (retryCount < 3) {
        setTimeout(() => {
          setupWebSocketListeners(retryCount + 1)
        }, Math.pow(2, retryCount) * 1000)
      }
    }
  }

  // Cleanup WebSocket listeners
  const cleanupWebSocketListeners = () => {
    if (echoChannel && conversation.value?.id) {
      console.log('Subscriber: Leaving channel for conversation', conversation.value.id)
      try {
        window.Echo.leave(`chat.conversation.${conversation.value.id}`)
      } catch (error) {
        console.error('Subscriber: Error leaving channel', error)
      }
      echoChannel = null
    }
    if (typingTimer) {
      clearTimeout(typingTimer)
      typingTimer = null
    }
  }

  // Send a message
  const sendMessage = async (messageText: string) => {
    if (!messageText.trim()) return

    isSending.value = true
    error.value = null

    try {
      const response = await axios.post<{
        success: boolean
        message: ChatMessage
        conversation: ChatConversation
      }>('/chat/send', {
        message: messageText,
      })

      if (response.data.success) {
        messages.value.push(response.data.message)
        conversation.value = response.data.conversation
      }
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to send message'
      console.error('Failed to send message:', err)
      throw err
    } finally {
      isSending.value = false
    }
  }

  // Mark messages as read
  const markAsRead = async () => {
    try {
      await axios.post('/chat/mark-read')
      if (conversation.value) {
        conversation.value.unread_count_user = 0
      }
    } catch (err) {
      console.error('Failed to mark as read:', err)
    }
  }

  // Send typing indicator
  const sendTypingIndicator = async (isTyping: boolean) => {
    try {
      await axios.post('/chat/typing', { typing: isTyping })
    } catch (err) {
      console.error('Failed to send typing indicator:', err)
    }
  }

  // Computed properties
  const unreadCount = computed(() => conversation.value?.unread_count_user || 0)
  const isAdminOnline = computed(() => {
    // TODO: Implement with presence channel
    return false
  })

  // Cleanup on unmount
  onUnmounted(() => {
    cleanupWebSocketListeners()
  })

  return {
    conversation,
    messages,
    isLoading,
    isSending,
    error,
    settings,
    unreadCount,
    isAdminOnline,
    isTyping,
    loadMessages,
    sendMessage,
    markAsRead,
    sendTypingIndicator,
    cleanupWebSocketListeners,
  }
}

export function useChatSound() {
  const enabled = ref(true)
  let audioContext: AudioContext | null = null

  const initAudioContext = () => {
    if (!audioContext && typeof window !== 'undefined' && 'AudioContext' in window) {
      audioContext = new AudioContext()
    }
  }

  const play = () => {
    if (!enabled.value) return

    try {
      initAudioContext()
      if (!audioContext) return

      // Resume AudioContext if suspended (browser autoplay policy)
      if (audioContext.state === 'suspended') {
        audioContext.resume().catch((err) => {
          console.warn('AudioContext resume failed:', err)
          return
        })
      }

      // Create pleasant notification sound using Web Audio API
      const oscillator = audioContext.createOscillator()
      const gainNode = audioContext.createGain()

      oscillator.connect(gainNode)
      gainNode.connect(audioContext.destination)

      // Pleasant "ding" sound
      oscillator.type = 'sine'
      oscillator.frequency.setValueAtTime(800, audioContext.currentTime)
      oscillator.frequency.exponentialRampToValueAtTime(
        600,
        audioContext.currentTime + 0.1,
      )

      gainNode.gain.setValueAtTime(0, audioContext.currentTime)
      gainNode.gain.linearRampToValueAtTime(
        0.3,
        audioContext.currentTime + 0.01,
      )
      gainNode.gain.exponentialRampToValueAtTime(
        0.01,
        audioContext.currentTime + 0.3,
      )

      oscillator.start(audioContext.currentTime)
      oscillator.stop(audioContext.currentTime + 0.3)
    } catch (err: any) {
      // Silently fail - sound is not critical
      console.warn('Notification sound disabled:', err?.message || 'Audio not available')
    }
  }

  const toggle = () => {
    enabled.value = !enabled.value
  }

  return {
    enabled,
    play,
    toggle,
  }
}

export function useChatNotifications() {
  const permission = ref<NotificationPermission>('default')

  const requestPermission = async () => {
    if ('Notification' in window) {
      permission.value = await Notification.requestPermission()
    }
  }

  const show = (title: string, options?: NotificationOptions) => {
    if (permission.value !== 'granted') return

    try {
      new Notification(title, {
        icon: '/favicon.png',
        ...options,
      })
    } catch (err) {
      console.error('Failed to show notification:', err)
    }
  }

  onMounted(() => {
    if ('Notification' in window) {
      permission.value = Notification.permission
    }
  })

  return {
    permission,
    requestPermission,
    show,
  }
}
