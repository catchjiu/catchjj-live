export interface MemberDetails {
  id: number;
  name: string;
  membershipType: string;
  expiryDate: string | null;
  beltColor: string;
  classCredits: number | null;
  isAffiliate: boolean;
  memberType: string;
  profilePictureUrl?: string | null;
}

export interface MemberStats {
  classesThisWeek: number;
  classesLast30Days: number;
  classesThisYear: number;
}

export interface CheckIn {
  bookingId: number;
  bookingDate: string;
  classId: number;
  className: string;
  classNameZh?: string;
  startTime: string;
  endTime: string;
  coachName?: string;
}

export interface Booking {
  bookingId: number;
  bookingDate: string;
  classId: number;
  className: string;
  classNameZh?: string;
  startTime: string;
  endTime: string;
  coachName?: string;
}

export interface Class {
  classId: number;
  name: string;
  nameZh?: string;
  dayOfWeek: string;
  startTime: string;
  endTime: string;
  capacity: number;
  coachName?: string;
  userBookingId: number | null;
  userWaitlistId: number | null;
  totalBookingsCount: number;
}

export interface Schedule {
  Monday: Class[];
  Tuesday: Class[];
  Wednesday: Class[];
  Thursday: Class[];
  Friday: Class[];
  Saturday: Class[];
  Sunday: Class[];
}

export interface PaymentHistory {
  paymentAmount: number;
  paymentDate: string;
  paymentMethod: string;
  paymentStatus: string;
  notes?: string;
  membershipType?: string;
}

export interface BillingDetails {
  membershipType: string;
  startDate: string;
  endDate: string;
  classCredits: number | null;
  paymentStatus: string;
  paymentDueDate: string | null;
  lastPaymentDate: string | null;
  paymentAmount: number | null;
}

export interface DashboardData {
  memberDetails: MemberDetails;
  memberStats: MemberStats | null;
  todayCheckIns: CheckIn[];
  upcomingBookings: Booking[];
  schedule: Schedule;
  dates: Record<string, string>;
  paymentHistory: PaymentHistory[];
  billingDetails: BillingDetails | null;
}




