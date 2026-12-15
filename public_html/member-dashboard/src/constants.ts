// API Configuration
export const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || '/api';

// Helper function to fetch dashboard data
export const fetchDashboardData = async (): Promise<any> => {
  try {
    const url = `/api/dashboard-data.php`;
    const response = await fetch(url, {
      credentials: 'include', // Include cookies for session
    });
    
    // Handle 401 Unauthorized - user not authenticated
    if (response.status === 401) {
      const data = await response.json().catch(() => ({ authenticated: false }));
      const error: any = new Error('Not authenticated');
      error.status = 401;
      error.data = data;
      throw error;
    }
    
    if (!response.ok) {
      let errorData: any = {};
      try {
        const errorText = await response.text();
        errorData = JSON.parse(errorText);
        console.error('API response not OK:', response.status, response.statusText, errorData);
      } catch (e) {
        console.error('API response not OK:', response.status, response.statusText);
      }
      const error: any = new Error(errorData.error || errorData.message || `Failed to fetch dashboard data: ${response.status} ${response.statusText}`);
      error.status = response.status;
      error.data = errorData;
      throw error;
    }
    
    const data = await response.json();
    
    if (data.success) {
      return data;
    } else {
      console.warn('API returned success but no data:', data);
      throw new Error(data.message || 'Failed to fetch dashboard data');
    }
  } catch (error) {
    console.error('Error fetching dashboard data:', error);
    throw error;
  }
};

// Helper function to book a class
export const bookClass = async (classId: number, bookingDate: string): Promise<any> => {
  try {
    const url = `/booking_handler.php`;
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      credentials: 'include',
      body: JSON.stringify({
        action: 'book',
        class_id: classId,
        booking_date: bookingDate,
      }),
    });
    
    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}));
      throw new Error(errorData.message || `Failed to book class: ${response.status}`);
    }
    
    const data = await response.json();
    
    if (data.status === 'success') {
      return data;
    } else {
      throw new Error(data.message || 'Failed to book class');
    }
  } catch (error) {
    console.error('Error booking class:', error);
    throw error;
  }
};

// Helper function to cancel a booking
export const cancelBooking = async (classId: number, bookingDate: string): Promise<any> => {
  try {
    const url = `/booking_handler.php`;
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      credentials: 'include',
      body: JSON.stringify({
        action: 'cancel',
        class_id: classId,
        booking_date: bookingDate,
      }),
    });
    
    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}));
      throw new Error(errorData.message || `Failed to cancel booking: ${response.status}`);
    }
    
    const data = await response.json();
    
    if (data.status === 'success') {
      return data;
    } else {
      throw new Error(data.message || 'Failed to cancel booking');
    }
  } catch (error) {
    console.error('Error canceling booking:', error);
    throw error;
  }
};

// Format time from "HH:MM:SS" to "h:mm AM/PM"
export const formatTime = (timeStr: string): string => {
  const [hours, minutes] = timeStr.split(':');
  const hour = parseInt(hours, 10);
  const ampm = hour >= 12 ? 'PM' : 'AM';
  const hour12 = hour % 12 || 12;
  return `${hour12}:${minutes} ${ampm}`;
};

// Format date from "YYYY-MM-DD" to "M/d"
export const formatDate = (dateStr: string): string => {
  const date = new Date(dateStr);
  return `${date.getMonth() + 1}/${date.getDate()}`;
};

// Format date to "Day, Month Day, Year"
export const formatFullDate = (dateStr: string): string => {
  const options: Intl.DateTimeFormatOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
  return new Date(dateStr).toLocaleDateString(undefined, options);
};

// Format date to "Month Day, Year"
export const formatDateShort = (dateStr: string): string => {
  const date = new Date(dateStr);
  return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
};

// Helper function to check authentication status
export const checkAuth = async (): Promise<any> => {
  try {
    const url = `/api/check-auth.php`;
    const response = await fetch(url, {
      credentials: 'include',
    });
    
    // If 401, definitely not authenticated
    if (response.status === 401) {
      return { authenticated: false };
    }
    
    if (!response.ok) {
      console.error('checkAuth response not OK:', response.status);
      return { authenticated: false };
    }
    
    const data = await response.json();
    console.log('checkAuth response data:', data); // Debug log
    return data;
  } catch (error) {
    console.error('Error checking auth:', error);
    return { authenticated: false };
  }
};
