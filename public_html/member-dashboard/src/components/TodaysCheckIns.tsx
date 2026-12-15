import React from 'react';
import type { CheckIn } from '../types';
import { formatTime, formatFullDate } from '../constants';
import { useLanguage } from '../contexts/LanguageContext';

interface TodaysCheckInsProps {
  checkIns: CheckIn[];
}

const TodaysCheckIns: React.FC<TodaysCheckInsProps> = ({ checkIns }) => {
  const { t } = useLanguage();
  if (checkIns.length === 0) {
    return null;
  }
  
  return (
    <div className="space-y-4">
      <h2 className="text-xl font-bold text-slate-900 dark:text-white border-b-4 border-teal-500 pb-2 inline-block">
        {t('todaysCheckIns')}
      </h2>
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        {checkIns.map((checkIn) => (
          <div
            key={checkIn.bookingId}
            className="bg-gradient-to-br from-teal-50 to-cyan-50 dark:from-teal-900/20 dark:to-cyan-900/20 p-4 rounded-xl shadow-sm border-l-4 border-teal-500"
          >
            <div className="flex justify-between items-start mb-2">
              <div className="flex-1">
                <p className="font-bold text-slate-900 dark:text-white text-lg">{checkIn.className}</p>
                <p className="text-slate-600 dark:text-slate-300 text-sm mt-1">
                  {formatFullDate(checkIn.bookingDate)}
                </p>
                <p className="text-slate-700 dark:text-slate-200 mt-1">
                  {formatTime(checkIn.startTime)} - {formatTime(checkIn.endTime)}
                </p>
                {checkIn.coachName && (
                  <p className="text-slate-600 dark:text-slate-400 text-xs mt-1">
                    {t('coach')}: {checkIn.coachName}
                  </p>
                )}
              </div>
              <div className="bg-teal-500 text-white px-3 py-1 rounded-full text-xs font-bold ml-2">
                {t('checkedIn')} ✓
              </div>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
};

export default TodaysCheckIns;




