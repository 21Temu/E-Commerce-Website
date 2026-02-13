<template>
  <div class="promotion-detail-page bg-light">
    <!-- Hero Section with Parallax -->
    <section class="hero-section position-relative overflow-hidden bg-gradient-premium">
      <div class="container position-relative py-5" style="z-index: 2;">
        <div class="row">
          <div class="col-12">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
              <ol class="breadcrumb">
                <li class="breadcrumb-item">
                  <a href="/" class="text-white-50 text-decoration-none">Home</a>
                </li>
                <li class="breadcrumb-item">
                  <a href="/promotions" class="text-white-50 text-decoration-none">Promotions</a>
                </li>
                <li class="breadcrumb-item active text-white" aria-current="page">Deal Details</li>
              </ol>
            </nav>
          </div>
        </div>
      </div>
      
      <!-- Decorative Elements -->
      <div class="floating-shape shape-1"></div>
      <div class="floating-shape shape-2"></div>
      <div class="floating-shape shape-3"></div>
      
      <!-- Wave Divider -->
      <div class="wave-divider">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 120">
          <path fill="#ffffff" fill-opacity="1" d="M0,64L48,74.7C96,85,192,107,288,106.7C384,107,480,85,576,74.7C672,64,768,64,864,74.7C960,85,1056,107,1152,112C1248,117,1344,107,1392,101.3L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
        </svg>
      </div>
    </section>

    <div class="container py-5">
      <!-- Loading State -->
      <div v-if="loading" class="row justify-content-center py-5">
        <div class="col-12 text-center py-5">
          <div class="premium-loader">
            <div class="spinner-border text-gold" role="status" style="width: 4rem; height: 4rem;">
              <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-4 text-secondary fs-5">Loading premium deal...</p>
          </div>
        </div>
      </div>

      <!-- Error State -->
      <div v-else-if="error" class="row justify-content-center py-5">
        <div class="col-lg-6 col-md-8">
          <div class="error-card bg-white rounded-4 shadow-lg p-5 text-center">
            <div class="error-icon mb-4">
              <div class="bg-gradient-soft rounded-circle d-inline-flex p-4">
                <i class="fas fa-exclamation-triangle fa-4x text-gold"></i>
              </div>
            </div>
            <h2 class="display-6 fw-bold mb-3">Oops! Deal Not Found</h2>
            <p class="text-secondary mb-4 fs-5">{{ error }}</p>
            <a href="/promotions" class="btn btn-gold-gradient btn-lg rounded-pill px-5 py-3">
              <i class="fas fa-arrow-left me-2"></i>Browse All Deals
            </a>
          </div>
        </div>
      </div>

      <!-- Promotion Content -->
      <div v-else class="row g-5">
        <!-- Main Content Column -->
        <div class="col-lg-8">
          <!-- Promotion Card -->
          <div class="promotion-card bg-white rounded-4 shadow-lg overflow-hidden mb-4">
            <!-- Gallery Section -->
            <div class="gallery-section position-relative">
              <div id="promotionGallery" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                  <div class="carousel-item active">
                    <div class="gallery-image-wrapper">
                      <img 
                        :src="promotion.image || 'https://via.placeholder.com/1200x600?text=Special+Promotion'"
                        :alt="promotion.description"
                        class="d-block w-100"
                        style="height: 500px; object-fit: cover;"
                      >
                      <div class="gallery-overlay"></div>
                    </div>
                  </div>
                  
                  <!-- FIXED: v-if and v-for on separate elements -->
                  <template v-if="promotion.product?.additional_images && promotion.product.additional_images.length > 0">
                    <div 
                      v-for="(img, index) in promotion.product.additional_images" 
                      :key="index" 
                      class="carousel-item"
                    >
                      <div class="gallery-image-wrapper">
                        <img 
                          :src="img.url"
                          :alt="`Promotion image ${index + 2}`"
                          class="d-block w-100"
                          style="height: 500px; object-fit: cover;"
                        >
                        <div class="gallery-overlay"></div>
                      </div>
                    </div>
                  </template>
                </div>
                
                <!-- Carousel Controls -->
                <button class="carousel-control-prev" type="button" data-bs-target="#promotionGallery" data-bs-slide="prev">
                  <span class="carousel-control-prev-icon bg-gold rounded-circle p-3" aria-hidden="true"></span>
                  <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#promotionGallery" data-bs-slide="next">
                  <span class="carousel-control-next-icon bg-gold rounded-circle p-3" aria-hidden="true"></span>
                  <span class="visually-hidden">Next</span>
                </button>
                
                <!-- Badges -->
                <div class="position-absolute top-0 start-0 m-4 d-flex gap-2">
                  <span class="badge bg-gradient-gold text-white px-4 py-3 rounded-pill shadow">
                    <i class="fas fa-tag me-2"></i>{{ promotion.category_name }}
                  </span>
                  <span :class="promotion.status_badge + ' px-4 py-3 rounded-pill shadow'">
                    <i :class="getStatusIcon(promotion.status)" class="me-2"></i>{{ promotion.status }}
                  </span>
                </div>
                
                <!-- Expiry Badge -->
                <div v-if="promotion.expired_at" class="position-absolute top-0 end-0 m-4">
                  <span class="badge bg-danger text-white px-4 py-3 rounded-pill shadow">
                    <i class="fas fa-hourglass-half me-2"></i>Ends: {{ promotion.expired_at }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Content Section -->
            <div class="p-5">
              <!-- Meta Info -->
              <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                <div class="d-flex align-items-center">
                  <div class="vendor-avatar me-2">
                    <div class="bg-gradient-gold rounded-circle d-flex align-items-center justify-content-center" 
                         style="width: 48px; height: 48px;">
                      <span class="text-white fw-bold fs-5">{{ promotion.user_name?.charAt(0) || 'U' }}</span>
                    </div>
                  </div>
                  <div>
                    <h6 class="fw-bold mb-1">{{ promotion.user_name }}</h6>
                    <div class="d-flex align-items-center">
                      <i class="fas fa-star text-warning small me-1"></i>
                      <span class="text-secondary small">4.8 (128 reviews)</span>
                    </div>
                  </div>
                </div>
                <div class="ms-auto d-flex gap-2">
                  <button class="btn btn-light rounded-circle p-3" @click="toggleWishlist">
                    <i class="far fa-heart text-gold"></i>
                  </button>
                  <button class="btn btn-light rounded-circle p-3" @click="toggleShare">
                    <i class="fas fa-share-alt text-gold"></i>
                  </button>
                </div>
              </div>

              <!-- Title & Description -->
              <h1 class="display-6 fw-bold mb-4 text-dark">
                Special Limited Time Offer
              </h1>
              
              <div class="description-box bg-light-soft rounded-4 p-4 mb-5">
                <p class="text-secondary mb-0 fs-5 lh-base">
                  {{ promotion.description }}
                </p>
              </div>

              <!-- Product Details -->
              <div v-if="promotion.product" class="product-details-section mb-5">
                <h3 class="h5 fw-bold mb-4 d-flex align-items-center">
                  <span class="bg-gradient-gold rounded-circle d-inline-flex p-2 me-3">
                    <i class="fas fa-box text-white"></i>
                  </span>
                  Product Information
                </h3>
                
                <div class="row g-4">
                  <div class="col-md-6">
                    <div class="info-card bg-white border border-light rounded-4 p-4">
                      <div class="d-flex align-items-center mb-3">
                        <div class="info-icon bg-light-gold rounded-circle p-3 me-3">
                          <i class="fas fa-cube text-gold"></i>
                        </div>
                        <div>
                          <small class="text-secondary d-block">Product Name</small>
                          <span class="fw-bold text-dark">{{ promotion.product.product_name || 'N/A' }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="col-md-6">
                    <div class="info-card bg-white border border-light rounded-4 p-4">
                      <div class="d-flex align-items-center mb-3">
                        <div class="info-icon bg-light-gold rounded-circle p-3 me-3">
                          <i class="fas fa-tag text-gold"></i>
                        </div>
                        <div>
                          <small class="text-secondary d-block">Price</small>
                          <span class="fw-bold text-gold fs-4">₱{{ formatPrice(promotion.product.price) }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="col-md-6">
                    <div class="info-card bg-white border border-light rounded-4 p-4">
                      <div class="d-flex align-items-center mb-3">
                        <div class="info-icon bg-light-gold rounded-circle p-3 me-3">
                          <i class="fas fa-boxes text-gold"></i>
                        </div>
                        <div>
                          <small class="text-secondary d-block">Stock Available</small>
                          <span class="fw-bold text-dark">{{ promotion.product.stock_quantity || 0 }} units</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="col-md-6">
                    <div class="info-card bg-white border border-light rounded-4 p-4">
                      <div class="d-flex align-items-center mb-3">
                        <div class="info-icon bg-light-gold rounded-circle p-3 me-3">
                          <i class="fas fa-folder text-gold"></i>
                        </div>
                        <div>
                          <small class="text-secondary d-block">Category</small>
                          <span class="fw-bold text-dark">{{ promotion.product.category?.category_name || 'N/A' }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Payment Proof -->
              <div v-if="promotion.payment_proof" class="payment-proof-section">
                <div class="bg-gradient-soft-gold rounded-4 p-4">
                  <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                      <div class="bg-white rounded-circle p-3 me-3">
                        <i class="fas fa-check-circle fa-2x text-gold"></i>
                      </div>
                      <div>
                        <h4 class="h6 fw-bold mb-1">✓ Verified Promotion</h4>
                        <p class="text-secondary small mb-0">This deal is verified with payment proof</p>
                      </div>
                    </div>
                    <a :href="promotion.payment_proof" target="_blank" class="btn btn-outline-gold rounded-pill px-4">
                      <i class="fas fa-eye me-2"></i>View Proof
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Sidebar Column -->
        <div class="col-lg-4">
          <!-- Sticky Sidebar -->
          <div class="sticky-sidebar" style="top: 100px;">
            <!-- Deal Info Card -->
            <div class="deal-info-card bg-white rounded-4 shadow-lg p-4 mb-4">
              <h3 class="h5 fw-bold mb-4 d-flex align-items-center">
                <span class="bg-gradient-gold rounded-circle d-inline-flex p-2 me-3">
                  <i class="fas fa-info text-white"></i>
                </span>
                Deal Information
              </h3>
              
              <div class="deal-info-list">
                <div class="d-flex justify-content-between align-items-center py-3 border-bottom border-light">
                  <span class="text-secondary">
                    <i class="fas fa-circle me-2 text-gold" style="font-size: 8px;"></i>Status
                  </span>
                  <span :class="promotion.status_badge + ' px-3 py-2 rounded-pill fw-semibold'">
                    {{ promotion.status }}
                  </span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center py-3 border-bottom border-light">
                  <span class="text-secondary">
                    <i class="fas fa-circle me-2 text-gold" style="font-size: 8px;"></i>Published
                  </span>
                  <span class="fw-semibold text-dark">{{ promotion.published_at || 'Today' }}</span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center py-3 border-bottom border-light">
                  <span class="text-secondary">
                    <i class="fas fa-circle me-2 text-gold" style="font-size: 8px;"></i>Expires
                  </span>
                  <span class="fw-semibold text-danger">{{ promotion.expired_at || 'No expiration' }}</span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center py-3">
                  <span class="text-secondary">
                    <i class="fas fa-circle me-2 text-gold" style="font-size: 8px;"></i>Views
                  </span>
                  <span class="fw-semibold text-dark">
                    <i class="fas fa-eye me-1 text-gold"></i> 1.2K
                  </span>
                </div>
              </div>
            </div>

            <!-- Action Card -->
            <div class="action-card bg-white rounded-4 shadow-lg p-4 mb-4">
              <div class="text-center mb-4">
                <span class="badge bg-soft-gold text-gold px-4 py-2 rounded-pill mb-3">
                  <i class="fas fa-bolt me-2"></i>LIMITED TIME
                </span>
                <h4 class="h3 fw-bold text-dark mb-0">₱{{ formatPrice(promotion.product?.price) }}</h4>
                <p class="text-secondary small">Original price</p>
              </div>
              
              <div class="d-grid gap-3">
                <button class="btn btn-gold-gradient btn-lg rounded-pill py-3 fw-semibold">
                  <i class="fas fa-shopping-cart me-2"></i>Buy Now
                </button>
                
                <button class="btn btn-outline-gold btn-lg rounded-pill py-3 fw-semibold">
                  <i class="fas fa-comment me-2"></i>Contact Seller
                </button>
                
                <button class="btn btn-light btn-lg rounded-pill py-3">
                  <i class="fas fa-heart me-2 text-gold"></i>Save to Wishlist
                </button>
              </div>
            </div>

            <!-- Seller Card -->
            <div class="seller-card bg-white rounded-4 shadow-lg p-4 mb-4">
              <h3 class="h5 fw-bold mb-4 d-flex align-items-center">
                <span class="bg-gradient-gold rounded-circle d-inline-flex p-2 me-3">
                  <i class="fas fa-store text-white"></i>
                </span>
                Seller Information
              </h3>
              
              <div class="d-flex align-items-center mb-4">
                <div class="seller-avatar me-3">
                  <div class="bg-gradient-gold rounded-circle d-flex align-items-center justify-content-center" 
                       style="width: 64px; height: 64px;">
                    <span class="text-white fw-bold fs-3">{{ promotion.user_name?.charAt(0) || 'U' }}</span>
                  </div>
                </div>
                <div>
                  <h5 class="fw-bold mb-1">{{ promotion.user_name }}</h5>
                  <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-star text-warning me-1"></i>
                    <i class="fas fa-star text-warning me-1"></i>
                    <i class="fas fa-star text-warning me-1"></i>
                    <i class="fas fa-star text-warning me-1"></i>
                    <i class="fas fa-star-half-alt text-warning me-2"></i>
                    <span class="text-secondary">4.8</span>
                  </div>
                  <span class="badge bg-soft-success text-success rounded-pill px-3 py-2">
                    <i class="fas fa-check-circle me-1"></i>Verified Vendor
                  </span>
                </div>
              </div>
              
              <div class="seller-stats d-flex justify-content-around pt-3 border-top border-light">
                <div class="text-center">
                  <span class="fw-bold d-block">98%</span>
                  <small class="text-secondary">Positive</small>
                </div>
                <div class="text-center">
                  <span class="fw-bold d-block">128</span>
                  <small class="text-secondary">Reviews</small>
                </div>
                <div class="text-center">
                  <span class="fw-bold d-block">2 yrs</span>
                  <small class="text-secondary">Member</small>
                </div>
              </div>
            </div>

            <!-- Share Card -->
            <div class="share-card bg-white rounded-4 shadow-lg p-4">
              <h3 class="h5 fw-bold mb-4 d-flex align-items-center">
                <span class="bg-gradient-gold rounded-circle d-inline-flex p-2 me-3">
                  <i class="fas fa-share-alt text-white"></i>
                </span>
                Share This Deal
              </h3>
              
              <div class="d-flex gap-2 justify-content-between">
                <button @click="shareOnFacebook" class="btn btn-facebook flex-fill py-3 rounded-3">
                  <i class="fab fa-facebook-f me-2"></i>Facebook
                </button>
                <button @click="shareOnTwitter" class="btn btn-twitter flex-fill py-3 rounded-3">
                  <i class="fab fa-twitter me-2"></i>Twitter
                </button>
                <button @click="copyLink" class="btn btn-copy flex-fill py-3 rounded-3">
                  <i class="fas fa-link me-2"></i>Copy
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Related Promotions -->
      <div v-if="relatedPromotions.length > 0" class="row mt-5 pt-5">
        <div class="col-12">
          <div class="section-header d-flex align-items-center justify-content-between mb-5">
            <div>
              <span class="section-tagline text-gold fw-semibold mb-2 d-block">
                <i class="fas fa-bolt me-2"></i>YOU MAY ALSO LIKE
              </span>
              <h2 class="display-6 fw-bold text-dark">Similar Deals</h2>
            </div>
            <a href="/promotions" class="btn btn-outline-gold rounded-pill px-5 py-3">
              View All <i class="fas fa-arrow-right ms-2"></i>
            </a>
          </div>
          
          <div class="row g-4">
            <div v-for="related in relatedPromotions" :key="related.id" class="col-lg-4 col-md-6">
              <div class="related-card bg-white rounded-4 shadow-hover h-100" @click="viewPromotion(related.id)">
                <div class="position-relative">
                  <img 
                    :src="related.image || 'https://via.placeholder.com/400x300?text=Related+Deal'"
                    :alt="related.description"
                    class="w-100 rounded-top-4"
                    style="height: 200px; object-fit: cover;"
                  >
                  <span class="position-absolute top-0 end-0 m-3 badge bg-white text-dark shadow-sm rounded-pill px-3 py-2">
                    <i class="fas fa-tag me-1 text-gold"></i>{{ related.category_name }}
                  </span>
                </div>
                <div class="p-4">
                  <div class="d-flex align-items-center mb-3">
                    <div class="vendor-mini-avatar me-2">
                      <div class="bg-light-gold rounded-circle d-flex align-items-center justify-content-center" 
                           style="width: 32px; height: 32px;">
                        <span class="text-gold small fw-bold">{{ related.user_name?.charAt(0) }}</span>
                      </div>
                    </div>
                    <span class="small text-secondary">{{ related.user_name }}</span>
                  </div>
                  <p class="text-dark mb-3 small lh-base">
                    {{ truncateText(related.description, 80) }}
                  </p>
                  <div class="d-flex align-items-center justify-content-between">
                    <span class="text-gold fw-bold">View Deal</span>
                    <i class="fas fa-arrow-right text-gold"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'PromotionDetailPage',
  
  data() {
    return {
      promotion: {
        product: {},
        category: {},
        user: {}
      },
      relatedPromotions: [],
      loading: true,
      error: null
    };
  },

  created() {
    this.fetchPromotion();
  },

  methods: {
    async fetchPromotion() {
      this.loading = true;
      this.error = null;
      
      try {
        const promotionId = this.$route.params.id;
        const response = await axios.get(`/api/promotions/${promotionId}`);
        this.promotion = response.data;
        this.fetchRelatedPromotions();
      } catch (err) {
        console.error('Error fetching promotion:', err);
        this.error = err.response?.data?.error || 'Failed to load promotion details';
      } finally {
        this.loading = false;
      }
    },

    async fetchRelatedPromotions() {
      try {
        const response = await axios.get('/api/promotions', {
          params: {
            category_id: this.promotion.category_id,
            per_page: 3,
            exclude: this.promotion.id
          }
        });
        this.relatedPromotions = response.data.data;
      } catch (err) {
        console.error('Error fetching related promotions:', err);
      }
    },

    viewPromotion(id) {
      this.$router.push(`/promotions/${id}`);
    },

    toggleWishlist() {
      alert('Added to wishlist!');
    },

    toggleShare() {
      alert('Share options opened!');
    },

    shareOnFacebook() {
      const url = encodeURIComponent(window.location.href);
      window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank');
    },

    shareOnTwitter() {
      const text = encodeURIComponent('Check out this amazing promotion!');
      const url = encodeURIComponent(window.location.href);
      window.open(`https://twitter.com/intent/tweet?text=${text}&url=${url}`, '_blank');
    },

    async copyLink() {
      try {
        await navigator.clipboard.writeText(window.location.href);
        alert('Link copied to clipboard!');
      } catch (err) {
        console.error('Failed to copy:', err);
      }
    },

    formatPrice(price) {
      if (!price) return '0';
      return price.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    },

    truncateText(text, length) {
      if (!text) return '';
      return text.length > length ? text.substring(0, length) + '...' : text;
    },

    getStatusIcon(status) {
      const icons = {
        approved: 'fas fa-check-circle',
        pending: 'fas fa-clock',
        rejected: 'fas fa-times-circle',
        expired: 'fas fa-hourglass-end'
      };
      return icons[status] || 'fas fa-circle';
    }
  }
};
</script>

<style scoped>
/* Premium Gradients */
.bg-gradient-premium {
  background: linear-gradient(135deg, #0A1A2F 0%, #1A2F4F 50%, #2A3F6F 100%);
}

.bg-gradient-gold {
  background: linear-gradient(135deg, #C6A43F 0%, #E5C25F 50%, #C6A43F 100%);
}

.bg-gradient-soft {
  background: linear-gradient(135deg, rgba(198, 164, 63, 0.1), rgba(229, 194, 95, 0.1));
}

.bg-gradient-soft-gold {
  background: linear-gradient(135deg, rgba(198, 164, 63, 0.08), rgba(229, 194, 95, 0.08));
}

.bg-soft-gold {
  background: rgba(198, 164, 63, 0.15);
}

.bg-soft-success {
  background: rgba(40, 167, 69, 0.15);
}

.btn-gold-gradient {
  background: linear-gradient(135deg, #C6A43F 0%, #E5C25F 50%, #C6A43F 100%);
  color: white;
  border: none;
  transition: all 0.3s ease;
}

.btn-gold-gradient:hover {
  background: linear-gradient(135deg, #B3942F 0%, #D4B14F 50%, #B3942F 100%);
  color: white;
  transform: translateY(-2px);
  box-shadow: 0 10px 25px rgba(198, 164, 63, 0.3);
}

.btn-outline-gold {
  border: 2px solid #C6A43F;
  color: #C6A43F;
  background: transparent;
  transition: all 0.3s ease;
}

.btn-outline-gold:hover {
  background: #C6A43F;
  color: white;
  transform: translateY(-2px);
  box-shadow: 0 10px 25px rgba(198, 164, 63, 0.2);
}

.text-gold {
  color: #C6A43F !important;
}

.bg-gold {
  background: #C6A43F !important;
}

.bg-light-gold {
  background: rgba(198, 164, 63, 0.1);
}

/* Social Media Buttons */
.btn-facebook {
  background: #1877f2;
  color: white;
  border: none;
}

.btn-facebook:hover {
  background: #166fe5;
  color: white;
}

.btn-twitter {
  background: #1da1f2;
  color: white;
  border: none;
}

.btn-twitter:hover {
  background: #1a91da;
  color: white;
}

.btn-copy {
  background: #6c757d;
  color: white;
  border: none;
}

.btn-copy:hover {
  background: #5a6268;
  color: white;
}

/* Hero Section */
.hero-section {
  min-height: 200px;
  background: linear-gradient(135deg, #0A1A2F, #1A2F4F);
}

/* Floating Shapes */
.floating-shape {
  position: absolute;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.03);
  animation: float 20s infinite ease-in-out;
}

.shape-1 {
  width: 300px;
  height: 300px;
  top: -150px;
  right: -50px;
}

.shape-2 {
  width: 200px;
  height: 200px;
  bottom: -100px;
  left: -50px;
  animation-delay: -5s;
}

.shape-3 {
  width: 150px;
  height: 150px;
  top: 50%;
  left: 20%;
  animation-delay: -10s;
}

@keyframes float {
  0%, 100% {
    transform: translateY(0) rotate(0deg);
  }
  50% {
    transform: translateY(-20px) rotate(5deg);
  }
}

/* Wave Divider */
.wave-divider {
  position: absolute;
  bottom: -1px;
  left: 0;
  width: 100%;
  line-height: 0;
}

.wave-divider svg {
  position: relative;
  display: block;
  width: 100%;
}

/* Gallery */
.gallery-image-wrapper {
  position: relative;
  overflow: hidden;
}

.gallery-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, rgba(0,0,0,0.1), rgba(0,0,0,0));
}

.carousel-control-prev-icon,
.carousel-control-next-icon {
  background-size: 50%;
}

/* Cards */
.promotion-card {
  transition: all 0.3s ease;
  border: 1px solid rgba(198, 164, 63, 0.1);
}

.promotion-card:hover {
  box-shadow: 0 30px 60px rgba(198, 164, 63, 0.12) !important;
}

.info-card {
  transition: all 0.3s ease;
}

.info-card:hover {
  background: rgba(198, 164, 63, 0.02) !important;
  border-color: #C6A43F !important;
}

/* Related Card */
.related-card {
  cursor: pointer;
  transition: all 0.3s ease;
  border: 1px solid transparent;
}

.related-card:hover {
  transform: translateY(-10px);
  box-shadow: 0 20px 40px rgba(198, 164, 63, 0.15) !important;
  border-color: #C6A43F;
}

/* Sticky Sidebar */
.sticky-sidebar {
  position: sticky;
  top: 100px;
}

/* Responsive */
@media (max-width: 768px) {
  .sticky-sidebar {
    position: static;
  }
  
  .hero-section {
    min-height: 150px;
  }
  
  .display-6 {
    font-size: 1.75rem;
  }
}
</style>