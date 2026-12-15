import React, { useState } from 'react';
import type { Booking } from '../types';
import { formatTime, formatFullDate, cancelBooking } from '../constants';
import Icon from './Icon';
import { useLanguage } from '../contexts/LanguageContext';

interface UpcomingBookingsProps {
  bookings: Booking[];
  onBookingCancelled: () => void;
}

const UpcomingBookings: React.FC<UpcomingBookingsProps> = ({ bookings, onBookingCancelled }) => {
  const { t } = useLanguage();
  const [cancellingId, setCancellingId] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);
  
  const handleCancel = async (booking: Booking) => {
    if (!confirm(t('confirmCancel'))) {
      return;
    }
    
    setCancellingId(booking.bookingId);
    setError(null);
    
    try {
      await cancelBooking(booking.classId, booking.bookingDate);
      onBookingCancelled();
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to cancel booking');
      console.error('Error cancelling booking:', err);
    } finally {
      setCancellingId(null);
    }
  };
  
  return (
    <div className="space-y-4">
      <h2 className="text-xl font-bold text-slate-900 dark:text-white border-b-4 border-green-500 pb-2 inline-block">
        {t('myBookings')}
      </h2>
      
      {error && (
        <div className="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-3">
          <p className="text-sm text-red-600 dark:text-red-400">{error}</p>
        </div>
      )}
      
      {bookings.length === 0 ? (
        <div className="bg-white dark:bg-card-dark p-6 rounded-xl shadow-sm text-center">
          <p className="text-slate-500 dark:text-slate-400">{t('noUpcomingBookings')}</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          {bookings.map((booking) => (
            <div
              key={booking.bookingId}
              className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm border-l-4 border-green-500"
            >
              <div className="flex justify-between items-start mb-2">
                <div className="flex-1">
                  <p className="font-bold text-slate-900 dark:text-white text-lg">{booking.className}</p>
                  <p className="text-slate-600 dark:text-slate-300 text-sm mt-1">
                    {formatFullDate(booking.bookingDate)}
                  </p>
                  <p className="text-slate-700 dark:text-slate-200 mt-1">
                    {formatTime(booking.startTime)} - {formatTime(booking.endTime)}
                  </p>
                  {booking.coachName && (
                    <p className="text-slate-600 dark:text-slate-400 text-xs mt-1">
                      {t('coach')}: {booking.coachName}
                    </p>
                  )}
                </div>
              </div>
              <button
                onClick={() => handleCancel(booking)}
                disabled={cancellingId === booking.bookingId}
                className="w-full mt-3 bg-red-500 text-white text-sm font-bold py-2 px-4 rounded-lg hover:bg-red-600 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
              >
                {cancellingId === booking.bookingId ? (
                  <>
                    <Icon name="refresh" className="animate-spin" />
                    {t('cancelling')}
                  </>
                ) : (
                  t('cancel')
                )}
              </button>
            </div>
          ))}
        </div>
      )}
    </div>
  );
};

export default UpcomingBookings;




