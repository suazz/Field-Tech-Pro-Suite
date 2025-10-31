// API Service for communicating with PHP backend
// Update the API_BASE_URL to match your InfinityFree hosting URL

const API_BASE_URL = process.env.REACT_APP_API_URL || 'https://shiftflow.infinityfreeapp.com/api';

interface ApiResponse<T = any> {
  success?: boolean;
  data?: T;
  error?: string;
  [key: string]: any;
}

class ApiService {
  private async request<T = any>(
    endpoint: string,
    options: RequestInit = {}
  ): Promise<T> {
    const url = `${API_BASE_URL}/${endpoint}`;
    
    try {
      const response = await fetch(url, {
        ...options,
        headers: {
          'Content-Type': 'application/json',
          ...options.headers,
        },
      });

      // Check if response is JSON
      const contentType = response.headers.get('content-type');
      if (!contentType || !contentType.includes('application/json')) {
        // API not available - fail silently and let the app use local storage
        throw new Error('API_NOT_AVAILABLE');
      }

      let data;
      try {
        data = await response.json();
      } catch (jsonError) {
        // If JSON parsing fails, it means we got HTML or other non-JSON response
        // This typically means the API isn't set up correctly or returns error pages
        throw new Error('API_NOT_AVAILABLE');
      }

      if (!response.ok) {
        throw new Error(data.error || `HTTP error! status: ${response.status}`);
      }

      return data;
    } catch (error: any) {
      // Convert network errors and JSON parsing errors to API_NOT_AVAILABLE
      if (error instanceof TypeError || error instanceof SyntaxError) {
        throw new Error('API_NOT_AVAILABLE');
      }
      
      // Only log errors that aren't API availability issues
      if (error.message !== 'API_NOT_AVAILABLE') {
        console.error('API request failed:', error);
      }
      throw error;
    }
  }

  // Auth APIs
  async getUsers() {
    return this.request<{ users: any[] }>('auth.php');
  }

  async login(username: string, pin: string) {
    return this.request('auth.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'login',
        username,
        pin,
      }),
    });
  }

  async register(username: string, email: string, pin: string) {
    return this.request('auth.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'register',
        username,
        email,
        pin,
      }),
    });
  }

  // Jobs APIs
  async getJobs(userId: number) {
    return this.request<{ jobs: any[] }>(`jobs.php?user_id=${userId}`);
  }

  async createJob(jobData: any) {
    return this.request('jobs.php', {
      method: 'POST',
      body: JSON.stringify(jobData),
    });
  }

  async updateJob(jobData: any) {
    // Use POST instead of PUT for InfinityFree compatibility
    return this.request('jobs.php', {
      method: 'POST',
      body: JSON.stringify(jobData),
    });
  }

  async deleteJob(jobId: string, userId: number) {
    // Use POST with action=delete instead of DELETE for InfinityFree compatibility
    return this.request(`jobs.php?job_id=${jobId}&user_id=${userId}&action=delete`, {
      method: 'POST',
    });
  }

  // Tracker APIs
  async getTrackerData(type: 'lock' | 'sst' | 'invoice' | 'pdf' | 'password' | 'photos', userId: number, customer?: string) {
    const customerParam = customer ? `&customer=${encodeURIComponent(customer)}` : '';
    return this.request(`trackers.php?type=${type}&user_id=${userId}${customerParam}`);
  }

  async saveTrackerData(type: 'lock' | 'sst' | 'invoice' | 'pdf' | 'password' | 'photos', userId: number, data: any) {
    return this.request(`trackers.php?type=${type}&user_id=${userId}`, {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  async deleteTrackerData(type: 'lock' | 'sst' | 'invoice' | 'password' | 'photos', userId: number, identifier: string) {
    const param = type === 'invoice' || type === 'photos' ? `job_id=${identifier}` : `customer=${encodeURIComponent(identifier)}`;
    // Use POST with action=delete instead of DELETE for InfinityFree compatibility
    return this.request(`trackers.php?type=${type}&user_id=${userId}&${param}&action=delete`, {
      method: 'POST',
    });
  }

  // File upload (for job files)
  async uploadFile(jobId: string, file: File) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('job_id', jobId);

    const response = await fetch(`${API_BASE_URL}/files.php`, {
      method: 'POST',
      body: formData,
    });

    return response.json();
  }

  async deleteFile(fileId: number) {
    // Use POST with action=delete instead of DELETE for InfinityFree compatibility
    return this.request(`files.php?file_id=${fileId}&action=delete`, {
      method: 'POST',
    });
  }
}

export const apiService = new ApiService();
export default apiService;

