/**
 * UI handlers for order
 *
 * Manages order forms: auto-save fields, validation, submission.
 */
class OrderUI {
  /**
   * @param {OrderAPI} orderAPI - Order API instance
   * @param {Object} hooks - Hook system
   * @param {Object} message - Message system
   * @param {Object} config - Configuration
   */
  constructor (orderAPI, hooks, message, config) {
    this.order = orderAPI
    this.hooks = hooks
    this.message = message
    this.config = config
  }

  get selectors () {
    return this.config?.selectors || {}
  }

  /**
   * Initialize UI handlers
   */
  init () {
    document.querySelectorAll(this.selectors.formOrder).forEach(form => {
      this.initForm(form)
    })

    // Listen for cart updates to recalculate delivery cost
    // (e.g., free delivery threshold may be reached)
    document.addEventListener('ms3:cart:updated', () => {
      this.updateOrderCosts()
    })
  }

  /**
   * Initialize single form
   *
   * @param {HTMLFormElement} form - Order form
   */
  initForm (form) {
    const inputs = form.querySelectorAll('input, textarea, select')

    inputs.forEach(input => {
      if (input.name === 'address_hash') {
        this.initAddressInput(input)
      } else {
        this.initRegularInput(input)
      }
    })
  }

  /**
   * Handler for regular fields (auto-save on change)
   *
   * @param {HTMLInputElement} input - Input field
   */
  initRegularInput (input) {
    input.addEventListener('change', async () => {
      const parent = input.closest('div')
      if (!parent) return

      parent.classList.remove('was-validated')
      input.classList.remove('is-invalid')
      input.removeAttribute('data-ms3-error')
      const feedback = parent.querySelector('.invalid-feedback')
      if (feedback) {
        feedback.textContent = ''
      }

      const value = input.type === 'checkbox' ? (input.checked ? '1' : '0') : input.value
      const response = await this.handleAdd(input.name, value)

      if (response.success) {
        parent.classList.add('was-validated')

        if (input.type !== 'checkbox' && response.data && response.data[input.name] !== undefined) {
          input.value = response.data[input.name]
        }
      } else {
        parent.classList.add('was-validated')
        input.classList.add('is-invalid')
        input.setAttribute('data-ms3-error', '')

        if (feedback) {
          feedback.textContent = response.message || 'Validation error'
        }
      }
    })
  }

  /**
   * Handler for address field
   *
   * @param {HTMLInputElement} input - Address field
   */
  initAddressInput (input) {
    input.addEventListener('change', async () => {
      const parent = input.closest('div')
      if (!parent) return

      parent.classList.remove('was-validated')
      input.classList.remove('is-invalid')
      const feedback = parent.querySelector('.invalid-feedback')
      if (feedback) {
        feedback.textContent = ''
      }
    })
  }

  /**
   * Add/update order field
   *
   * @param {string} key - Field key
   * @param {string} value - Value
   * @returns {Promise<Object>}
   */
  async handleAdd (key, value) {
    const hookData = { key, value }
    await this.hooks.runHooks('beforeAddOrder', hookData)

    if (hookData.cancel) {
      return { success: false }
    }

    try {
      const response = await this.order.add(key, value)

      await this.hooks.runHooks('afterAddOrder', { key, value, response })

      if (response.success && response.message) {
        this.message.success(response.message)
      }

      if (!response.success && response.message) {
        this.message.error(response.message)
      }

      // Recalculate costs when delivery or payment changes
      if (response.success && ['delivery_id', 'payment_id'].includes(key)) {
        await this.updateOrderCosts()
      }

      return response
    } catch (error) {
      this.message.error('An error occurred')
      return { success: false, message: error.message }
    }
  }

  /**
   * Update order costs in DOM
   *
   * Fetches current costs from API and updates DOM elements
   */
  async updateOrderCosts () {
    try {
      const response = await this.order.getCost()

      if (response.success && response.data) {
        const { cost, cart_cost: cartCost, delivery_cost: deliveryCost } = response.data
        // Update cart cost
        const cartCostElement = document.querySelector(this.selectors.orderCartCost)
        if (cartCostElement && cartCost !== undefined) {
          cartCostElement.textContent = this.formatPrice(cartCost)
        }

        // Update delivery cost
        const deliveryCostElement = document.querySelector(this.selectors.orderDeliveryCost)
        if (deliveryCostElement && deliveryCost !== undefined) {
          deliveryCostElement.textContent = this.formatPrice(deliveryCost)
        }

        // Update total cost
        const totalCostElement = document.querySelector(this.selectors.orderCost)
        if (totalCostElement && cost !== undefined) {
          totalCostElement.textContent = this.formatPrice(cost)
        }

        await this.hooks.runHooks('afterUpdateOrderCosts', { cost, cart_cost: cartCost, delivery_cost: deliveryCost })
      }
    } catch (error) {
      console.error('[OrderUI] Failed to update order costs:', error)
    }
  }

  /**
   * Format numeric amount without currency (matches lightweight storefront display).
   *
   * @param {number} num - Parsed finite number
   * @returns {string}
   */
  formatPlainAmount (num) {
    return num % 1 === 0 ? num.toString() : num.toFixed(2).replace(/\.?0+$/, '')
  }

