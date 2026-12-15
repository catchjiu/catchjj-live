import React, { useState, useEffect } from 'react';
import type { DashboardData } from './types';
import { fetchDashboardData, checkAuth } from './constants';
import { LanguageProvider, useLanguage } from './contexts/LanguageContext';
import Header from './components/Header';
import Login from './components/Login';
import MemberInfoCards from './components/MemberInfoCards';
import TodaysCheckIns from './components/TodaysCheckIns';
import UpcomingBookings from './components/UpcomingBookings';
import WeeklySchedule from './components/WeeklySchedule';
import BillingSection from './components/BillingSection';
import Icon from './components/Icon';
import type { Language } from './translations';

type TabType = 'overview' | 'schedule' | 'billing';

const AppContent: React.FC = () => {
  const { t } = useLanguage();
  const [dashboardData, setDashboardData] = useState<DashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [activeTab, setActiveTab] = useState<TabType>('overview');
  const [isAuthenticated, setIsAuthenticated] = useState<boolean | null>(null);
  const [checkingAuth, setCheckingAuth] = useState(true);
  
  // Check authentication status on mount
  useEffect(() => {
    const verifyAuth = async () => {
      try {
        const authData = await checkAuth();
        console.log('Auth check result:', authData); // Debug log
        const authenticated = authData && authData.authenticated === true;
        console.log('Authenticated:', authenticated); // Debug log
        setIsAuthenticated(authenticated);
        
        // If authenticated, load dashboard data
        if (authenticated) {
          loadDashboardData();
        }
      } catch (err) {
        console.error('Error checking auth:', err);
        setIsAuthenticated(false);
      } finally {
        setCheckingAuth(false);
      }
    };
    
    verifyAuth();
  }, []);
  
  const loadDashboardData = async () => {
    setLoading(true);
    setError(null);
    try {
      const response = await fetchDashboardData();
      setDashboardData(response.data);
      setIsAuthenticated(true);
      setLoading(false);
    } catch (err: any) {
      console.error('Failed to load dashboard data:', err);
      // Check if it's a 401 error (unauthorized)
      if (err?.status === 401 || (err instanceof Error && (err.message.includes('401') || err.message.includes('Not authenticated')))) {
        setIsAuthenticated(false);
        setLoading(false);
        return;
      }
      setError(err instanceof Error ? err.message : 'Failed to load dashboard data. Please try again later.');
      setLoading(false);
    }
  };
  
  // Dashboard data is now loaded directly in verifyAuth if authenticated
  // No separate useEffect needed
  
  const handleLoginSuccess = () => {
    setIsAuthenticated(true);
  };
  
  const handleBookingChanged = () => {
    // Reload dashboard data after booking/cancellation
    loadDashboardData();
  };
  
  // Show loading state while checking authentication
  if (checkingAuth) {
    return (
      <div className="relative flex h-screen w-full flex-col max-w-md mx-auto bg-background-light dark:bg-background-dark shadow-xl overflow-hidden">
        <div className="flex flex-col items-center justify-center h-full text-slate-500">
          <Icon name="refresh" className="text-4xl mb-2 animate-spin" />
          <p>{t('checkingAuthentication')}</p>
        </div>
      </div>
    );
  }
  
  // Show login page if not authenticated
  if (isAuthenticated === false) {
    return <Login onLoginSuccess={handleLoginSuccess} />;
  }
  
  if (loading) {
    return (
      <div className="relative flex h-screen w-full flex-col max-w-md mx-auto bg-background-light dark:bg-background-dark shadow-xl overflow-hidden">
        <div className="flex flex-col items-center justify-center h-full text-slate-500">
          <Icon name="refresh" className="text-4xl mb-2 animate-spin" />
          <p>{t('loadingDashboard')}</p>
        </div>
      </div>
    );
  }
  
  if (error) {
    return (
      <div className="relative flex h-screen w-full flex-col max-w-md mx-auto bg-background-light dark:bg-background-dark shadow-xl overflow-hidden">
        <Header />
        <div className="flex flex-col items-center justify-center h-full text-red-500 px-4">
          <Icon name="error" className="text-4xl mb-2" />
          <p className="text-center">{error}</p>
          <button
            onClick={loadDashboardData}
            className="mt-4 bg-primary text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-600 transition-colors"
          >
            {t('retry')}
          </button>
        </div>
      </div>
    );
  }
  
  if (!dashboardData) {
    return null;
  }
  
  return (
    <div className="relative flex h-screen w-full flex-col max-w-md mx-auto bg-background-light dark:bg-background-dark shadow-xl overflow-hidden">
      <Header />
      
      {/* Tabs */}
      <div className="sticky top-[60px] z-10 bg-background-light dark:bg-background-dark/95 backdrop-blur-md border-b border-slate-200 dark:border-slate-800">
        <div className="flex space-x-1 px-4 pt-2">
          <button
            onClick={() => setActiveTab('overview')}
            className={`flex-1 py-2 px-4 rounded-t-lg font-medium text-sm transition-colors ${
              activeTab === 'overview'
                ? 'bg-white dark:bg-card-dark text-primary border-b-2 border-primary'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
            }`}
          >
            {t('overview')}
          </button>
          <button
            onClick={() => setActiveTab('schedule')}
            className={`flex-1 py-2 px-4 rounded-t-lg font-medium text-sm transition-colors ${
              activeTab === 'schedule'
                ? 'bg-white dark:bg-card-dark text-primary border-b-2 border-primary'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
            }`}
          >
            {t('schedule')}
          </button>
          <button
            onClick={() => setActiveTab('billing')}
            className={`flex-1 py-2 px-4 rounded-t-lg font-medium text-sm transition-colors ${
              activeTab === 'billing'
                ? 'bg-white dark:bg-card-dark text-primary border-b-2 border-primary'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
            }`}
          >
            {t('billing')}
          </button>
        </div>
      </div>
      
      {/* Content */}
      <main className="flex-1 overflow-y-auto pb-24 px-4 pt-4 space-y-6">
        {activeTab === 'overview' && (
          <>
            <MemberInfoCards 
              memberDetails={dashboardData.memberDetails}
              memberStats={dashboardData.memberStats}
            />
            <TodaysCheckIns checkIns={dashboardData.todayCheckIns} />
            <UpcomingBookings 
              bookings={dashboardData.upcomingBookings}
              onBookingCancelled={handleBookingChanged}
            />
          </>
        )}
        
        {activeTab === 'schedule' && (
          <WeeklySchedule 
            schedule={dashboardData.schedule}
            dates={dashboardData.dates}
            onBookingChanged={handleBookingChanged}
          />
        )}
        
        {activeTab === 'billing' && (
          <BillingSection 
            billingDetails={dashboardData.billingDetails}
            paymentHistory={dashboardData.paymentHistory}
          />
        )}
      </main>
    </div>
  );
};

const App: React.FC = () => {
  const [defaultLanguage, setDefaultLanguage] = useState<Language>('en');
  const [languageReady, setLanguageReady] = useState(false);

  useEffect(() => {
    // Fetch user's default language on mount
    const fetchUserLanguage = async () => {
      try {
        const authData = await checkAuth();
        if (authData && authData.authenticated && authData.user?.defaultLanguage) {
          const lang = authData.user.defaultLanguage as Language;
          setDefaultLanguage(lang === 'zh' ? 'zh' : 'en');
        }
      } catch (err) {
        console.error('Error fetching user language:', err);
      } finally {
        setLanguageReady(true);
      }
    };
    
    fetchUserLanguage();
  }, []);

  // Update HTML lang attribute when language changes
  useEffect(() => {
    document.documentElement.lang = defaultLanguage === 'zh' ? 'zh' : 'en';
  }, [defaultLanguage]);

  if (!languageReady) {
    return null; // Or a loading spinner
  }

  return (
    <LanguageProvider defaultLanguage={defaultLanguage}>
      <AppContent />
    </LanguageProvider>
  );
};

export default App;
