<template>
  <AppLayout>
    <div class="news-detail-page bg-light">
      <!-- Bootstrap Icons CDN -->
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
      
      <!-- Simple Breadcrumb Navigation -->
      <div class="bg-white border-bottom">
        <div class="container py-3">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
              <li class="breadcrumb-item">
                <a href="/" class="text-decoration-none text-secondary">
                  <i class="bi bi-house-door me-1"></i>Home
                </a>
              </li>
              <li class="breadcrumb-item">
                <a href="/news" class="text-decoration-none text-secondary">News</a>
              </li>
              <li class="breadcrumb-item active text-dark" aria-current="page">Article</li>
            </ol>
          </nav>
        </div>
      </div>

      <div class="container py-4 py-lg-5">
        <!-- Loading State -->
        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-warning" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Loading...</span>
          </div>
          <p class="text-secondary mt-3">Loading article...</p>
        </div>

        <!-- Error State - Simple -->
        <div v-else-if="error" class="row justify-content-center py-5">
          <div class="col-md-8 col-lg-6 text-center">
            <div class="py-5">
              <i class="bi bi-newspaper display-1 text-secondary opacity-50"></i>
              <h2 class="fw-bold text-dark mt-4">Article Not Found</h2>
              <p class="text-secondary mb-4">{{ error }}</p>
              <a href="/news" class="btn btn-warning rounded-pill px-5 py-2">
                <i class="bi bi-arrow-left me-2"></i>Browse All News
              </a>
            </div>
          </div>
        </div>

        <!-- News Content -->
        <div v-else class="row g-4 g-lg-5">
          <!-- Main Content Column -->
          <div class="col-lg-8">
            <!-- Article Card - Clean Bootstrap Card -->
            <div class="card border-0 shadow-sm mb-4">
              <!-- Featured Image -->
              <div v-if="news?.image" class="position-relative">
                <img 
                  :src="news.image" 
                  :alt="news.title"
                  class="card-img-top"
                  style="max-height: 500px; object-fit: cover;"
                >
                
                <!-- Simple Badges -->
                <div class="position-absolute top-0 start-0 m-3">
                  <span class="badge bg-warning text-dark px-3 py-2">
                    <i class="bi bi-star-fill me-1"></i>Featured
                  </span>
                </div>
                
                <div class="position-absolute top-0 end-0 m-3">
                  <span class="badge bg-white text-dark px-3 py-2 shadow-sm">
                    <i class="bi bi-clock me-1 text-warning"></i>{{ readingTime }} min read
                  </span>
                </div>
              </div>

              <!-- Article Header -->
              <div class="card-body p-4 p-lg-5">
                <!-- Meta Info - Simple -->
                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                  <div class="d-flex align-items-center">
                    <div class="bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-2" 
                         style="width: 48px; height: 48px;">
                      <i class="bi bi-person-circle fs-3 text-warning"></i>
                    </div>
                    <div>
                      <h6 class="fw-bold mb-0">Editorial Team</h6>
                      <small class="text-secondary">
                        <i class="bi bi-calendar3 me-1"></i> {{ news?.published_at }}
                      </small>
                    </div>
                  </div>
                  
                  <div class="ms-auto d-flex gap-2">
                    <button class="btn btn-outline-secondary rounded-circle p-2" @click="toggleBookmark" title="Save">
                      <i class="bi bi-bookmark"></i>
                    </button>
                    <button class="btn btn-outline-secondary rounded-circle p-2" @click="toggleShare" title="Share">
                      <i class="bi bi-share"></i>
                    </button>
                  </div>
                </div>

                <!-- Title -->
                <h1 class="display-6 fw-bold text-dark mb-4">{{ news?.title }}</h1>

                <!-- Article Stats - Simple -->
                <div class="d-flex gap-4 mb-4 pb-3 border-bottom">
                  <span class="text-secondary">
                    <i class="bi bi-eye me-1 text-warning"></i> 2.5K views
                  </span>
                  <span class="text-secondary">
                    <i class="bi bi-heart me-1 text-warning"></i> 128 likes
                  </span>
                  <span class="text-secondary">
                    <i class="bi bi-chat me-1 text-warning"></i> 45 comments
                  </span>
                </div>

                <!-- Article Content - Clean Typography -->
                <div class="article-content" v-html="formattedContent"></div>
              </div>
            </div>
          </div>

          <!-- Sidebar Column -->
          <div class="col-lg-4">
            <!-- Author Card - Simple -->
            <div class="card border-0 shadow-sm mb-4">
              <div class="card-body p-4 text-center">
                <div class="bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                     style="width: 80px; height: 80px;">
                  <i class="bi bi-person-circle fs-1 text-warning"></i>
                </div>
                <h5 class="fw-bold mb-1">Editorial Team</h5>
                <p class="text-secondary small mb-3">Senior Content Writer</p>
                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2">
                  <i class="bi bi-check-circle-fill me-1"></i>Verified Author
                </span>
                
                <p class="text-secondary small mt-4 mb-0">
                  Our editorial team consists of industry experts dedicated to bringing you the most accurate information.
                </p>
                
                <div class="d-flex justify-content-around mt-4 pt-3 border-top">
                  <div class="text-center">
                    <span class="fw-bold d-block">156</span>
                    <small class="text-secondary">Articles</small>
                  </div>
                  <div class="text-center">
                    <span class="fw-bold d-block">3 yrs</span>
                    <small class="text-secondary">Experience</small>
                  </div>
                  <div class="text-center">
                    <span class="fw-bold d-block">12.5K</span>
                    <small class="text-secondary">Readers</small>
                  </div>
                </div>
              </div>
            </div>

            <!-- Related Articles - Simple Cards -->
            <div v-if="relatedNews && relatedNews.length > 0" class="card border-0 shadow-sm mb-4">
              <div class="card-body p-4">
                <h5 class="fw-bold mb-3 d-flex align-items-center">
                  <i class="bi bi-newspaper me-2 text-warning"></i>
                  Related Articles
                </h5>
                
                <div class="vstack gap-3">
                  <div v-for="item in relatedNews" :key="item.id" 
                       class="d-flex align-items-start gap-3 p-2 rounded-3" 
                       style="cursor: pointer; transition: all 0.2s;"
                       @click="viewNews(item.id)"
                       @mouseenter="$event.currentTarget.classList.add('bg-light')"
                       @mouseleave="$event.currentTarget.classList.remove('bg-light')">
                    <div class="flex-shrink-0">
                      <div class="rounded-3 overflow-hidden bg-light" style="width: 70px; height: 70px;">
                        <img 
                          :src="item.image || 'https://placehold.co/70x70/f8f9fa/6c757d?text=News'"
                          :alt="item.title"
                          class="w-100 h-100 object-fit-cover"
                        >
                      </div>
                    </div>
                    <div class="flex-grow-1">
                      <h6 class="fw-bold mb-1 small">{{ truncateText(item.title, 50) }}</h6>
                      <small class="text-secondary">
                        <i class="bi bi-calendar3 me-1 text-warning"></i> {{ item.published_at }}
                      </small>
                    </div>
                  </div>
                </div>
                
                <div class="text-center mt-3">
                  <a href="/news" class="btn btn-outline-warning btn-sm rounded-pill px-4">
                    View All <i class="bi bi-arrow-right ms-1"></i>
                  </a>
                </div>
              </div>
            </div>

            <!-- Share Card - Simple Social Buttons -->
            <div class="card border-0 shadow-sm">
              <div class="card-body p-4">
                <h5 class="fw-bold mb-3 d-flex align-items-center">
                  <i class="bi bi-share me-2 text-warning"></i>
                  Share Article
                </h5>
                
                <div class="d-flex gap-2 justify-content-between">
                  <button @click="shareOnFacebook" class="btn btn-outline-primary flex-fill d-flex align-items-center justify-content-center">
                    <i class="bi bi-facebook me-1"></i> Share
                  </button>
                  <button @click="shareOnTwitter" class="btn btn-outline-info flex-fill d-flex align-items-center justify-content-center">
                    <i class="bi bi-twitter-x me-1"></i> Tweet
                  </button>
                  <button @click="shareOnLinkedIn" class="btn btn-outline-secondary flex-fill d-flex align-items-center justify-content-center">
                    <i class="bi bi-linkedin me-1"></i> Post
                  </button>
                </div>
                
                <button @click="copyLink" class="btn btn-light w-100 mt-3 d-flex align-items-center justify-content-center">
                  <i class="bi bi-link-45deg me-2 text-warning"></i> Copy Link
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';

