import React, { useState, useMemo } from 'react';
import type { Schedule, Class } from '../types';
import { formatTime, formatDate, bookClass } from '../constants';
import Icon from './Icon';
import { useLanguage } from '../contexts/LanguageContext';

interface WeeklyScheduleProps {
  schedule: Schedule;
  dates: Record<string, string>;
  onBookingChanged: () => void;
}

const WeeklySchedule: React.FC<WeeklyScheduleProps> = ({ schedule, dates, onBookingChanged }) => {
  const { t } = useLanguage();
  const [activeDay, setActiveDay] = useState<string>(() => {
    const today = new Date().getDay();
    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    return today === 0 ? 'Sunday' : dayNames[today];
  });
  
  const [bookingClassId, setBookingClassId] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);
  
  const dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
  
  const currentDayClasses = useMemo(() => {
    return schedule[activeDay as keyof Schedule] || [];
  }, [schedule, activeDay]);
  
  const handleBookClass = async (classItem: Class) => {
    const bookingDate = dates[activeDay];
    if (!bookingDate) return;
    
    setBookingClassId(classItem.classId);
    setError(null);
    
    try {
      await bookClass(classItem.classId, bookingDate);
      onBookingChanged();
    } catch (err) {
      setError(err instanceof Error ? err.message : t('bookingError'));
      console.error('Error booking class:', err);
    } finally {
      setBookingClassId(null);
    }
  };
  
  return (
    <div className="space-y-4">
      <h2 className="text-xl font-bold text-slate-900 dark:text-white border-b-4 border-blue-500 pb-2 inline-block">
        {t('weeklySchedule')}
      </h2>
      
      {error && (
        <div className="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-3">
          <p className="text-sm text-red-600 dark:text-red-400">{error}</p>
        </div>
      )}
      
      {/* Day Tabs */}
      <div className="border-b border-slate-200 dark:border-slate-700">
        <div className="flex space-x-2 overflow-x-auto no-scrollbar">
          {dayNames.map((day) => (
            <button
              key={day}
              onClick={() => setActiveDay(day)}
              className={`whitespace-nowrap py-3 px-4 border-b-2 font-medium text-sm transition-colors ${
                activeDay === day
                  ? 'border-blue-500 text-blue-600 dark:text-blue-400 font-bold'
                  : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
              }`}
            >
              {day.substring(0, 3)}
              <span className="ml-2 text-xs text-slate-400 dark:text-slate-500">
                {formatDate(dates[day])}
              </span>
            </button>
          ))}
        </div>
      </div>
      
      {/* Classes for Selected Day */}
      <div className="space-y-3">
        {currentDayClasses.length === 0 ? (
          <div className="bg-white dark:bg-card-dark p-6 rounded-xl shadow-sm text-center">
            <p className="text-slate-500 dark:text-slate-400">{t('noClassesScheduled')}</p>
          </div>
        ) : (
          currentDayClasses.map((classItem) => {
            const isBooked = classItem.userBookingId !== null;
            const isOnWaitlist = classItem.userWaitlistId !== null;
            const isFull = classItem.totalBookingsCount >= classItem.capacity;
            const isPastClass = new Date(`${dates[activeDay]}T${classItem.endTime}`) < new Date();
            
            let cardClasses = "group relative flex flex-col gap-2 p-4 rounded-xl shadow-sm transition-all border-l-4";
            let statusText = '';
            let statusColor = 'text-slate-500';
            let actionButton = null;
            
            if (isBooked) {
              cardClasses += " bg-green-50 dark:bg-green-900/20 border-green-500";
              statusText = t('booked');
              statusColor = 'text-green-600 dark:text-green-400';
              actionButton = (
                <div className="w-full mt-3 bg-green-500 text-white text-sm font-bold py-2 px-4 rounded-lg text-center">
                  {t('booked')}
                </div>
              );
            } else if (isOnWaitlist) {
              cardClasses += " bg-yellow-50 dark:bg-yellow-900/20 border-yellow-500";
              statusText = t('onWaitlist');
              statusColor = 'text-yellow-600 dark:text-yellow-400';
              actionButton = (
                <div className="w-full mt-3 bg-yellow-500 text-white text-sm font-bold py-2 px-4 rounded-lg text-center opacity-70 cursor-not-allowed">
                  {t('onWaitlist')}
                </div>
              );
            } else if (isPastClass) {
              cardClasses += " bg-gray-50 dark:bg-gray-800 border-gray-300 dark:border-gray-700 opacity-70";
              statusText = t('classPassed');
              statusColor = 'text-gray-500 dark:text-gray-400';
              actionButton = (
                <div className="w-full mt-3 bg-gray-400 text-white text-sm font-bold py-2 px-4 rounded-lg text-center cursor-not-allowed opacity-70">
                  {t('classPassed')}
                </div>
              );
            } else if (isFull) {
              cardClasses += " bg-orange-50 dark:bg-orange-900/20 border-orange-500";
              statusText = t('full');
              statusColor = 'text-orange-600 dark:text-orange-400';
              actionButton = (
                <button
                  onClick={() => alert('Join waitlist functionality coming soon')}
                  className="w-full mt-3 bg-orange-500 text-white text-sm font-bold py-2 px-4 rounded-lg hover:bg-orange-600 transition-colors"
                >
                  {t('joinWaitlist')}
                </button>
              );
            } else {
              cardClasses += " bg-white dark:bg-card-dark border-slate-300 dark:border-slate-700 hover:border-primary/50";
              statusText = t('available');
              statusColor = 'text-primary dark:text-blue-400';
              actionButton = (
                <button
                  onClick={() => handleBookClass(classItem)}
                  disabled={bookingClassId === classItem.classId}
                  className="w-full mt-3 bg-primary text-white text-sm font-bold py-2 px-4 rounded-lg hover:bg-blue-600 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                >
                  {bookingClassId === classItem.classId ? (
                    <>
                      <Icon name="refresh" className="animate-spin" />
                      Booking...
                    </>
                  ) : (
                    t('bookClass')
                  )}
                </button>
              );
            }
            
            return (
              <div key={classItem.classId} className={cardClasses}>
                <div className="flex items-center justify-between">
                  <div className="flex-1">
                    <h3 className="text-lg font-bold text-slate-900 dark:text-white">
                      {classItem.name}
                    </h3>
                    <p className="text-sm text-slate-600 dark:text-slate-300 mt-1">
                      {formatTime(classItem.startTime)} - {formatTime(classItem.endTime)}
                    </p>
                    {classItem.coachName && (
                      <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        {t('coach')}: {classItem.coachName}
                      </p>
                    )}
                    <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
                      {t('bookings')}: {classItem.totalBookingsCount} / {classItem.capacity}
                    </p>
                  </div>
                  <span className={`text-xs font-semibold ${statusColor}`}>{statusText}</span>
                </div>
                {actionButton}
              </div>
            );
          })
        )}
      </div>
    </div>
  );
};

export default WeeklySchedule;