  /**
   * Format price for display (amount + optional currency from ms3Config).
   *
   * @param {number|string} price - Price value
   * @returns {string} Formatted price
   */
  formatPrice (price) {
    const num = parseFloat(price) || 0
    const str = this.formatPlainAmount(num)
    const sym = this.config?.currencySymbol ? String(this.config.currencySymbol) : ''
    if (!sym) {
      return str
    }
    const pos = this.config?.currencyPosition || 'after'
    return pos === 'before' ? `${sym} ${str}` : `${str} ${sym}`
  }

  /**
   * Submit order
   *
   * @returns {Promise<Object>}
   */
  async handleSubmit () {
    const hookData = {}
    await this.hooks.runHooks('beforeSubmitOrder', hookData)

    if (hookData.cancel) {
      return { success: false }
    }

    try {
      const response = await this.order.submit()

      await this.hooks.runHooks('afterSubmitOrder', { response })

      if (response.success && response.data && response.data.redirect) {
        window.location.href = response.data.redirect
        return response
      }

      if (response.success && response.message) {
        this.message.success(response.message)
      }

      if (!response.success && response.message) {
        const fieldErrors = this.getErrorFields(response)
        let message = response.message

        if (fieldErrors.length) {
          this.highlightErrors(fieldErrors)
          const labels = this.resolveErrorLabels(fieldErrors)
          if (labels.length) {
            message = `${response.message}:\n• ${labels.join('\n• ')}`
          }
        }

        this.message.error(message)
      }

      return response
    } catch (error) {
      this.message.error('Order submission error')
      return { success: false }
    }
  }

  /**
   * Clear order
   *
   * @returns {Promise<Object>}
   */
  async handleClean () {
    const hookData = {}
    await this.hooks.runHooks('beforeCleanOrder', hookData)

    if (hookData.cancel) {
      return { success: false }
    }

    try {
      const response = await this.order.clean()

      await this.hooks.runHooks('afterCleanOrder', { response })

      if (response.success && response.message) {
        this.message.success(response.message)
      }

      if (!response.success && response.message) {
        this.message.error(response.message)
      }

      if (response.success) {
        document.querySelectorAll(this.selectors.formOrder).forEach(form => {
          form.reset()
        })
        document.dispatchEvent(new CustomEvent('ms3:cart:updated'))
      }

      return response
    } catch (error) {
      this.message.error('Order clearing error')
      return { success: false }
    }
  }

  /**
   * Highlight fields with errors
   *
   * @param {Array<string>} errors - Array of field names with errors
   */
  highlightErrors (errors) {
    document.querySelectorAll(this.selectors.fieldError).forEach(element => {
      element.removeAttribute('data-ms3-error')
      element.classList.remove('ms3_field_error')
    })

    errors.forEach(fieldName => {
      const selectorList = [
        `[name="${fieldName}"]`,
        `[name="address_${fieldName}"]`,
        `[name="order_${fieldName}"]`
      ]

      selectorList.forEach(selector => {
        const field = document.querySelector(selector)
        if (field) {
          field.setAttribute('data-ms3-error', '')
          field.classList.add('ms3_field_error')

          field.addEventListener('focus', function removeError () {
            field.removeAttribute('data-ms3-error')
            field.classList.remove('ms3_field_error')
            field.removeEventListener('focus', removeError)
          }, { once: true })
        }
      })
    })
  }

  /**
   * Extract field names from submit error response
   *
   * @param {Object} response
   * @returns {string[]}
   */
  getErrorFields (response) {
    if (Array.isArray(response.errors)) {
      return response.errors.filter(Boolean).map(String)
    }

    if (Array.isArray(response.data)) {
      return response.data.filter(Boolean).map(String)
    }

    return []
  }

  /**
   * Resolve human-readable labels for error fields from the form
   *
   * @param {string[]} fieldNames
   * @returns {string[]}
   */
  resolveErrorLabels (fieldNames) {
    const labels = []

    fieldNames.forEach(fieldName => {
      const field = this.findOrderField(fieldName)
      const label = field ? this.getFieldLabel(field) : ''
      if (label) {
        labels.push(label)
      }
    })

    return labels
  }

  /**
   * Find order form field by name
   *
   * @param {string} fieldName
   * @returns {HTMLElement|null}
   */
  findOrderField (fieldName) {
    const forms = document.querySelectorAll(this.selectors.formOrder || '[data-ms3-form="order"]')
    const scopes = forms.length ? forms : [document]
    const names = [fieldName, `address_${fieldName}`, `order_${fieldName}`]

    for (const scope of scopes) {
      for (const name of names) {
        const field = scope.querySelector(`[name="${name}"]`)
        if (field) {
          return field
        }
      }
    }

    return null
  }

  /**
   * Get visible label text for a field (label, placeholder, aria-label)
   *
   * @param {HTMLElement} field
   * @returns {string}
   */
  getFieldLabel (field) {
    if (field.id) {
      const forLabel = document.querySelector(`label[for="${CSS.escape(field.id)}"]`)
      if (forLabel) {
        const text = forLabel.textContent.replace(/\s+/g, ' ').trim()
        if (text) return text
      }
    }

    const wrapLabel = field.closest('label')
    if (wrapLabel) {
      const clone = wrapLabel.cloneNode(true)
      clone.querySelectorAll('input, select, textarea').forEach(el => el.remove())
      const text = clone.textContent.replace(/\s+/g, ' ').trim()
      if (text) return text
    }

    const aria = field.getAttribute('aria-label')
    if (aria) {
      return aria.trim()
    }

    if (field.placeholder) {
      return field.placeholder.trim()
    }

    return ''
  }
}
