import { ref, watch, type Ref } from 'vue'

// Define the structure for the form object that the composable will interact with.
interface PaymentForm {
  card: string
  exp: string
  cvv: string
}

/**
 * A composable function to handle credit card input formatting and brand detection.
 * @param form A Vue ref or reactive object containing card, exp, and cvv properties.
 */
export function usePaymentFormatting(form: Ref<PaymentForm> | PaymentForm) {
  const cardType = ref('')

  const cards = [
    { type: 'visa', patterns: [4], length: [16] },
    { type: 'mastercard', patterns: [51, 52, 53, 54, 55, 22, 23, 24, 25, 26, 27], length: [16] },
    { type: 'amex', patterns: [34, 37], length: [15] },
    { type: 'dinersclub', patterns: [30, 36, 38, 39], length: [14] },
    { type: 'discover', patterns: [60, 64, 65, 622], length: [16] },
    { type: 'jcb', patterns: [35], length: [16] },
  ]

  const formRef = ref(form)

  // Watch for changes in the card number
  watch(() => formRef.value.card, (val) => {
    // Detect card type
    let detected = null
    const number = (val || '').replace(/\D/g, '')
    for (const card of cards) {
      for (const pattern of card.patterns) {
        if (number.startsWith(String(pattern))) {
          detected = card
          break
        }
      }
      if (detected) break
    }
    cardType.value = detected ? detected.type : ''

    // Format card number
    const amex = cardType.value === 'amex'
    let formatted = number.substring(0, amex ? 15 : 16)
    if (amex) {
      formatted = formatted.replace(/(\d{4})(\d{6})?(\d{5})?/, '$1 $2 $3').trim()
    } else {
      formatted = formatted.replace(/(\d{4})/g, '$1 ').trim()
    }

    if (formRef.value.card !== formatted) {
      formRef.value.card = formatted
    }
  })

  // Watch for changes in the expiration date
  watch(() => formRef.value.exp, (val) => {
    const raw = (val || '')
    let digits = raw.replace(/\D/g, '')

    // Allow up to MM + YYYY = 6 digits (backend accepts 2 or 4 year digits)
    if (digits.length > 6) {
      digits = digits.substring(0, 6)
    }

    let formatted = ''

    if (digits.length >= 2) {
      // Clamp month to 01-12 (backend: ^(0[1-9]|1[0-2]))
      let month = digits.substring(0, 2)
      const monthInt = parseInt(month, 10)
      if (monthInt <= 0) {
        month = '01'
      } else if (monthInt > 12) {
        month = '12'
      }

      const yearPart = digits.substring(2)
      formatted = yearPart.length ? `${month}/${yearPart}` : `${month}/`
    } else if (digits.length === 1) {
      // If user types 2-9, interpret as 02-09 and add '/'
      const d = digits[0]
      if (parseInt(d, 10) > 1) {
        formatted = `0${d}/`
      } else {
        formatted = d
      }
    } else {
      formatted = ''
    }

    if (formRef.value.exp !== formatted) {
      formRef.value.exp = formatted
    }
  })

  // Watch for changes in the CVV
  watch(() => formRef.value.cvv, (val) => {
    const amex = cardType.value === 'amex'
    const maxLength = amex ? 4 : 3
    const formatted = (val || '').replace(/\D/g, '').substring(0, maxLength)

    if (formRef.value.cvv !== formatted) {
      formRef.value.cvv = formatted
    }
  })

  return {
    cardType,
  }
}
