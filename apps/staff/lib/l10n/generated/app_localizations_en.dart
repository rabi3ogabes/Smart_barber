// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'Smart Barber Staff';

  @override
  String get loginTitle => 'Staff sign in';

  @override
  String get loginSubtitle =>
      'Use the email and password from your salon invitation.';

  @override
  String get email => 'Email';

  @override
  String get password => 'Password';

  @override
  String get signIn => 'Sign in';

  @override
  String get emailInvalid => 'Enter a valid email address.';

  @override
  String get passwordRequired => 'Enter your password.';

  @override
  String get twoFactorTitle => 'Two-factor authentication';

  @override
  String get twoFactorSubtitle =>
      'Enter the 6-digit code from your authenticator app.';

  @override
  String get recoverySubtitle => 'Enter one of your saved recovery codes.';

  @override
  String get code => 'Authentication code';

  @override
  String get recoveryCode => 'Recovery code';

  @override
  String get verify => 'Verify';

  @override
  String get useRecovery => 'Use a recovery code instead';

  @override
  String get useAuthenticator => 'Use the authenticator app';

  @override
  String get codeRequired => 'Enter the code.';

  @override
  String get salonPickerTitle => 'Choose a salon';

  @override
  String get salonPickerSubtitle =>
      'You work in more than one salon. You can switch later by signing in again.';

  @override
  String get sessionExpired => 'Your session ended. Please sign in again.';

  @override
  String get startOver => 'Start over';

  @override
  String get tabToday => 'Today';

  @override
  String get tabQueue => 'Queue';

  @override
  String get tabCustomers => 'Customers';

  @override
  String get tabPos => 'POS';

  @override
  String get tabMe => 'Me';

  @override
  String get posSoonTitle => 'Checkout';

  @override
  String get posSoonBody => 'Take payments and tips right from your phone.';

  @override
  String get meTitle => 'Me';

  @override
  String get meSalon => 'Salon';

  @override
  String get meRoles => 'Role';

  @override
  String get meLanguage => 'Language';

  @override
  String get meTheme => 'Appearance';

  @override
  String get roleOwner => 'Owner';

  @override
  String get roleGeneralManager => 'General manager';

  @override
  String get roleBranchManager => 'Branch manager';

  @override
  String get roleReceptionist => 'Receptionist';

  @override
  String get roleBarber => 'Barber';

  @override
  String get roleAccountant => 'Accountant';

  @override
  String get roleMarketingManager => 'Marketing manager';

  @override
  String get roleInventoryManager => 'Inventory manager';

  @override
  String get signOutConfirmTitle => 'Sign out?';

  @override
  String get signOutConfirmBody =>
      'You’ll need your password to sign in again.';

  @override
  String get actionArrived => 'Customer arrived';

  @override
  String get actionStart => 'Start service';

  @override
  String get actionComplete => 'Complete';

  @override
  String get addService => 'Add a service or add-on';

  @override
  String get addServiceTitle => 'Add to this visit';

  @override
  String addedToSale(String total) {
    return 'Added. Total now $total';
  }

  @override
  String get askPhotoConsent => 'Customer agrees to photos';

  @override
  String get backToToday => 'Back to today';

  @override
  String get beardStyle => 'Beard';

  @override
  String get bookingTitle => 'Booking';

  @override
  String get cancelRequest => 'Cancel request';

  @override
  String get consentAgreed => 'They agree';

  @override
  String consentBody(String name) {
    return 'Ask $name: may we keep photos of their cut here, privately, to repeat it next time? They can withdraw this any time in their app.';
  }

  @override
  String get consentTitle => 'Photo consent';

  @override
  String get customerCardTitle => 'Customer';

  @override
  String customerNote(String note) {
    return 'Customer note: $note';
  }

  @override
  String get customersHintTitle => 'Find a customer';

  @override
  String get customersHintBody =>
      'Search by name or phone to open their card and history.';

  @override
  String get decrease => 'Less';

  @override
  String get increase => 'More';

  @override
  String get discount => 'Discount';

  @override
  String get favouriteStyles => 'Favourite styles';

  @override
  String get fromDate => 'From';

  @override
  String get toDate => 'To';

  @override
  String get guardNumbers => 'Guard numbers';

  @override
  String get guardSides => 'Sides';

  @override
  String get guardTop => 'Top';

  @override
  String get guardBack => 'Back';

  @override
  String get hairStyle => 'Hair';

  @override
  String get inTheChair => 'In the chair';

  @override
  String get nextUp => 'Next up';

  @override
  String get timelineToday => 'Today’s timeline';

  @override
  String get lastStyle => 'Last style';

  @override
  String lastVisitOn(String date, String services) {
    return 'Last visit $date: $services';
  }

  @override
  String get loyalty => 'Loyalty';

  @override
  String minutes(int count) {
    return '$count min';
  }

  @override
  String get mySchedule => 'My schedule';

  @override
  String get myTakingsToday => 'My takings today';

  @override
  String get noBookingsToday => 'No bookings today';

  @override
  String get noBookingsTodayBody => 'New bookings appear here as they come in.';

  @override
  String get noCustomersFound => 'No customers found';

  @override
  String get noHistoryYet => 'No visits recorded yet.';

  @override
  String get noPhotoConsent => 'No photo consent at this salon yet.';

  @override
  String get noShifts => 'No working hours';

  @override
  String get noShiftsBody =>
      'Your manager hasn’t set your hours for the next two weeks.';

  @override
  String noShowsCount(int count) {
    return '$count no-shows';
  }

  @override
  String get noTimeOff => 'No time-off requests';

  @override
  String get noTimeOffBody =>
      'Request days off here; your manager approves them.';

  @override
  String get noteForCustomer => 'Note for the customer';

  @override
  String get noteForCustomerHint => 'Shown in their app, e.g. styling tips.';

  @override
  String get privateNote => 'Private note';

  @override
  String get privateNoteHint => 'Staff only. Never shown to the customer.';

  @override
  String notesLabel(String notes) {
    return 'Notes: $notes';
  }

  @override
  String owes(String amount) {
    return 'Owes $amount';
  }

  @override
  String photoAngle(String angle) {
    return 'Photo: $angle';
  }

  @override
  String get photosAllowed => 'Photos allowed';

  @override
  String get photosNotAllowed => 'No photos';

  @override
  String get pickValidDates => 'Choose a start and an end date.';

  @override
  String pointsCount(int count) {
    return '$count pts';
  }

  @override
  String prefersBarber(String name) {
    return 'Prefers $name';
  }

  @override
  String privateNoteLine(String note) {
    return 'Private: $note';
  }

  @override
  String get productsHint => 'Comma-separated, e.g. matte wax';

  @override
  String productsLine(String products) {
    return 'Products: $products';
  }

  @override
  String get productsUsed => 'Products used';

  @override
  String get reasonOptional => 'Reason (optional)';

  @override
  String get recordStyle => 'Record the style';

  @override
  String get requestTimeOff => 'Request time off';

  @override
  String get rewardReady => 'Reward ready';

  @override
  String get salePaid => 'Paid. Thank you!';

  @override
  String get saleReadyForYou => 'Ready to take payment at the till.';

  @override
  String get saleSentToReception =>
      'Sent to reception — the customer pays at the till.';

  @override
  String get saleTitle => 'Sale';

  @override
  String get saveAndContinue => 'Save and continue';

  @override
  String get searchCustomers => 'Search';

  @override
  String get searchCustomersHint => 'Name or phone';

  @override
  String get sendRequest => 'Send request';

  @override
  String servicesCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count services',
      one: '1 service',
    );
    return '$_temp0';
  }

  @override
  String get statusPending => 'Pending';

  @override
  String get statusConfirmed => 'Confirmed';

  @override
  String get statusArrived => 'Arrived';

  @override
  String get statusInService => 'In service';

  @override
  String get statusCompleted => 'Completed';

  @override
  String get statusCancelled => 'Cancelled';

  @override
  String get statusNoShow => 'No-show';

  @override
  String get stylesUnavailable => 'Styles couldn’t load. Pull to retry.';

  @override
  String get takePhoto => 'Take a photo';

  @override
  String takeAnotherPhoto(int count) {
    return 'Take another photo ($count saved)';
  }

  @override
  String get takingsUnavailable => 'Takings couldn’t load right now.';

  @override
  String get timeOff => 'Time off';

  @override
  String get timeOffAnnual => 'Annual';

  @override
  String get timeOffSick => 'Sick';

  @override
  String get timeOffPersonal => 'Personal';

  @override
  String get timeOffOther => 'Other';

  @override
  String get timeOffApproved => 'Approved';

  @override
  String get timeOffRejected => 'Rejected';

  @override
  String get timeOffCancelled => 'Cancelled';

  @override
  String get timeOffPending => 'Pending';

  @override
  String tipsAmount(String amount) {
    return 'Tips $amount';
  }

  @override
  String get toTheTill => 'To the till';

  @override
  String get total => 'Total';

  @override
  String get visitHistory => 'Visit history';

  @override
  String visitsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count visits',
      one: '1 visit',
      zero: 'New customer',
    );
    return '$_temp0';
  }

  @override
  String get walkIn => 'Walk-in';

  @override
  String get captureTitle => 'What did you do?';

  @override
  String get queueBranch => 'Branch';

  @override
  String get queueAddWalkIn => 'Add walk-in';

  @override
  String get queueAdd => 'Add to the queue';

  @override
  String get queueAdded => 'Added to the queue.';

  @override
  String get queueNoBranchTitle => 'No branch';

  @override
  String get queueNoBranchBody => 'You aren’t assigned to a branch yet.';

  @override
  String get queueBarbers => 'Barbers';

  @override
  String get queueNoBarbers => 'No barber is working for the rest of today.';

  @override
  String get queueFreeNow => 'Free now';

  @override
  String queueInChairUntil(String time) {
    return 'In the chair until $time';
  }

  @override
  String queueBookedUntil(String time) {
    return 'Booked until $time';
  }

  @override
  String get queueCallNext => 'Call next';

  @override
  String get queueNobodyForYou =>
      'Nobody in line can be served by this chair right now.';

  @override
  String get queueLine => 'The line';

  @override
  String queueWaitingCount(int count) {
    return '$count waiting';
  }

  @override
  String get queueEmptyTitle => 'Nobody is waiting';

  @override
  String get queueEmptyBody =>
      'Walk-ins added here, or who join from the customer app, appear in order.';

  @override
  String queueWith(String name) {
    return 'with $name';
  }

  @override
  String queueAskedFor(String name) {
    return 'asked for $name';
  }

  @override
  String queueLikely(String name) {
    return 'likely $name';
  }

  @override
  String get queueVip => 'VIP';

  @override
  String get queueHasAppointment => 'Has an appointment';

  @override
  String get queueNormal => 'Normal';

  @override
  String get queueInChair => 'In the chair';

  @override
  String get queueCalled => 'Called';

  @override
  String queueEstimate(String time, int minutes) {
    return 'About $time ($minutes min)';
  }

  @override
  String get queueNoEstimate => 'No free time left today';

  @override
  String queueMovedBecause(String reason) {
    return 'Moved: $reason';
  }

  @override
  String queueCallTo(String name) {
    return 'Call to $name';
  }

  @override
  String get queueCallToMe => 'Call to my chair';

  @override
  String get queueStart => 'Start';

  @override
  String get queueFinish => 'Finish';

  @override
  String get queueMove => 'Move';

  @override
  String get queueLeft => 'Left';

  @override
  String queueMoveTitle(String name) {
    return 'Move $name';
  }

  @override
  String get queueNewPlace => 'New place in line';

  @override
  String get queueReason => 'Reason';

  @override
  String get queueReasonHint => 'Required. Kept in the audit log.';

  @override
  String get queueReasonRequired => 'Please give a short reason.';

  @override
  String get queueName => 'Name';

  @override
  String get queuePhone => 'Phone';

  @override
  String get queueServices => 'Services';

  @override
  String get queueBarber => 'Barber';

  @override
  String get queueAnyBarber => 'Any barber';

  @override
  String get queuePriority => 'Priority';

  @override
  String get notificationsTitle => 'Notifications';

  @override
  String get notificationsReadAll => 'Mark all read';

  @override
  String get notificationsEmptyTitle => 'No notifications';

  @override
  String get notificationsEmptyBody =>
      'New bookings for you and time-off decisions will appear here.';

  @override
  String get stockTitle => 'Stock check';

  @override
  String get stockCode => 'Barcode or SKU';

  @override
  String get stockCodeHint => 'Scan or type a code';

  @override
  String get stockScan => 'Scan barcode';

  @override
  String get stockFind => 'Look up';

  @override
  String get stockEmptyTitle => 'Scan a product';

  @override
  String get stockEmptyBody => 'See its price and how many are at your branch.';

  @override
  String get stockPrice => 'Price';

  @override
  String get stockOnHand => 'At this branch';

  @override
  String get stockProfessional => 'Professional use';

  @override
  String get stockUse => 'Used in a service';

  @override
  String stockUseTitle(String name) {
    return 'How many $name did you use?';
  }

  @override
  String get stockUsed => 'Recorded. Stock updated.';

  @override
  String get stockLess => 'Fewer';

  @override
  String get stockMore => 'More';

  @override
  String get stockRecord => 'Record';

  @override
  String get cameraPermissionTitle => 'Camera access is off';

  @override
  String get cameraPermissionBody =>
      'Allow camera access in Settings, or type the code instead.';

  @override
  String get cameraUnavailable => 'The camera isn’t available';

  @override
  String get commissionsTitle => 'My commissions';

  @override
  String get commissionsThisMonth => 'This month so far';

  @override
  String get commissionsThisMonthHint =>
      'Not yet on a statement. Refunds lower it.';

  @override
  String get commissionsServices => 'Services';

  @override
  String get commissionsProducts => 'Products';

  @override
  String get commissionsTips => 'Tips';

  @override
  String get commissionsStatements => 'Statements';

  @override
  String get commissionsEmptyTitle => 'No statements yet';

  @override
  String get commissionsEmptyBody =>
      'Your statements appear here when the salon prepares them.';

  @override
  String get commissionsApproved => 'Approved';

  @override
  String get commissionsDraft => 'Draft — may still change';

  @override
  String get commissionsStatement => 'Statement';

  @override
  String get commissionsDeductions => 'Deductions';

  @override
  String commissionsMinus(String amount) {
    return '−$amount';
  }

  @override
  String get commissionsNoLines => 'Nothing earned in this period.';

  @override
  String get commissionsRefund => 'refund';

  @override
  String get commissionsLockedNote =>
      'Approved and locked. Refunds after approval appear in your next statement.';

  @override
  String get walletStampTitle => 'Stamp a card';

  @override
  String get walletStampSubtitle => 'Scan a customer’s digital stamp card';

  @override
  String get walletCode => 'Card code';

  @override
  String get walletCodeHint => 'Scan the QR or type the desk code';

  @override
  String get walletScan => 'Scan card';

  @override
  String get walletFind => 'Find card';

  @override
  String get walletEmptyTitle => 'Scan the customer’s card';

  @override
  String get walletEmptyBody =>
      'Ask the customer to open their digital card, then scan its QR code.';

  @override
  String get walletStamps => 'Stamps';

  @override
  String get walletVisits => 'Haircuts';

  @override
  String walletStampsOf(int stamps, int required) {
    return '$stamps of $required stamps';
  }

  @override
  String get walletRewardReady => 'Reward ready';

  @override
  String walletRewardIs(String reward) {
    return 'Reward: $reward';
  }

  @override
  String get walletPaused => 'Paused';

  @override
  String get walletStampVisit => 'Stamp today’s visit';

  @override
  String get walletStamped => 'Visit stamped';

  @override
  String get walletStampedReward => 'Visit stamped — the reward is ready';

  @override
  String get walletAlreadyStamped => 'This card was already stamped today.';
}
