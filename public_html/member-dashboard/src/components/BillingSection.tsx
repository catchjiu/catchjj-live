import React from 'react';
import type { BillingDetails, PaymentHistory } from '../types';
import { formatDateShort } from '../constants';
import { useLanguage } from '../contexts/LanguageContext';

interface BillingSectionProps {
  billingDetails: BillingDetails | null;
  paymentHistory: PaymentHistory[];
}

const BillingSection: React.FC<BillingSectionProps> = ({ billingDetails, paymentHistory }) => {
  const { t } = useLanguage();
  return (
    <div className="space-y-6">
      <h2 className="text-xl font-bold text-slate-900 dark:text-white border-b-4 border-purple-500 pb-2 inline-block">
        {t('billing')}
      </h2>
      
      {/* Current Membership Status */}
      {billingDetails && (
        <div className="bg-white dark:bg-card-dark p-6 rounded-xl shadow-sm">
          <h3 className="text-lg font-bold text-slate-900 dark:text-white mb-4">{t('billingDetails')}</h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('membershipType')}</p>
              <p className="text-base font-bold text-slate-900 dark:text-white">
                {billingDetails.membershipType}
              </p>
            </div>
            <div>
              <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('startDate')}</p>
              <p className="text-base font-bold text-slate-900 dark:text-white">
                {formatDateShort(billingDetails.startDate)}
              </p>
            </div>
            <div>
              <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('endDate')}</p>
              <p className="text-base font-bold text-slate-900 dark:text-white">
                {formatDateShort(billingDetails.endDate)}
              </p>
            </div>
            <div>
              <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('paymentStatus')}</p>
              <p className={`text-base font-bold ${
                billingDetails.paymentStatus === 'active' || billingDetails.paymentStatus === 'completed'
                  ? 'text-green-600 dark:text-green-400'
                  : 'text-red-600 dark:text-red-400'
              }`}>
                {billingDetails.paymentStatus === 'active' || billingDetails.paymentStatus === 'completed'
                  ? t('active')
                  : billingDetails.paymentStatus}
              </p>
            </div>
            {billingDetails.classCredits !== null && (
              <div>
                <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('classCredits')}</p>
                <p className="text-base font-bold text-slate-900 dark:text-white">
                  {billingDetails.classCredits}
                </p>
              </div>
            )}
            {billingDetails.lastPaymentDate && (
              <div>
                <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">{t('lastPaymentDate')}</p>
                <p className="text-base font-bold text-slate-900 dark:text-white">
                  {formatDateShort(billingDetails.lastPaymentDate)}
                </p>
              </div>
            )}
          </div>
        </div>
      )}
      
      {/* Payment History */}
      <div className="bg-white dark:bg-card-dark p-6 rounded-xl shadow-sm">
        <h3 className="text-lg font-bold text-slate-900 dark:text-white mb-4">{t('paymentHistory')}</h3>
        {paymentHistory.length === 0 ? (
          <p className="text-slate-500 dark:text-slate-400 text-center py-4">{t('na')}</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b border-slate-200 dark:border-slate-700">
                  <th className="text-left py-2 px-4 text-xs font-semibold text-slate-500 dark:text-slate-400">Date</th>
                  <th className="text-left py-2 px-4 text-xs font-semibold text-slate-500 dark:text-slate-400">Amount</th>
                  <th className="text-left py-2 px-4 text-xs font-semibold text-slate-500 dark:text-slate-400">Method</th>
                  <th className="text-left py-2 px-4 text-xs font-semibold text-slate-500 dark:text-slate-400">Status</th>
                  <th className="text-left py-2 px-4 text-xs font-semibold text-slate-500 dark:text-slate-400">Membership</th>
                </tr>
              </thead>
              <tbody>
                {paymentHistory.map((payment, index) => (
                  <tr key={index} className="border-b border-slate-100 dark:border-slate-800">
                    <td className="py-3 px-4 text-sm text-slate-900 dark:text-white">
                      {formatDateShort(payment.paymentDate)}
                    </td>
                    <td className="py-3 px-4 text-sm font-semibold text-slate-900 dark:text-white">
                      ${payment.paymentAmount.toFixed(2)}
                    </td>
                    <td className="py-3 px-4 text-sm text-slate-600 dark:text-slate-400">
                      {payment.paymentMethod}
                    </td>
                    <td className="py-3 px-4 text-sm">
                      <span className={`px-2 py-1 rounded-full text-xs font-semibold ${
                        payment.paymentStatus === 'completed' || payment.paymentStatus === 'active'
                          ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300'
                          : 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300'
                      }`}>
                        {payment.paymentStatus}
                      </span>
                    </td>
                    <td className="py-3 px-4 text-sm text-slate-600 dark:text-slate-400">
                      {payment.membershipType || 'N/A'}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
};

export default BillingSection;




