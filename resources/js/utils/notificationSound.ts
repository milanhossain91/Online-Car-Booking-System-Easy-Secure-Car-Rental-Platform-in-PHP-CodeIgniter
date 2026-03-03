/**
 * Notification Sound Generator
 * Generates a pleasant notification sound using Web Audio API
 * No external audio files needed!
 */

class NotificationSound {
  private audioContext: AudioContext | null = null
  private enabled: boolean = true

  constructor() {
    if (typeof window !== 'undefined' && 'AudioContext' in window) {
      this.audioContext = new AudioContext()
    }
  }

  /**
   * Play a pleasant notification sound
   */
  play(): void {
    if (!this.enabled || !this.audioContext) {
      return
    }

    try {
      // Create oscillator for the sound
      const oscillator = this.audioContext.createOscillator()
      const gainNode = this.audioContext.createGain()

      // Connect nodes
      oscillator.connect(gainNode)
      gainNode.connect(this.audioContext.destination)

      // Set sound properties for a pleasant "ding" notification
      oscillator.type = 'sine'
      oscillator.frequency.setValueAtTime(800, this.audioContext.currentTime)
      oscillator.frequency.exponentialRampToValueAtTime(
        600,
        this.audioContext.currentTime + 0.1,
      )

      // Envelope for natural sound
      gainNode.gain.setValueAtTime(0, this.audioContext.currentTime)
      gainNode.gain.linearRampToValueAtTime(
        0.3,
        this.audioContext.currentTime + 0.01,
      )
      gainNode.gain.exponentialRampToValueAtTime(
        0.01,
        this.audioContext.currentTime + 0.3,
      )

      // Play the sound
      oscillator.start(this.audioContext.currentTime)
      oscillator.stop(this.audioContext.currentTime + 0.3)
    } catch (error) {
      console.error('Failed to play notification sound:', error)
    }
  }

  /**
   * Play a double notification sound (for important messages)
   */
  playDouble(): void {
    this.play()
    setTimeout(() => this.play(), 150)
  }

  /**
   * Enable sound notifications
   */
  enable(): void {
    this.enabled = true
  }

  /**
   * Disable sound notifications
   */
  disable(): void {
    this.enabled = false
  }

  /**
   * Toggle sound notifications
   */
  toggle(): void {
    this.enabled = !this.enabled
  }

  /**
   * Check if sound is enabled
   */
  isEnabled(): boolean {
    return this.enabled
  }
}

// Export singleton instance
export const notificationSound = new NotificationSound()

// Also export class for custom instances
export default NotificationSound
