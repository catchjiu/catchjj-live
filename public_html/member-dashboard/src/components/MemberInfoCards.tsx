import React from 'react';
import type { MemberDetails, MemberStats } from '../types';
import { useLanguage } from '../contexts/LanguageContext';

interface MemberInfoCardsProps {
  memberDetails: MemberDetails;
  memberStats: MemberStats | null;
}

const MemberInfoCards: React.FC<MemberInfoCardsProps> = ({ memberDetails, memberStats }) => {
  const { t } = useLanguage();
  const isClassPassMember = memberDetails.classCredits !== null && memberDetails.classCredits !== undefined;
  
  // Get initials for avatar fallback
  const getInitials = (name: string) => {
    const parts = name.trim().split(' ');
    if (parts.length >= 2) {
      return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }
    return name.substring(0, 2).toUpperCase();
  };

  return (
    <div className="space-y-4">
      {/* Profile Picture Section */}
      <div className="bg-white dark:bg-card-dark p-6 rounded-xl shadow-sm">
        <div className="flex items-center gap-6">
          <div className="flex-shrink-0">
            {memberDetails.profilePictureUrl ? (
              <img
                src={memberDetails.profilePictureUrl}
                alt={memberDetails.name}
                className="w-24 h-24 rounded-full object-cover border-4 border-primary/20 dark:border-primary/40 shadow-lg"
                onError={(e) => {
                  // Fallback to initials if image fails to load
                  const target = e.target as HTMLImageElement;
                  target.style.display = 'none';
                  const fallback = target.nextElementSibling as HTMLElement;
                  if (fallback) fallback.style.display = 'flex';
                }}
              />
            ) : null}
            <div 
              className={`w-24 h-24 rounded-full bg-gradient-to-br from-primary/20 to-primary/40 dark:from-primary/30 dark:to-primary/50 border-4 border-primary/20 dark:border-primary/40 shadow-lg flex items-center justify-center text-2xl font-bold text-primary dark:text-blue-400 ${memberDetails.profilePictureUrl ? 'hidden' : ''}`}
            >
              {getInitials(memberDetails.name)}
            </div>
          </div>
          <div className="flex-1">
            <h2 className="text-2xl font-bold text-slate-900 dark:text-white mb-1">{memberDetails.name}</h2>
            <p className="text-sm text-slate-600 dark:text-slate-400">{t('membershipType')}: {memberDetails.membershipType}</p>
          </div>
        </div>
      </div>

      {/* Main Info Cards */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm text-center">
          <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('name')}</p>
          <p className="text-base font-bold text-slate-900 dark:text-white">{memberDetails.name}</p>
        </div>
        
        <div className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm text-center">
          <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('membershipType')}</p>
          <p className={`text-base font-bold mt-1 ${memberDetails.isAffiliate ? 'text-blue-600 dark:text-blue-400' : 'text-slate-900 dark:text-white'}`}>
            {memberDetails.membershipType}
          </p>
        </div>
        
        <div className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm text-center">
          <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('expiryDate')}</p>
          <p className={`text-base font-bold mt-1 ${memberDetails.isAffiliate ? 'text-blue-600 dark:text-blue-400' : 'text-slate-900 dark:text-white'}`}>
            {memberDetails.isAffiliate 
              ? t('active') 
              : (memberDetails.expiryDate 
                  ? new Date(memberDetails.expiryDate).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })
                  : t('na'))}
          </p>
        </div>
        
        <div className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm text-center">
          <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('beltLevel')}</p>
          <p className="text-xl font-bold text-slate-900 dark:text-white mt-1">{memberDetails.beltColor}</p>
        </div>
      </div>
      
      {/* Stats Cards */}
      {isClassPassMember && !memberDetails.isAffiliate && (
        <div className="grid grid-cols-1 gap-4">
          <div className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm text-center">
            <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('remainingClasses')}</p>
            <p className="text-2xl font-bold text-slate-900 dark:text-white">{memberDetails.classCredits ?? 0}</p>
          </div>
        </div>
      )}
      
      {!isClassPassMember && memberStats && (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm text-center">
            <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('classesThisWeek')}</p>
            <p className="text-2xl font-bold text-slate-900 dark:text-white">{memberStats.classesThisWeek}</p>
          </div>
          <div className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm text-center">
            <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('classesLast30Days')}</p>
            <p className="text-2xl font-bold text-slate-900 dark:text-white">{memberStats.classesLast30Days}</p>
          </div>
          <div className="bg-white dark:bg-card-dark p-4 rounded-xl shadow-sm text-center">
            <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('classesThisYear')}</p>
            <p className="text-2xl font-bold text-slate-900 dark:text-white">{memberStats.classesThisYear}</p>
          </div>
        </div>
      )}
    </div>
  );
};

export default MemberInfoCards;




