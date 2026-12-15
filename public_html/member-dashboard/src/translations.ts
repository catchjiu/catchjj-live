export const translations = {
  en: {
    // Header & Navigation
    dashboard: 'Dashboard',
    overview: 'Overview',
    schedule: 'Schedule',
    billing: 'Billing',
    settings: 'Settings',
    
    // Member Info
    name: 'Name',
    membershipType: 'Membership Type',
    expiryDate: 'Expiry Date',
    active: 'Active',
    beltLevel: 'Belt Level',
    remainingClasses: 'Remaining Classes',
    classesThisWeek: 'Classes This Week',
    classesLast30Days: 'Classes Last 30 Days',
    classesThisYear: 'Classes This Year',
    
    // Check-ins
    todaysCheckIns: "Today's Check-Ins",
    checkedIn: 'Checked In',
    coach: 'Coach',
    
    // Bookings
    myBookings: 'My Bookings',
    bookings: 'Bookings',
    noUpcomingBookings: 'You have no upcoming bookings.',
    cancel: 'Cancel',
    cancelling: 'Cancelling...',
    confirmCancel: 'Are you sure you want to cancel this booking?',
    
    // Billing
    paymentHistory: 'Payment History',
    billingDetails: 'Billing Details',
    membershipTypeLabel: 'Membership Type',
    startDate: 'Start Date',
    endDate: 'End Date',
    classCredits: 'Class Credits',
    paymentStatus: 'Payment Status',
    paymentDueDate: 'Payment Due Date',
    lastPaymentDate: 'Last Payment Date',
    paymentAmount: 'Payment Amount',
    
    // Schedule
    weeklySchedule: 'Weekly Schedule',
    noClassesScheduled: 'No classes scheduled.',
    bookClass: 'Book Class',
    bookingSuccess: 'Class booked successfully!',
    bookingError: 'Failed to book class',
    cancellationSuccess: 'Booking cancelled successfully!',
    booked: 'Booked',
    onWaitlist: 'On Waitlist',
    classPassed: 'Class Passed',
    full: 'Full',
    available: 'Available',
    joinWaitlist: 'Join Waitlist',
    
    // Common
    loading: 'Loading...',
    error: 'Error',
    retry: 'Retry',
    na: 'N/A',
    
    // Auth
    checkingAuthentication: 'Checking authentication...',
    loadingDashboard: 'Loading dashboard...',
  },
  zh: {
    // Header & Navigation
    dashboard: '儀表板',
    overview: '概覽',
    schedule: '時間表',
    billing: '賬單',
    settings: '設定',
    
    // Member Info
    name: '姓名',
    membershipType: '會員類型',
    expiryDate: '到期日期',
    active: '有效',
    beltLevel: '腰帶等級',
    remainingClasses: '剩餘課程',
    classesThisWeek: '本週課程',
    classesLast30Days: '過去30天課程',
    classesThisYear: '今年課程',
    
    // Check-ins
    todaysCheckIns: '今日簽到',
    checkedIn: '已簽到',
    coach: '教練',
    
    // Bookings
    myBookings: '我的預約',
    bookings: '預約',
    noUpcomingBookings: '您沒有即將到來的預約。',
    cancel: '取消',
    cancelling: '取消中...',
    confirmCancel: '您確定要取消此預約嗎？',
    
    // Billing
    paymentHistory: '付款記錄',
    billingDetails: '賬單詳情',
    membershipTypeLabel: '會員類型',
    startDate: '開始日期',
    endDate: '結束日期',
    classCredits: '課程點數',
    paymentStatus: '付款狀態',
    paymentDueDate: '付款到期日',
    lastPaymentDate: '最後付款日期',
    paymentAmount: '付款金額',
    
    // Schedule
    weeklySchedule: '每週時間表',
    noClassesScheduled: '沒有排定的課程。',
    bookClass: '預約課程',
    bookingSuccess: '課程預約成功！',
    bookingError: '預約課程失敗',
    cancellationSuccess: '預約已成功取消！',
    booked: '已預約',
    onWaitlist: '候補名單',
    classPassed: '課程已結束',
    full: '已滿',
    available: '可預約',
    joinWaitlist: '加入候補名單',
    
    // Common
    loading: '載入中...',
    error: '錯誤',
    retry: '重試',
    na: '不適用',
    
    // Auth
    checkingAuthentication: '檢查身份驗證中...',
    loadingDashboard: '載入儀表板中...',
  },
};

export type Language = 'en' | 'zh';
export type TranslationKey = keyof typeof translations.en;

