import axios from 'axios';

const api = axios.create({
  baseURL: '/api/v1',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Add auth token to requests
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  return config;
});

export const legalApi = {
  // Get legal queue
  getQueue: async () => {
    const response = await api.get('/legal/queue');

    return response.data;
  },

  // Start review
  startReview: async (reviewId: string) => {
    const response = await api.post(`/legal/reviews/${reviewId}/start`);

    return response.data;
  },

  // Issue opinion
  issueOpinion: async (reviewId: string, opinion: any) => {
    const response = await api.post(`/legal/reviews/${reviewId}/opinion`, opinion);

    return response.data;
  },

  // Get opinion
  getOpinion: async (reviewId: string) => {
    const response = await api.get(`/legal/reviews/${reviewId}/opinion`);

    return response.data;
  },

  // Assign reviewer (admin only)
  assignReviewer: async (reviewId: string, reviewerId: string) => {
    const response = await api.post(`/legal/reviews/${reviewId}/assign`, { reviewer_id: reviewerId });

    return response.data;
  },

  // Get reviewer metrics
  getReviewerMetrics: async (reviewerId: string) => {
    const response = await api.get(`/legal/reviewers/${reviewerId}/metrics`);

    return response.data;
  },
};

export default api;
