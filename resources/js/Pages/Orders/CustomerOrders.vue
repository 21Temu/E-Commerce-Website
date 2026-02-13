<template>
  <AppLayout>
    <div class="container-fluid py-4" :class="themeClass">
      <!-- Flash Messages -->
      <div class="row mb-3">
        <div class="col-12">
          <div v-if="$page.props.flash.success" class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-3" role="alert">
            <div class="d-flex align-items-center">
              <i class="fas fa-check-circle me-3"></i>
              <div class="flex-grow-1">
                <p class="mb-0">{{ $page.props.flash.success }}</p>
              </div>
              <button type="button" class="btn-close" @click="$page.props.flash.success = null"></button>
            </div>
          </div>

          <div v-if="$page.props.flash.error" class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-3" role="alert">
            <div class="d-flex align-items-center">
              <i class="fas fa-exclamation-triangle me-3"></i>
              <div class="flex-grow-1">
                <p class="mb-0">{{ $page.props.flash.error }}</p>
              </div>
              <button type="button" class="btn-close" @click="$page.props.flash.error = null"></button>
            </div>
          </div>
        </div>
      </div>

      <!-- Orders Table -->
      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead :class="theme === 'dark' ? 'table-dark' : 'table-light'">
                <tr>
                  <th class="border-0">Order Details</th>
                  <th class="border-0">Product</th>
                  <th class="border-0 text-center">Quantity</th>
                  <th class="border-0">Price</th>
                  <th class="border-0 text-center">Status</th>
                  <th class="border-0 text-center">Rating</th>
                  <th class="border-0 text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="orders.length === 0">
                  <td colspan="7" class="text-center py-5">
                    <i class="fas fa-shopping-bag fa-2x mb-3" :class="theme === 'dark' ? 'text-light' : 'text-muted'"></i>
                    <h6 class="fw-bold mb-2">No orders yet</h6>
                    <p class="mb-3" :class="theme === 'dark' ? 'text-light' : 'text-muted'">You haven't placed any orders yet</p>
                    <a href="/" class="btn btn-primary">
                      <i class="fas fa-shopping-cart me-2"></i>Start Shopping
                    </a>
                  </td>
                </tr>
                
                <tr v-for="order in orders" :key="order.id" class="order-row">
                  <td>
                    <div class="d-flex flex-column">
                      <strong class="text-primary">#{{ order.order_number || order.id }}</strong>
                      <small :class="theme === 'dark' ? 'text-light' : 'text-muted'">{{ formatDate(order.created_at) }}</small>
                      <div v-if="order.vendor_name" class="mt-1">
                        <small :class="theme === 'dark' ? 'text-light' : 'text-muted'">
                          <i class="fas fa-store me-1"></i>{{ order.vendor_name }}
                        </small>
                      </div>
                    </div>
                  </td>
                  
                  <td>
                    <div class="d-flex align-items-center">
                      <div class="product-thumb me-3">
                        <img :src="getProductImage(order.product_image)" 
                             :alt="order.product_name"
                             class="rounded"
                             @error="handleImageError">
                      </div>
                      <div>
                        <div class="fw-medium">{{ order.product_name || 'Product' }}</div>
                        <div v-if="order.is_discounted && order.discount_name" class="mt-1">
                          <span class="badge bg-success">
                            <i class="fas fa-tag me-1"></i>{{ order.discount_name }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </td>
                  
                  <td class="text-center">
                    <span class="fw-medium">{{ order.quantity || 1 }}</span>
                  </td>
                  
                  <td>
                    <div class="d-flex flex-column">
                      <span class="fw-bold text-primary">{{ formatPrice(order.amount) }} Birr</span>
                      <div v-if="order.is_discounted && order.original_price" class="mt-1">
                        <small :class="theme === 'dark' ? 'text-light' : 'text-muted'">
                          <s>{{ formatPrice(order.original_price) }} Birr</s>
                          <span class="text-success ms-2">
                            <i class="fas fa-piggy-bank me-1"></i>
                            Save {{ formatPrice(order.original_price - order.amount) }} Birr
                          </span>
                        </small>
                      </div>
                    </div>
                  </td>
                  
                  <td class="text-center">
                    <span :class="statusBadgeClass(order.status)" class="badge">
                      <i :class="statusIcon(order.status) + ' me-1'"></i>
                      {{ formatStatus(order.status) }}
                    </span>
                    <div v-if="order.status === 'cancelled' && order.cancellation_reason" class="mt-1">
                      <small :class="theme === 'dark' ? 'text-light' : 'text-muted'" class="d-block" style="max-width: 200px;">
                        <i class="fas fa-info-circle me-1"></i>
                        {{ order.cancellation_reason }}
                      </small>
                    </div>
                  </td>
                  
                  <!-- RATING COLUMN - NEW -->
                  <td class="text-center">
                    <div v-if="order.status === 'delivered'" class="rating-cell">
                      <div v-if="order.rating_submitted" class="rating-submitted">
                        <div class="stars-display">
                          <span v-for="star in 5" :key="star" class="star">
                            <i :class="star <= (order.rating?.rating || 0) ? 'fas fa-star text-warning' : 'far fa-star text-muted'"></i>
                          </span>
                        </div>
                        <small class="text-success d-block mt-1">
                          <i class="fas fa-check-circle"></i> Rated
                        </small>
                        <button @click="openRatingModal(order)" class="btn btn-sm btn-link text-warning mt-1 p-0">
                          <i class="fas fa-edit"></i> Edit
                        </button>
                      </div>
                      <div v-else class="rating-prompt">
                        <button @click="openRatingModal(order)" class="btn btn-sm btn-outline-warning">
                          <i class="fas fa-star me-1"></i> Rate Vendor
                        </button>
                        <small class="text-muted d-block mt-1">Share your experience</small>
                      </div>
                    </div>
                    <div v-else-if="order.status === 'cancelled'" class="text-muted">
                      <small>Not applicable</small>
                    </div>
                    <div v-else class="text-muted">
                      <small>After delivery</small>
                    </div>
                  </td>
                  
                  <td class="text-center">
                    <div class="d-flex justify-content-center gap-1">
                      <button @click="viewOrderDetails(order)" 
                              class="btn btn-sm btn-outline-primary"
                              title="View Order Details">
                        <i class="fas fa-eye"></i>
                      </button>
                      
                      <button @click="openChatWithVendor(order)"
                              class="btn btn-sm btn-outline-info"
                              :class="{'btn-outline-warning': order.status === 'cancelled'}"
                              :title="order.status === 'cancelled' ? 'Chat about cancelled order' : 'Chat with Vendor'">
                        <i class="fas fa-comments"></i>
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        
        <!-- Table Footer -->
        <div v-if="orders.length > 0" class="card-footer border-0" :class="theme === 'dark' ? 'bg-dark' : 'bg-white'">
          <div class="d-flex justify-content-between align-items-center">
            <div :class="theme === 'dark' ? 'text-light' : 'text-muted'">
              Showing {{ orders.length }} orders
            </div>
            <div class="text-end">
              <div class="fw-bold text-primary">
                Total Spent: {{ formatPrice(totalSpent) }} Birr
              </div>
              <div v-if="totalSavings > 0" class="text-success small">
                <i class="fas fa-piggy-bank me-1"></i>
                Total Savings: {{ formatPrice(totalSavings) }} Birr
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Order Details Modal -->
      <div v-if="selectedOrder" class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5)">
        <div class="modal-dialog modal-lg modal-dialog-centered">
          <div class="modal-content border-0 shadow" :class="theme === 'dark' ? 'bg-dark text-light' : ''">
            <div class="modal-header border-bottom" :class="theme === 'dark' ? 'border-secondary' : ''">
              <div>
                <h5 class="modal-title fw-bold">Order #{{ selectedOrder.order_number || selectedOrder.id }}</h5>
                <p :class="theme === 'dark' ? 'text-light' : 'text-muted'" class="mb-0 small">{{ formatDate(selectedOrder.created_at) }}</p>
              </div>
              <button type="button" class="btn-close" @click="closeOrderDetails" :class="theme === 'dark' ? 'btn-close-white' : ''"></button>
            </div>
            
            <div class="modal-body">
              <div class="row">
                <!-- Order Status -->
                <div class="col-12 mb-4">
                  <div class="card border" :class="theme === 'dark' ? 'border-secondary bg-dark' : ''">
                    <div class="card-body">
                      <div class="d-flex justify-content-between align-items-center">
                        <div>
                          <h6 class="fw-bold mb-1">Order Status</h6>
                          <p :class="theme === 'dark' ? 'text-light' : 'text-muted'" class="small mb-0">Track your order progress</p>
                        </div>
                        <span :class="statusBadgeClass(selectedOrder.status)" class="badge">
                          {{ formatStatus(selectedOrder.status) }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
                
                <!-- VENDOR RATING SECTION - NEW -->
                <div v-if="selectedOrder.status === 'delivered'" class="col-12 mb-4">
                  <div class="card border border-warning" :class="theme === 'dark' ? 'border-warning bg-dark' : ''">
                    <div class="card-body">
                      <div class="d-flex align-items-start">
                        <div class="rating-icon me-3">
                          <i class="fas fa-star text-warning fa-2x"></i>
                        </div>
                        <div class="flex-grow-1">
                          <h6 class="fw-bold mb-2">Rate Your Experience</h6>
                          <p class="small mb-3" :class="theme === 'dark' ? 'text-light' : 'text-muted'">
                            How was your experience with {{ selectedOrder.vendor_name || 'this vendor' }}?
                          </p>
                          
                          <div v-if="selectedOrder.rating_submitted" class="rating-summary">
                            <div class="stars-display mb-2">
                              <span v-for="star in 5" :key="star" class="star fs-5">
                                <i :class="star <= (selectedOrder.rating?.rating || 0) ? 'fas fa-star text-warning' : 'far fa-star text-muted'"></i>
                              </span>
                              <span class="ms-2 fw-bold">{{ selectedOrder.rating?.rating || 0 }}/5</span>
                            </div>
                            <p v-if="selectedOrder.rating?.review" class="fst-italic mb-2">
                              "{{ selectedOrder.rating.review }}"
                            </p>
                            <small class="text-muted">
                              Rated on {{ formatDate(selectedOrder.rating?.created_at) }}
                              <span v-if="selectedOrder.rating?.is_edited" class="ms-2">(edited)</span>
                            </small>
                            <div class="mt-2">
                              <button @click="openRatingModal(selectedOrder)" class="btn btn-sm btn-outline-warning">
                                <i class="fas fa-edit me-1"></i> Edit Rating
                              </button>
                            </div>
                          </div>
                          
                          <div v-else>
                            <button @click="openRatingModal(selectedOrder)" class="btn btn-warning">
                              <i class="fas fa-star me-2"></i>Rate This Vendor
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                
                <!-- Product Information -->
                <div class="col-12 mb-4">
                  <div class="card border" :class="theme === 'dark' ? 'border-secondary bg-dark' : ''">
                    <div class="card-body">
                      <h6 class="fw-bold mb-3">
                        <i class="fas fa-box me-2"></i>Product Information
                      </h6>
                      <div class="row align-items-center">
                        <div class="col-md-3 mb-3">
                          <div class="product-image-lg">
                            <img :src="getProductImage(selectedOrder.product_image)" 
                                 :alt="selectedOrder.product_name"
                                 class="img-fluid rounded"
                                 @error="handleImageError">
                          </div>
                        </div>
                        <div class="col-md-9">
                          <h5 class="fw-bold mb-2">{{ selectedOrder.product_name }}</h5>
                          
                          <div v-if="selectedOrder.is_discounted" class="mb-3">
                            <div class="alert alert-success">
                              <div class="d-flex align-items-center">
                                <i class="fas fa-tag me-3 fa-lg"></i>
                                <div>
                                  <strong>Discount Applied: {{ selectedOrder.discount_name || 'Special Discount' }}</strong>
                                  <div class="mt-1">
                                    <span :class="theme === 'dark' ? 'text-light' : 'text-muted'">Original Price: </span>
                                    <s :class="theme === 'dark' ? 'text-light' : 'text-muted'">{{ formatPrice(selectedOrder.original_price) }} Birr</s>
                                    <span class="text-success ms-3">
                                      <i class="fas fa-piggy-bank me-1"></i>
                                      You saved {{ formatPrice(selectedOrder.original_price - selectedOrder.amount) }} Birr
                                    </span>
                                  </div>
                                </div>
                              </div>
                            </div>
                          </div>
                          
                          <div class="row">
                            <div class="col-md-6">
                              <div class="mb-3">
                                <label :class="theme === 'dark' ? 'text-light' : 'text-muted'" class="small">Quantity</label>
                                <div class="fw-bold">{{ selectedOrder.quantity || 1 }}</div>
                              </div>
                            </div>
                            <div class="col-md-6">
                              <div class="mb-3">
                                <label :class="theme === 'dark' ? 'text-light' : 'text-muted'" class="small">Unit Price</label>
                                <div class="fw-bold">{{ formatPrice(selectedOrder.amount / (selectedOrder.quantity || 1)) }} Birr</div>
                              </div>
                            </div>
                            <div class="col-12">
                              <div class="p-3 rounded" :class="theme === 'dark' ? 'bg-secondary' : 'bg-light'">
                                <label :class="theme === 'dark' ? 'text-light' : 'text-muted'" class="small">Total Amount Paid</label>
                                <div class="fw-bold text-primary fs-4">{{ formatPrice(selectedOrder.amount) }} Birr</div>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                
                <!-- Shipping Information -->
                <div class="col-12 mb-4">
                  <div class="card border" :class="theme === 'dark' ? 'border-secondary bg-dark' : ''">
                    <div class="card-body">
                      <h6 class="fw-bold mb-3">
                        <i class="fas fa-truck me-2"></i>Shipping Information
                      </h6>
                      <div class="mb-3">
                        <label :class="theme === 'dark' ? 'text-light' : 'text-muted'" class="small">Shipping Address</label>
                        <div class="p-3 rounded" :class="theme === 'dark' ? 'bg-secondary' : 'bg-light'">
                          <i class="fas fa-map-marker-alt me-2"></i>
                          {{ selectedOrder.shipment_address || 'No address provided' }}
                        </div>
                      </div>
                      
                      <div v-if="selectedOrder.tracking_number" class="mt-3">
                        <label :class="theme === 'dark' ? 'text-light' : 'text-muted'" class="small">Tracking Number</label>
                        <div class="input-group">
                          <input type="text" class="form-control" :value="selectedOrder.tracking_number" readonly :class="theme === 'dark' ? 'bg-secondary border-secondary text-light' : ''">
                          <button @click="copyTrackingNumber" class="btn btn-outline-secondary" type="button" :class="theme === 'dark' ? 'border-secondary text-light' : ''">
                            <i class="fas fa-copy"></i>
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                
                <!-- Payment Information -->
                <div v-if="selectedOrder.payment_image" class="col-12">
                  <div class="card border" :class="theme === 'dark' ? 'border-secondary bg-dark' : ''">
                    <div class="card-body">
                      <h6 class="fw-bold mb-3">
                        <i class="fas fa-receipt me-2"></i>Payment Information
                      </h6>
                      <div class="text-center">
                        <div class="mb-3">
                          <img :src="getPaymentImage(selectedOrder.payment_image)" 
                               alt="Payment Proof"
                               class="img-fluid rounded border"
                               style="max-height: 300px;" :class="theme === 'dark' ? 'border-secondary' : ''">
                        </div>
                        <button @click="downloadPaymentProof(selectedOrder)" 
                                class="btn btn-outline-success" :class="theme === 'dark' ? 'border-success' : ''">
                          <i class="fas fa-download me-2"></i>Download Payment Proof
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="modal-footer border-top" :class="theme === 'dark' ? 'border-secondary' : ''">
              <button type="button" class="btn btn-secondary" @click="closeOrderDetails">Close</button>
              <button @click="openChatFromModal(selectedOrder)"
                      class="btn btn-info"
                      :class="{'btn-warning': selectedOrder.status === 'cancelled'}">
                <i class="fas fa-comments me-2"></i>
                {{ selectedOrder.status === 'cancelled' ? 'Chat about Cancelled Order' : 'Chat with Vendor' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- RATING MODAL - NEW -->
      <div v-if="showRatingModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5)">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 shadow" :class="theme === 'dark' ? 'bg-dark text-light' : ''">
            <div class="modal-header bg-warning text-dark border-bottom-0">
              <h5 class="modal-title fw-bold">
                <i class="fas fa-star me-2"></i>
                {{ ratingToEdit ? 'Edit Your Rating' : 'Rate Vendor' }}
              </h5>
              <button type="button" class="btn-close" @click="closeRatingModal" :class="theme === 'dark' ? 'btn-close-white' : ''"></button>
            </div>
            
            <div class="modal-body">
              <div v-if="ratingOrder" class="text-center mb-4">
                <div class="product-thumb-lg mx-auto mb-3">
                  <img :src="getProductImage(ratingOrder.product_image)" 
                       :alt="ratingOrder.product_name"
                       class="rounded border"
                       style="width: 100px; height: 100px; object-fit: cover;">
                </div>
                <h6 class="fw-bold">{{ ratingOrder.product_name }}</h6>
                <p class="text-muted mb-0">
                  Vendor: <strong>{{ ratingOrder.vendor_name || 'Vendor' }}</strong>
                </p>
                <p class="text-muted small">
                  Order #{{ ratingOrder.order_number || ratingOrder.id }}
                </p>
              </div>

              <div class="rating-section text-center mb-4">
                <label class="form-label fw-bold d-block">Your Rating</label>
                <div class="star-rating">
                  <span 
                    v-for="star in 5" 
                    :key="star"
                    @click="ratingForm.rating = star"
                    @mouseenter="hoverRating = star"
                    @mouseleave="hoverRating = 0"
                    class="star-rating-btn"
                    :class="{
                      'active': star <= (hoverRating || ratingForm.rating),
                      'text-warning': star <= (hoverRating || ratingForm.rating),
                      'text-muted': star > (hoverRating || ratingForm.rating)
                    }"
                  >
                    <i :class="star <= (hoverRating || ratingForm.rating) ? 'fas fa-star' : 'far fa-star'"></i>
                  </span>
                </div>
                <div class="rating-label mt-2">
                  <span class="badge bg-warning text-dark">{{ getRatingLabel(ratingForm.rating) }}</span>
                </div>
                <div v-if="ratingForm.errors.rating" class="text-danger small mt-1">
                  {{ ratingForm.errors.rating }}
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-bold">Write a Review (Optional)</label>
                <textarea 
                  v-model="ratingForm.review" 
                  class="form-control" 
                  rows="3"
                  placeholder="Share your experience with this vendor..."
                  :class="{'is-invalid': ratingForm.errors.review, 'bg-dark text-light': theme === 'dark'}"
                ></textarea>
                <div class="d-flex justify-content-between mt-1">
                  <small class="text-muted">Your feedback helps other customers</small>
                  <small class="text-muted">{{ ratingForm.review?.length || 0 }}/500</small>
                </div>
                <div v-if="ratingForm.errors.review" class="text-danger small mt-1">
                  {{ ratingForm.errors.review }}
                </div>
              </div>

              <div class="alert alert-info small">
                <i class="fas fa-info-circle me-2"></i>
                Your rating will be visible to the vendor and help other customers make informed decisions.
              </div>
            </div>
            
            <div class="modal-footer border-top-0">
              <button type="button" class="btn btn-light" @click="closeRatingModal">
                Cancel
              </button>
              <button 
                type="button" 
                class="btn btn-warning"
                @click="submitRating"
                :disabled="ratingForm.processing || ratingForm.rating === 0"
              >
                <span v-if="ratingForm.processing" class="spinner-border spinner-border-sm me-2"></span>
                <i v-else class="fas fa-star me-2"></i>
                {{ ratingToEdit ? 'Update Rating' : 'Submit Rating' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Cancel Order Modal -->
      <div v-if="showCancelModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5)">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 shadow" :class="theme === 'dark' ? 'bg-dark text-light' : ''">
            <div class="modal-header border-bottom" :class="theme === 'dark' ? 'border-secondary' : ''">
              <h5 class="modal-title fw-bold">Cancel Order</h5>
              <button type="button" class="btn-close" @click="closeCancelModal" :class="theme === 'dark' ? 'btn-close-white' : ''"></button>
            </div>
            
            <div class="modal-body">
              <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Are you sure you want to cancel this order?
              </div>
              
              <div class="mb-3">
                <label class="form-label fw-bold">Reason for Cancellation</label>
                <textarea v-model="cancellationReason" 
                          class="form-control"
                          rows="3"
                          placeholder="Please provide a reason for cancellation..."
                          required :class="theme === 'dark' ? 'bg-secondary border-secondary text-light' : ''"></textarea>
              </div>
            </div>
            
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="closeCancelModal">Keep Order</button>
              <button type="button" class="btn btn-danger" 
                      @click="confirmCancelOrder"
                      :disabled="!cancellationReason.trim()">
                <i class="fas fa-times me-2"></i>Cancel Order
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import axios from 'axios'

const props = defineProps({
  orders: {
    type: Array,
    default: () => []
  },
  user: {
    type: Object,
    required: true
  }
})

const selectedOrder = ref(null)
const showCancelModal = ref(false)
const cancellationReason = ref('')
const orderToCancel = ref(null)
const theme = ref('light')

// RATING SYSTEM - NEW
const showRatingModal = ref(false)
const ratingOrder = ref(null)
const ratingToEdit = ref(null)
const hoverRating = ref(0)

const ratingForm = useForm({
  rating: 0,
  review: ''
})

// Theme handling
const initTheme = () => {
  const savedTheme = localStorage.getItem('theme') || 'light'
  theme.value = savedTheme
  applyTheme(savedTheme)
  
  window.addEventListener('theme-changed', (event) => {
    const newTheme = event.detail.theme
    theme.value = newTheme
    applyTheme(newTheme)
  })
}

const applyTheme = (themeMode) => {
  const html = document.documentElement
  html.setAttribute('data-theme', themeMode)
}

const themeClass = computed(() => {
  return theme.value === 'dark' ? 'dark-theme' : 'light-theme'
})

onMounted(() => {
  initTheme()
  
  // Enhance orders with rating data
  props.orders.forEach(order => {
    if (order.rating) {
      order.rating_submitted = true
    } else {
      order.rating_submitted = false
    }
    order.can_rate = order.status === 'delivered' && !order.rating_submitted
  })
})

// Computed Properties
const totalSpent = computed(() => {
  return props.orders
    .filter(order => order.status !== 'cancelled')
    .reduce((sum, order) => sum + parseFloat(order.amount || 0), 0)
})

const totalSavings = computed(() => {
  return props.orders
    .filter(order => order.status !== 'cancelled' && order.is_discounted && order.original_price)
    .reduce((sum, order) => {
      const savings = parseFloat(order.original_price || 0) - parseFloat(order.amount || 0)
      return sum + (savings > 0 ? savings : 0)
    }, 0)
})

// Helper Methods
const formatPrice = (price) => {
  if (!price) return '0'
  const num = parseFloat(price)
  return num.toLocaleString('en-US')
}

const formatDate = (date) => {
  if (!date) return 'N/A'
  return new Date(date).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric'
  })
}

const formatStatus = (status) => {
  const statusMap = {
    'pending': 'Pending',
    'processing': 'Processing',
    'shipped': 'Shipped',
    'delivered': 'Delivered',
    'cancelled': 'Cancelled'
  }
  return statusMap[status] || status
}

const statusBadgeClass = (status) => {
  const classes = {
    'pending': 'bg-warning text-dark',
    'processing': 'bg-info text-white',
    'shipped': 'bg-primary text-white',
    'delivered': 'bg-success text-white',
    'cancelled': 'bg-danger text-white'
  }
  return classes[status] || 'bg-secondary text-white'
}

const statusIcon = (status) => {
  const icons = {
    'pending': 'fas fa-clock',
    'processing': 'fas fa-cog',
    'shipped': 'fas fa-truck',
    'delivered': 'fas fa-check-circle',
    'cancelled': 'fas fa-times-circle'
  }
  return icons[status] || 'fas fa-question-circle'
}

const getProductImage = (imagePath) => {
  if (!imagePath) return 'https://placehold.co/400x300/e0e7ff/667eea?text=Product'
  if (imagePath.startsWith('http')) return imagePath
  if (imagePath.startsWith('storage/')) return `/${imagePath}`
  return `/storage/${imagePath}`
}

const getPaymentImage = (imagePath) => {
  return getProductImage(imagePath)
}

const handleImageError = (event) => {
  event.target.src = 'https://placehold.co/400x300/e0e7ff/667eea?text=Product'
}

// Order Actions
const viewOrderDetails = (order) => {
  selectedOrder.value = order
}

const closeOrderDetails = () => {
  selectedOrder.value = null
}

const openChatWithVendor = (order) => {
  router.get(route('messages.show', { shipment: order.id }), {
    order_id: order.id,
    vendor_id: order.vendor_id,
    product_name: order.product_name
  })
}

const openChatFromModal = (order) => {
  closeOrderDetails()
  openChatWithVendor(order)
}

const openCancelModal = (order) => {
  orderToCancel.value = order
  showCancelModal.value = true
}

const closeCancelModal = () => {
  showCancelModal.value = false
  cancellationReason.value = ''
  orderToCancel.value = null
}

const confirmCancelOrder = async () => {
  if (!orderToCancel.value || !cancellationReason.value.trim()) return

  try {
    await router.post(`/orders/${orderToCancel.value.id}/cancel`, {
      cancellation_reason: cancellationReason.value
    }, {
      preserveScroll: true,
      onSuccess: () => {
        closeCancelModal()
        setTimeout(() => {
          router.reload({ preserveScroll: true })
        }, 500)
      }
    })
  } catch (error) {
    alert('Error cancelling order.')
  }
}

const copyTrackingNumber = () => {
  if (selectedOrder.value?.tracking_number) {
    navigator.clipboard.writeText(selectedOrder.value.tracking_number)
    alert('Tracking number copied to clipboard!')
  }
}

const downloadPaymentProof = (order) => {
  if (order.payment_image) {
    const link = document.createElement('a')
    link.href = getPaymentImage(order.payment_image)
    link.download = `payment-proof-${order.order_number || order.id}.jpg`
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
  }
}

// ============================================
// RATING SYSTEM - NEW METHODS
// ============================================

const getRatingLabel = (rating) => {
  const labels = {
    1: 'Poor',
    2: 'Fair',
    3: 'Good',
    4: 'Very Good',
    5: 'Excellent'
  }
  return labels[rating] || 'Select rating'
}

const openRatingModal = async (order) => {
  ratingOrder.value = order
  
  // Check if rating already exists
  if (order.rating) {
    ratingToEdit.value = order.rating
    ratingForm.rating = order.rating.rating
    ratingForm.review = order.rating.review || ''
  } else {
    ratingToEdit.value = null
    ratingForm.rating = 0
    ratingForm.review = ''
  }
  
  ratingForm.clearErrors()
  showRatingModal.value = true
}

const closeRatingModal = () => {
  showRatingModal.value = false
  ratingOrder.value = null
  ratingToEdit.value = null
  ratingForm.reset()
  ratingForm.clearErrors()
  hoverRating.value = 0
}

const submitRating = async () => {
  if (!ratingOrder.value || ratingForm.rating === 0) {
    ratingForm.errors.rating = 'Please select a rating'
    return
  }

  const orderId = ratingOrder.value.id
  const url = ratingToEdit.value 
    ? `/ratings/${ratingToEdit.value.id}` 
    : `/orders/${orderId}/rating`

  const method = ratingToEdit.value ? 'put' : 'post'

  ratingForm[method](url, {
    preserveScroll: true,
    onSuccess: () => {
      closeRatingModal()
      router.reload({ preserveScroll: true })
      
      // Show success message
      alert(ratingToEdit.value ? 'Rating updated successfully!' : 'Thank you for rating this vendor!')
    },
    onError: (errors) => {
      console.error('Rating error:', errors)
    }
  })
}

// Load rating data for orders
const loadOrderRatings = async () => {
  // This would be called if you need to fetch ratings separately
}
</script>

<style scoped>
/* ALL YOUR EXISTING STYLES PLUS NEW RATING STYLES BELOW */

/* Rating Styles */
.rating-cell {
  min-width: 120px;
}

.stars-display {
  display: flex;
  justify-content: center;
  gap: 2px;
}

.star-rating {
  display: flex;
  justify-content: center;
  gap: 8px;
  font-size: 2rem;
}

.star-rating-btn {
  cursor: pointer;
  transition: all 0.2s ease;
}

.star-rating-btn:hover {
  transform: scale(1.2);
}

.rating-submitted {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.rating-prompt {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.rating-icon {
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.product-thumb-lg {
  width: 100px;
  height: 100px;
  border-radius: 8px;
  overflow: hidden;
}

/* Dark theme adjustments */
.dark-theme .star-rating-btn.text-muted {
  color: #64748b !important;
}

.dark-theme .bg-warning {
  background: linear-gradient(135deg, #f59e0b, #d97706) !important;
}

/* Theme variables */
.light-theme {
  background-color: #f8f9fa !important;
  color: #212529 !important;
}

.dark-theme {
  background-color: #121212 !important;
  color: #f8f9fa !important;
}

/* ... REST OF YOUR EXISTING STYLES ... */

/* Theme variables */
.light-theme {
  background-color: #f8f9fa !important;
  color: #212529 !important;
}

.dark-theme {
  background-color: #121212 !important;
  color: #f8f9fa !important;
}

.light-theme .container-fluid {
  background-color: #f8f9fa;
}

.dark-theme .container-fluid {
  background-color: #121212;
}

.light-theme .card {
  background: white;
}

.dark-theme .card {
  background: #1e1e1e;
  border-color: #444;
}

.light-theme .table {
  color: #212529;
}

.dark-theme .table {
  color: #f8f9fa;
}

.light-theme .table thead th {
  background-color: #f8f9fa;
}

.dark-theme .table thead th {
  background-color: #2d2d2d;
  border-color: #444;
  color: #f8f9fa;
}

.light-theme .table tbody tr {
  background-color: white;
}

.dark-theme .table tbody tr {
  background-color: #1e1e1e;
  border-color: #444;
}

.light-theme .order-row:hover {
  background-color: #f8f9fa;
}

.dark-theme .order-row:hover {
  background-color: #2d2d2d;
}

.light-theme .table tbody tr:hover {
  background-color: #f8f9fa;
}

.dark-theme .table tbody tr:hover {
  background-color: #2d2d2d;
}

.light-theme .modal-content {
  background: white;
  color: #212529;
}

.dark-theme .modal-content {
  background: #1e1e1e;
  color: #f8f9fa;
}

.light-theme .bg-light {
  background-color: #f8f9fa !important;
}

.dark-theme .bg-light {
  background-color: #2d2d2d !important;
}

.light-theme .text-muted {
  color: #6c757d !important;
}

.dark-theme .text-muted {
  color: #adb5bd !important;
}

.light-theme .border {
  border-color: #dee2e6 !important;
}

.dark-theme .border {
  border-color: #444 !important;
}

.light-theme .border-bottom {
  border-bottom-color: #dee2e6 !important;
}

.dark-theme .border-bottom {
  border-bottom-color: #444 !important;
}

.light-theme .border-top {
  border-top-color: #dee2e6 !important;
}

.dark-theme .border-top {
  border-top-color: #444 !important;
}

/* Base styles */
.order-row {
  transition: background-color 0.2s;
}

.product-thumb {
  width: 60px;
  height: 60px;
  border-radius: 6px;
  overflow: hidden;
}

.product-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.product-image-lg {
  width: 100%;
  max-height: 200px;
  overflow: hidden;
  border-radius: 8px;
}

.product-image-lg img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.badge {
  padding: 8px 12px;
  border-radius: 20px;
  font-size: 0.85rem;
}

.table thead th {
  font-weight: 600;
  text-transform: uppercase;
  font-size: 0.85rem;
  letter-spacing: 0.5px;
}

.modal-content {
  border-radius: 12px;
}

.modal-header {
  padding: 1.5rem;
}

.modal-body {
  padding: 1.5rem;
}

.modal-footer {
  padding: 1rem 1.5rem;
}

.btn-sm {
  padding: 0.25rem 0.5rem;
  font-size: 0.875rem;
}

.d-flex.gap-1 > * {
  margin-right: 0.25rem;
}

@media (max-width: 768px) {
  .table-responsive {
    font-size: 0.9rem;
  }
  
  .product-thumb {
    width: 50px;
    height: 50px;
  }
  
  .badge {
    padding: 6px 10px;
    font-size: 0.8rem;
  }
  
  .btn-sm {
    padding: 0.2rem 0.4rem;
    font-size: 0.8rem;
  }
}
</style>