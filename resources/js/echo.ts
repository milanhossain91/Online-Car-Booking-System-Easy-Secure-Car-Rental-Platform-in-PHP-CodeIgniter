import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import axios from './bootstrap'

declare global {
  interface Window {
    Pusher: typeof Pusher
    Echo: Echo<any>
  }
}

window.Pusher = Pusher

window.Echo = new Echo({
  broadcaster: 'pusher',
  key: import.meta.env.VITE_PUSHER_APP_KEY,
  cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
  wsHost: import.meta.env.VITE_PUSHER_HOST ?? `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
  wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
  wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
  forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
  encrypted: true,
  enabledTransports: ['ws', 'wss'],
  disableStats: true,
  // Use axios for authorization - it's already configured by Inertia with CSRF tokens
  authorizer: (channel: any) => {
    return {
      authorize: (socketId: string, callback: Function) => {
        console.log('Echo: Authorizing channel', channel.name, 'with socket', socketId)
        
        axios.post('/broadcasting/auth', {
          socket_id: socketId,
          channel_name: channel.name,
        })
        .then(response => {
          console.log('Echo: Authorization successful for', channel.name, response.data)
          callback(null, response.data)
        })
        .catch(error => {
          console.error('Echo: Authorization failed for', channel.name)
          console.error('Echo: Error details:', {
            status: error.response?.status,
            statusText: error.response?.statusText,
            data: error.response?.data,
            message: error.message,
            url: error.config?.url,
            headers: error.config?.headers,
          })
          callback(error)
        })
      }
    }
  },
})

// Connection event logging
if (window.Echo.connector?.pusher) {
  window.Echo.connector.pusher.connection.bind('connected', () => {
    console.log('Echo: WebSocket connected successfully')
  })

  window.Echo.connector.pusher.connection.bind('disconnected', () => {
    console.warn('Echo: WebSocket disconnected')
  })

  window.Echo.connector.pusher.connection.bind('error', (error: any) => {
    console.error('Echo: WebSocket connection error', error)
  })

  window.Echo.connector.pusher.connection.bind('unavailable', () => {
    console.error('Echo: WebSocket unavailable')
  })

  window.Echo.connector.pusher.connection.bind('failed', () => {
    console.error('Echo: WebSocket connection failed')
  })
}