const props = defineProps({
  news: {
    type: Object,
    default: null
  }
});

const news = ref(props.news || null);
const relatedNews = ref([]);
const loading = ref(!props.news);
const error = ref(null);

const formattedContent = computed(() => {
  if (!news.value?.content) return '';
  return news.value.content.replace(/\n/g, '<br>');
});

const readingTime = computed(() => {
  if (!news.value?.content) return 3;
  const words = news.value.content.split(/\s+/).length;
  return Math.max(1, Math.ceil(words / 200));
});

// Fetch news
const fetchNews = async () => {
  if (props.news) {
    news.value = props.news;
    fetchRelatedNews();
    return;
  }
  
  loading.value = true;
  error.value = null;
  
  try {
    const newsId = window.location.pathname.split('/').pop();
    const response = await axios.get(`/api/news/${newsId}`);
    news.value = response.data;
    fetchRelatedNews();
  } catch (err) {
    console.error('Error fetching news:', err);
    error.value = err.response?.data?.error || 'Failed to load news article';
  } finally {
    loading.value = false;
  }
};

// Fetch related news
const fetchRelatedNews = async () => {
  try {
    const response = await axios.get('/api/news', {
      params: {
        per_page: 3,
        exclude: news.value?.id
      }
    });
    relatedNews.value = response.data.data || [];
  } catch (err) {
    console.error('Error fetching related news:', err);
    relatedNews.value = [];
  }
};

