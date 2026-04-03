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

export const aiApi = {
  // Generate property description
  generateDescription: async (propertyId: string, data: any) => {
    const response = await api.post(`/properties/${propertyId}/ai/description`, data);

    return response.data;
  },

  // Get existing description
  getDescription: async (propertyId: string) => {
    const response = await api.get(`/properties/${propertyId}/ai/description`);

    return response.data;
  },

  // Approve AI description
  approveDescription: async (propertyId: string, descriptionId: string) => {
    const response = await api.post(`/properties/${propertyId}/ai/description/approve`, {
      description_id: descriptionId,
    });

    return response.data;
  },

  // Get price estimate
  getPriceEstimate: async (propertyData: any) => {
    const response = await api.post('/ai/price-estimate', propertyData);

    return response.data;
  },

  // Chat with AI assistant
  chat: async (message: string, context?: any) => {
    const response = await api.post('/ai/chat', {
      message,
      context,
    });

    return response.data;
  },

  // Get property recommendations
  getRecommendations: async (propertyId: string) => {
    const response = await api.get(`/properties/${propertyId}/ai/recommendations`);

    return response.data;
  },

  // Track analytics
  trackClick: async (event: string, data: any) => {
    const response = await api.post('/ai/analytics/track', {
      event,
      data,
    });

    return response.data;
  },
};

export default api;