// View news - USING INERTIA ROUTER
const viewNews = (id) => {
  router.visit(`/news/${id}`);
};

// Toggle bookmark
const toggleBookmark = (event) => {
  const btn = event.currentTarget;
  btn.classList.add('btn-warning');
  btn.classList.remove('btn-outline-secondary');
  setTimeout(() => {
    btn.classList.remove('btn-warning');
    btn.classList.add('btn-outline-secondary');
  }, 1000);
};

// Toggle share
const toggleShare = () => {
  alert('Share options opened!');
};

// Share on Facebook
const shareOnFacebook = () => {
  const url = encodeURIComponent(window.location.href);
  window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank');
};

// Share on Twitter
const shareOnTwitter = () => {
  const text = encodeURIComponent(news.value?.title || 'Check this out!');
  const url = encodeURIComponent(window.location.href);
  window.open(`https://twitter.com/intent/tweet?text=${text}&url=${url}`, '_blank');
};

// Share on LinkedIn
const shareOnLinkedIn = () => {
  const url = encodeURIComponent(window.location.href);
  window.open(`https://www.linkedin.com/sharing/share-offsite/?url=${url}`, '_blank');
};

// Copy link
const copyLink = async (event) => {
  try {
    await navigator.clipboard.writeText(window.location.href);
    const btn = event.currentTarget;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-check-lg me-2 text-success"></i> Copied!';
    setTimeout(() => {
      btn.innerHTML = originalText;
    }, 2000);
  } catch (err) {
    console.error('Failed to copy:', err);
  }
};

// Truncate text
const truncateText = (text, length) => {
  if (!text) return '';
  return text.length > length ? text.substring(0, length) + '...' : text;
};

// Initialize
onMounted(() => {
  fetchNews();
});
</script>

<style scoped>
.bg-opacity-10 {
  --bs-bg-opacity: 0.1;
}

.object-fit-cover {
  object-fit: cover;
}

/* Article Content Typography */
.article-content {
  font-size: 1.1rem;
  line-height: 1.7;
  color: #2c3e50;
}

.article-content :deep(p) {
  margin-bottom: 1.5rem;
}

.article-content :deep(h2) {
  font-size: 1.75rem;
  font-weight: 700;
  margin-top: 2.5rem;
  margin-bottom: 1rem;
  color: #1a2634;
}

.article-content :deep(h3) {
  font-size: 1.5rem;
  font-weight: 600;
  margin-top: 2rem;
  margin-bottom: 0.75rem;
  color: #2c3e50;
}

.article-content :deep(h4) {
  font-size: 1.25rem;
  font-weight: 600;
  margin-top: 1.5rem;
  margin-bottom: 0.5rem;
  color: #2c3e50;
}

.article-content :deep(ul),
.article-content :deep(ol) {
  margin-bottom: 1.5rem;
  padding-left: 1.5rem;
}

.article-content :deep(li) {
  margin-bottom: 0.5rem;
}

.article-content :deep(blockquote) {
  border-left: 4px solid #ffc107;
  padding: 1rem 1.5rem;
  margin: 1.5rem 0;
  background: #f8f9fa;
  border-radius: 0.5rem;
  font-style: italic;
  color: #495057;
}

.article-content :deep(a) {
  color: #ffc107;
  text-decoration: none;
  font-weight: 500;
}

.article-content :deep(a:hover) {
  color: #ffca2c;
  text-decoration: underline;
}

.article-content :deep(img) {
  max-width: 100%;
  height: auto;
  border-radius: 0.5rem;
  margin: 1.5rem 0;
  box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

/* Breadcrumb */
.breadcrumb-item + .breadcrumb-item::before {
  content: "›";
  color: #adb5bd;
}

.breadcrumb-item a:hover {
  color: #ffc107 !important;
}

/* Card hover */
.card {
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
  box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05) !important;
}

/* Responsive */
@media (max-width: 768px) {
  .display-6 {
    font-size: 1.5rem;
  }
  
  .article-content {
    font-size: 1rem;
  }
}
</style>