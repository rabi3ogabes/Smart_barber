// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'Smart Barber';

  @override
  String get languageTitle => 'Choose your language';

  @override
  String get languageSubtitle => 'اختر لغتك';

  @override
  String get languageChangeLater =>
      'You can change this later in your profile.';

  @override
  String get phoneTitle => 'Sign in with your mobile';

  @override
  String get phoneSubtitle => 'We’ll send you a 6-digit code.';

  @override
  String get phoneLabel => 'Mobile number';

  @override
  String get phoneHint => '5512 3456';

  @override
  String get phoneInvalid => 'Enter a valid mobile number.';

  @override
  String get sendCode => 'Send code';

  @override
  String get sessionExpired => 'Your session ended. Please sign in again.';

  @override
  String get otpTitle => 'Enter the code';

  @override
  String otpSubtitle(String phone) {
    return 'We sent it to $phone';
  }

  @override
  String get otpLabel => '6-digit code';

  @override
  String get otpInvalidFormat => 'Enter the 6 digits from the message.';

  @override
  String get verify => 'Verify';

  @override
  String resendIn(int seconds) {
    return 'Resend code in ${seconds}s';
  }

  @override
  String get resend => 'Resend code';

  @override
  String get codeResent => 'A new code is on its way.';

  @override
  String get changeNumber => 'Change number';

  @override
  String get tabHome => 'Home';

  @override
  String get tabBook => 'Book';

  @override
  String get tabAiStudio => 'AI Studio';

  @override
  String get tabAppointments => 'Visits';

  @override
  String get tabProfile => 'Profile';

  @override
  String get greetingMorning => 'Good morning';

  @override
  String get greetingAfternoon => 'Good afternoon';

  @override
  String get greetingEvening => 'Good evening';

  @override
  String get homeSoonTitle => 'Your salon, one tap away';

  @override
  String get homeSoonBody =>
      'Your next appointment, favourite services and rewards will appear here.';

  @override
  String get bookSoonTitle => 'Booking opens soon';

  @override
  String get bookSoonBody =>
      'Choose a service, your barber and a time — all in a few taps.';

  @override
  String get appointmentsSoonTitle => 'No appointments yet';

  @override
  String get appointmentsSoonBody =>
      'Upcoming and past visits will be listed here.';

  @override
  String get profileTitle => 'Profile';

  @override
  String get profileGuestName => 'Welcome';

  @override
  String get profileLanguage => 'Language';

  @override
  String get profileTheme => 'Appearance';

  @override
  String profileVersion(String version) {
    return 'Version $version';
  }

  @override
  String get signOutConfirmTitle => 'Sign out?';

  @override
  String get signOutConfirmBody => 'You’ll need a new code to sign in again.';

  @override
  String greetingWithName(String greeting, String name) {
    return '$greeting, $name';
  }

  @override
  String get accountDeleted =>
      'Your account was deleted. Your salons keep only anonymous records.';

  @override
  String get addToCalendar => 'Add to calendar';

  @override
  String get anyBarber => 'Any available barber';

  @override
  String get anyBarberHint => 'We’ll seat you with the first free barber.';

  @override
  String bookAgain(String services) {
    return 'Book again: $services';
  }

  @override
  String get bookAnother => 'Book another';

  @override
  String get bookNow => 'Book now';

  @override
  String get bookingCancelled => 'Booking cancelled.';

  @override
  String get bookingConfirmedTitle => 'You’re booked';

  @override
  String get bookingDetailTitle => 'Appointment';

  @override
  String get bookingPendingBody =>
      'The salon will confirm shortly. We’ll let you know.';

  @override
  String get bookingPendingTitle => 'Request sent';

  @override
  String get branchPickerTitle => 'Choose a branch';

  @override
  String get bundlesTitle => 'Packages';

  @override
  String get callSalon => 'Call';

  @override
  String get cameraPermissionBody =>
      'Allow camera access in Settings, or type the salon code instead.';

  @override
  String get cameraPermissionTitle => 'Camera access is off';

  @override
  String get cameraUnavailable => 'The camera isn’t available';

  @override
  String get cancelBooking => 'Cancel booking';

  @override
  String get cancelBookingBody => 'This frees the time for someone else.';

  @override
  String get cancelBookingTitle => 'Cancel this appointment?';

  @override
  String cancelPolicy(String day, String time) {
    return 'Free changes until $day, $time. After that, please call the salon.';
  }

  @override
  String get cancelPolicyAnytime =>
      'You can change or cancel up to the start time.';

  @override
  String get cannotRescheduleBody =>
      'This appointment can no longer be changed in the app. Please call the salon.';

  @override
  String get cannotRescheduleTitle => 'Can’t change this appointment';

  @override
  String get changePhoto => 'Change photo';

  @override
  String get closedToday => 'Closed today';

  @override
  String get confirm => 'Confirm';

  @override
  String get confirmBooking => 'Confirm booking';

  @override
  String get confirmNewTime => 'Confirm new time';

  @override
  String get currentSalon => 'Your salon';

  @override
  String get deleteAccount => 'Delete my account';

  @override
  String get deleteAccountBody =>
      'You’ll be signed out on every device. Your name and number are removed from every salon you visited; receipts stay as anonymous records. This can’t be undone.';

  @override
  String get deleteAccountConfirm => 'Delete';

  @override
  String get deleteAccountHint =>
      'Removes your profile, photo and visit notes.';

  @override
  String get deleteAccountTitle => 'Delete your account?';

  @override
  String get directions => 'Directions';

  @override
  String get discount => 'Discount';

  @override
  String durationHours(int hours) {
    return '$hours h';
  }

  @override
  String durationHoursMinutes(int hours, int minutes) {
    return '$hours h $minutes min';
  }

  @override
  String durationMinutes(int minutes) {
    return '$minutes min';
  }

  @override
  String get editName => 'Edit name';

  @override
  String get keepBooking => 'Keep it';

  @override
  String get nameLabel => 'Your name';

  @override
  String get nextAppointment => 'Next appointment';

  @override
  String get noBranchesBody => 'This salon has no open branch right now.';

  @override
  String get noBranchesTitle => 'No branch available';

  @override
  String get noNextAppointment => 'You have no upcoming appointment.';

  @override
  String get noPastBody => 'Completed and cancelled visits appear here.';

  @override
  String get noPastTitle => 'No past visits';

  @override
  String get noServicesBody =>
      'This branch has no services you can book online yet.';

  @override
  String get noServicesTitle => 'No services online';

  @override
  String get noSlotsBody => 'Try another day or another barber.';

  @override
  String get noSlotsTitle => 'No free times this day';

  @override
  String get noUpcomingBody => 'Book your next visit in a few taps.';

  @override
  String get noUpcomingTitle => 'No upcoming visits';

  @override
  String get notesHint => 'Anything the barber should know';

  @override
  String get notesLabel => 'Note (optional)';

  @override
  String get notificationSettings => 'Notifications';

  @override
  String get notifyBookingUpdates => 'Booking updates';

  @override
  String get notifyBookingUpdatesHint =>
      'Confirmations, changes and cancellations.';

  @override
  String get notifyOffers => 'Offers';

  @override
  String get notifyOffersHint => 'Promotions from salons you visit.';

  @override
  String get notifyReminders => 'Reminders';

  @override
  String get notifyRemindersHint =>
      'A day before and two hours before your appointment.';

  @override
  String get notifySystemHint =>
      'You can also turn notifications off in your phone’s settings.';

  @override
  String openToday(String hours) {
    return 'Open today $hours';
  }

  @override
  String get past => 'Past';

  @override
  String get payAtSalon => 'You pay at the salon.';

  @override
  String get photoUpdated => 'Photo updated.';

  @override
  String get popularServices => 'Popular services';

  @override
  String get rateLastVisit => 'How was your last visit?';

  @override
  String rateLastVisitWith(String barber) {
    return 'How was your visit with $barber?';
  }

  @override
  String get rateVisit => 'Rate your visit';

  @override
  String get rateVisitBody =>
      'Your rating helps the salon and other customers.';

  @override
  String get rateVisitTitle => 'Rate your visit';

  @override
  String get ratingCommentHint => 'What did you like? What could be better?';

  @override
  String get ratingCommentLabel => 'Comment (optional)';

  @override
  String get ratingRequired => 'Choose 1 to 5 stars.';

  @override
  String get ratingSubmit => 'Send rating';

  @override
  String get ratingThanks => 'Thanks for your rating.';

  @override
  String get reschedule => 'Reschedule';

  @override
  String rescheduleCurrent(String day, String time) {
    return 'Currently $day at $time';
  }

  @override
  String get rescheduled => 'Appointment moved.';

  @override
  String salonBranches(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count branches',
      one: '1 branch',
    );
    return '$_temp0';
  }

  @override
  String get salonChooseAnother => 'Choose another salon';

  @override
  String get salonCodeHint => 'e.g. elite-barbers';

  @override
  String get salonCodeLabel => 'Salon code or link';

  @override
  String get salonCodeNotFound => 'We couldn’t find this salon.';

  @override
  String get salonCodeRequired => 'Enter the salon code or link.';

  @override
  String get salonEntrySubtitle =>
      'Scan the QR code at the salon, use its link, or enter its code.';

  @override
  String get salonEntryTitle => 'Find your salon';

  @override
  String get salonLinkNotFoundBody =>
      'The link may be old or the salon may be closed.';

  @override
  String get salonOpen => 'Open salon';

  @override
  String get salonScanHint => 'Point the camera at the salon’s QR code.';

  @override
  String get salonScanQr => 'Scan QR code';

  @override
  String get salonSearchEmpty => 'No salons found';

  @override
  String get salonSearchEmptyBody =>
      'Only salons that chose to appear in search are listed. Ask your salon for its QR code.';

  @override
  String get salonSearchHelper => 'At least 2 letters';

  @override
  String get salonSearchLabel => 'Salon name';

  @override
  String get salonSearchTitle => 'Search';

  @override
  String get salonYours => 'Your salons';

  @override
  String get salonYoursEmpty => 'Salons you book with will appear here.';

  @override
  String get save => 'Save';

  @override
  String get servicesTitle => 'Services';

  @override
  String get slotTakenAlternatives => 'Next free times';

  @override
  String get slotTakenMessage =>
      'Someone just booked that time. Please pick another one.';

  @override
  String get specialtyBeard => 'Beard';

  @override
  String get specialtyClassicCut => 'Classic cut';

  @override
  String get specialtyColoring => 'Colouring';

  @override
  String get specialtyFacial => 'Facial';

  @override
  String get specialtyFade => 'Fade';

  @override
  String get specialtyKids => 'Kids';

  @override
  String get specialtyLongHair => 'Long hair';

  @override
  String get specialtyShave => 'Shave';

  @override
  String get specialtyStyling => 'Styling';

  @override
  String starsLabel(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count stars',
      one: '1 star',
    );
    return '$_temp0';
  }

  @override
  String get statusArrived => 'Arrived';

  @override
  String get statusCancelled => 'Cancelled';

  @override
  String get statusCompleted => 'Completed';

  @override
  String get statusConfirmed => 'Confirmed';

  @override
  String get statusInService => 'In the chair';

  @override
  String get statusNoShow => 'Missed';

  @override
  String get statusPending => 'Awaiting confirmation';

  @override
  String get statusUnknown => 'Updated';

  @override
  String get stepBarber => 'Choose your barber';

  @override
  String stepOf(int current, int total) {
    return '$current of $total';
  }

  @override
  String get stepServices => 'Choose services';

  @override
  String get stepSummary => 'Review and confirm';

  @override
  String get stepTime => 'Pick a time';

  @override
  String get switchSalon => 'Change salon';

  @override
  String get tax => 'VAT';

  @override
  String get timelineRescheduled => 'Rescheduled';

  @override
  String get timelineTitle => 'History';

  @override
  String get today => 'Today';

  @override
  String get total => 'Total';

  @override
  String get upcoming => 'Upcoming';

  @override
  String get viewBooking => 'View appointment';

  @override
  String get yourRating => 'Your rating';

  @override
  String get cannotOpenLink => 'We couldn’t open this on your phone.';

  @override
  String get loyaltyTitle => 'My rewards';

  @override
  String get loyaltyHomeBody =>
      'Your punch card, points and membership at this salon.';

  @override
  String get loyaltyEmptyTitle => 'No rewards yet';

  @override
  String get loyaltyEmptyBody =>
      'This salon hasn’t started a loyalty program yet. Check back soon.';

  @override
  String get loyaltyRewardReady => 'Reward ready';

  @override
  String get loyaltyRewardReadyBody =>
      'Your reward is ready. Ask at the till on your next visit.';

  @override
  String loyaltyPunchesOf(String n, String of) {
    return '$n / $of';
  }

  @override
  String loyaltyVisitsToGo(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count more visits to your reward',
      one: '1 more visit to your reward',
    );
    return '$_temp0';
  }

  @override
  String loyaltyPoints(String n) {
    return '$n points';
  }

  @override
  String loyaltyPointsWorth(String amount) {
    return 'Worth $amount';
  }

  @override
  String get loyaltyHistory => 'History';

  @override
  String get loyaltyEntryEarn => 'Earned';

  @override
  String get loyaltyEntryRedeem => 'Used';

  @override
  String get loyaltyEntryExpire => 'Expired';

  @override
  String get loyaltyEntryReverse => 'Refunded';

  @override
  String get loyaltyEntryAdjust => 'Adjusted';

  @override
  String get loyaltyFootnote =>
      'Rewards are earned on paid visits and used at the salon.';

  @override
  String get membershipsTitle => 'Memberships';

  @override
  String get membershipActive => 'Active';

  @override
  String get membershipPaused => 'Paused';

  @override
  String get membershipCancelled => 'Cancelled';

  @override
  String get membershipExpired => 'Expired';

  @override
  String membershipPausedUntil(String date) {
    return 'Paused until $date';
  }

  @override
  String membershipEndsOn(String date) {
    return 'Ends $date';
  }

  @override
  String membershipRenewsOn(String date) {
    return 'Renews $date';
  }

  @override
  String membershipUsedOf(int used, int of) {
    return '$used of $of used';
  }

  @override
  String get addFavourite => 'Add to favourites';

  @override
  String get removeFavourite => 'Remove from favourites';

  @override
  String get barberBusySoon =>
      'Your barber has no free time soon — these are with another barber.';

  @override
  String get beard => 'Beard';

  @override
  String get hair => 'Hair';

  @override
  String get chooseAnotherTime => 'Choose another time';

  @override
  String get guardNumbersLabel => 'Guards';

  @override
  String get guardSides => 'Sides';

  @override
  String get guardTop => 'Top';

  @override
  String get guardBack => 'Back';

  @override
  String get historyEmptyTitle => 'No haircut history yet';

  @override
  String get historyEmptyBody =>
      'After each visit your barber records the style here, so you can ask for the same next time.';

  @override
  String get noTimesSoon => 'No free times in the next two weeks.';

  @override
  String get nothingRecorded =>
      'Your barber didn’t record a style for this visit.';

  @override
  String get nothingToRepeat => 'There’s no completed visit to repeat yet.';

  @override
  String get photoConsentTitle => 'Keep photos of my cuts here';

  @override
  String get photoConsentBody =>
      'Private to you and the salon’s barbers, so they can repeat your cut. Turn off to delete them.';

  @override
  String photoOf(String angle) {
    return 'Photo: $angle';
  }

  @override
  String get productsLabel => 'Products';

  @override
  String get servicesLabel => 'Services';

  @override
  String get sameAsLastTime => 'Same as last time';

  @override
  String get styleHistory => 'History';

  @override
  String get visitDetail => 'Your visit';

  @override
  String withBarber(String name) {
    return 'with $name';
  }

  @override
  String get withdraw => 'Turn off and delete';

  @override
  String get withdrawPhotosTitle => 'Delete my photos?';

  @override
  String get withdrawPhotosBody =>
      'The salon will stop taking photos of your cuts and the ones it has will be deleted. You can turn this on again any time.';

  @override
  String get aiPromoTitle => 'Try a style on your own photo';

  @override
  String get aiPromoBody => 'Preview a cut on your photo before you book it.';

  @override
  String get aiStudioTitle => 'AI Hair Studio';

  @override
  String get aiNotOfferedTitle => 'Not offered at this salon';

  @override
  String get aiNotOfferedBody =>
      'This salon hasn’t turned on AI Hair Studio yet.';

  @override
  String aiTriesLeft(int count, int limit) {
    return '$count of $limit try-ons left today';
  }

  @override
  String get aiDailyLimitReached =>
      'You’ve used today’s try-ons. Come back tomorrow for more.';

  @override
  String get aiSalonQuotaReached =>
      'Try-ons are paused at this salon for this month.';

  @override
  String get aiAddPhoto => 'Add a photo';

  @override
  String get aiAddPhotoBody =>
      'Take a clear, front-facing photo. Only you can see it.';

  @override
  String aiPrivacyNote(int days) {
    return 'Your photo stays private. It’s deleted automatically after $days days, or whenever you choose.';
  }

  @override
  String get aiContinueLastPhoto => 'Use my last photo';

  @override
  String get aiGuideTitle => 'Get a good photo';

  @override
  String get aiGuideFace => 'Face the camera, head inside the oval';

  @override
  String get aiGuideLight => 'Even light, no strong shadows';

  @override
  String get aiGuideClear => 'No hat or sunglasses; hair off the face';

  @override
  String get aiTakePhoto => 'Take a photo';

  @override
  String get aiChoosePhoto => 'Choose from gallery';

  @override
  String get aiUploading => 'Uploading your photo…';

  @override
  String get aiPhotoReadError =>
      'We couldn’t read that photo. Please try another.';

  @override
  String get aiPickHairStyle => 'Haircut';

  @override
  String get aiPickBeard => 'Beard';

  @override
  String get aiPickLength => 'Length';

  @override
  String get aiPickFade => 'Fade';

  @override
  String get aiPickColour => 'Colour';

  @override
  String get aiKeepAsIs => 'Keep as is';

  @override
  String get aiTryItOn => 'Try it on';

  @override
  String get aiChooseSomething => 'Choose at least one change to try.';

  @override
  String get aiGeneratingTitle => 'Creating your preview…';

  @override
  String get aiGeneratingQueued => 'Waiting for a free slot';

  @override
  String get aiGeneratingProcessing =>
      'Styling your photo — this usually takes under a minute';

  @override
  String get aiGeneratingSlow =>
      'This is taking longer than usual. We’ll keep checking.';

  @override
  String get aiBefore => 'Before';

  @override
  String get aiAfter => 'After';

  @override
  String get aiCompareHint => 'Drag to compare';

  @override
  String get aiPreviewDisclaimer =>
      'A preview to help you choose. The real result depends on your hair.';

  @override
  String get aiTryAnother => 'Try another';

  @override
  String get aiSave => 'Save';

  @override
  String get aiSaved => 'Saved';

  @override
  String get aiBookThisStyle => 'Book this style';

  @override
  String get aiShare => 'Share';

  @override
  String get aiRetry => 'Try again';

  @override
  String get aiUseAnotherPhoto => 'Use another photo';

  @override
  String get aiDeletePhoto => 'Delete my photo';

  @override
  String get aiDeletePhotoTitle => 'Delete this photo?';

  @override
  String get aiDeletePhotoBody =>
      'Your photo and every preview made from it, including saved ones, will be deleted.';

  @override
  String get aiDeleted => 'Your photo was deleted.';

  @override
  String get aiSavedStyles => 'Saved styles';

  @override
  String get aiRemoveSaved => 'Remove from saved';

  @override
  String get aiSuitsMeTitle => 'Which style suits me?';

  @override
  String get aiSuitsMeBody =>
      'Answer three quick questions and get suggestions from this salon’s styles.';

  @override
  String get aiQuizMaintenance => 'How much styling time do you want?';

  @override
  String get aiQuizLength => 'Which length do you prefer?';

  @override
  String get aiQuizVibe => 'What look are you after?';

  @override
  String get aiMaintenanceLow => 'Little';

  @override
  String get aiMaintenanceMedium => 'Some';

  @override
  String get aiMaintenanceHigh => 'I enjoy styling';

  @override
  String get aiLengthShort => 'Short';

  @override
  String get aiLengthMedium => 'Medium';

  @override
  String get aiLengthLong => 'Long';

  @override
  String get aiVibeClassic => 'Classic';

  @override
  String get aiVibeModern => 'Modern';

  @override
  String get aiVibeBold => 'Bold';

  @override
  String get aiVibeNatural => 'Natural';

  @override
  String get aiShowSuggestions => 'Show suggestions';

  @override
  String get aiTopPick => 'Top suggestion';

  @override
  String get aiAlternative => 'Also worth a look';

  @override
  String get aiNoSuggestionTitle => 'No close match';

  @override
  String get aiNoSuggestionBody =>
      'None of this salon’s styles match those answers closely. Try different answers, or ask your barber.';

  @override
  String get aiTryThis => 'Try it on my photo';

  @override
  String get aiFadeNone => 'No fade';

  @override
  String get aiFadeLow => 'Low';

  @override
  String get aiFadeMid => 'Mid';

  @override
  String get aiFadeHigh => 'High';

  @override
  String get aiFadeSkin => 'Skin';

  @override
  String get aiColourNatural => 'Natural';

  @override
  String get aiColourBlack => 'Black';

  @override
  String get aiColourDarkBrown => 'Dark brown';

  @override
  String get aiColourLightBrown => 'Light brown';

  @override
  String get aiColourGrey => 'Grey';

  @override
  String aiWithBarber(String name) {
    return 'with $name';
  }

  @override
  String get rebookTitle => 'Time for a fresh cut?';

  @override
  String rebookBody(int days, String date) {
    return 'You usually come every $days days — we expected you around $date.';
  }

  @override
  String get remindMeLater => 'Remind me later';

  @override
  String get remindLaterDone => 'We’ll remind you again in a few days.';

  @override
  String get queueTitle => 'Walk-in queue';

  @override
  String get queueWalkIn => 'Walk in now';

  @override
  String queueWaitNow(int minutes) {
    return 'About $minutes min wait right now';
  }

  @override
  String get queueClosedToday => 'The queue is closed for the rest of today.';

  @override
  String get queueJoinTitle => 'Join the queue';

  @override
  String get queueJoinBody =>
      'No appointment? Join the line and see your place live.';

  @override
  String get queueBranch => 'Branch';

  @override
  String queueBranchWait(int count, int minutes) {
    return '$count waiting · about $minutes min';
  }

  @override
  String get queueServices => 'What would you like?';

  @override
  String get queueBarber => 'Barber';

  @override
  String get queuePickService =>
      'Choose at least one service to see your wait.';

  @override
  String queueWaitIfJoin(int minutes) {
    return 'About $minutes min wait if you join now';
  }

  @override
  String get queueJoin => 'Join now';

  @override
  String get queueJoined => 'You’re in the queue.';

  @override
  String queuePosition(int position) {
    return 'You’re number $position';
  }

  @override
  String queueAhead(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count people ahead of you',
      one: '1 person ahead of you',
    );
    return '$_temp0';
  }

  @override
  String queueEstimate(String time, int minutes) {
    return 'Your turn around $time (about $minutes min)';
  }

  @override
  String get queueNoEstimate => 'We’ll let you know when a chair is free.';

  @override
  String get queueYourTurn => 'It’s your turn!';

  @override
  String queueGoToBarber(String name) {
    return 'Please go to $name.';
  }

  @override
  String get queueGoToChair => 'Please come to the front desk.';

  @override
  String get queueInChair => 'You’re in the chair';

  @override
  String get queueEnjoy => 'Enjoy your cut.';

  @override
  String get queueLiveNote =>
      'This updates by itself. We’ll also notify you when you’re next.';

  @override
  String get queueLeave => 'Leave the queue';

  @override
  String get queueLeaveTitle => 'Leave the queue?';

  @override
  String get queueLeaveBody => 'You’ll lose your place in line.';

  @override
  String get queueStay => 'Stay';

  @override
  String get queueLeft => 'You left the queue.';

  @override
  String get matchNote =>
      'Suggested matches for your services — a guide, not a guarantee.';

  @override
  String matchScore(int score) {
    return '$score% match';
  }

  @override
  String bestMatch(int score) {
    return 'Best match · $score%';
  }

  @override
  String get notificationsTitle => 'Notifications';

  @override
  String get notificationsReadAll => 'Mark all read';

  @override
  String get notificationsEmptyTitle => 'Nothing here yet';

  @override
  String get notificationsEmptyBody =>
      'Booking updates, reminders and rewards from the salon will appear here.';

  @override
  String get messagingTitle => 'WhatsApp and SMS';

  @override
  String get messagingHint =>
      'The salon only messages you here if you agree. Reply STOP on WhatsApp at any time to stop.';

  @override
  String get consentWhatsappUpdates => 'Booking updates on WhatsApp';

  @override
  String get consentWhatsappUpdatesHint =>
      'Confirmations, changes and reminders.';

  @override
  String get consentWhatsappOffers => 'Offers on WhatsApp';

  @override
  String get consentWhatsappOffersHint => 'Occasional offers from the salon.';

  @override
  String get consentSmsOffers => 'Offers by SMS';

  @override
  String get consentSmsOffersHint =>
      'Occasional offers from the salon by text message.';

  @override
  String get consentWhatsappUnavailable =>
      'This salon doesn’t send WhatsApp messages yet.';

  @override
  String get walletTitle => 'My digital card';

  @override
  String get walletEntryTitle => 'Digital stamp card';

  @override
  String get walletEntryBody =>
      'Add it to your phone’s wallet and see every visit.';

  @override
  String get walletUnavailableTitle => 'No digital card here yet';

  @override
  String get walletUnavailableBody =>
      'This salon doesn’t offer digital stamp cards yet.';

  @override
  String get walletInactive =>
      'This card is paused by the salon. Your stamps are kept.';

  @override
  String get walletVisitsLabel => 'Haircuts';

  @override
  String walletHaircuts(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count haircuts so far',
      one: '1 haircut so far',
      zero: 'No haircuts yet',
    );
    return '$_temp0';
  }

  @override
  String walletStampsLeft(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count more stamps to your reward',
      one: '1 more stamp to your reward',
      zero: 'Your reward is on the next visit',
    );
    return '$_temp0';
  }

  @override
  String walletRewardReadyBody(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count rewards are ready — ask at the desk on your next visit.',
      one: 'Your reward is ready — ask at the desk on your next visit.',
    );
    return '$_temp0';
  }

  @override
  String walletRewardReady(String n) {
    return '$n ready';
  }

  @override
  String get walletGetTitle => 'Your stamp card, in your pocket';

  @override
  String get walletGetBody =>
      'A digital card with your stamps and every haircut, always up to date.';

  @override
  String get walletGetPointStamps =>
      'Stamps are added automatically when you pay at the salon.';

  @override
  String get walletGetPointWallet =>
      'Add it to Apple Wallet or Google Wallet in one tap.';

  @override
  String get walletGetPointPhones =>
      'Works on every phone through the web card.';

  @override
  String get walletGetCta => 'Get my card';

  @override
  String get walletAddApple => 'Add to Apple Wallet';

  @override
  String get walletAddGoogle => 'Add to Google Wallet';

  @override
  String get walletInApple => 'In Apple Wallet · open';

  @override
  String get walletInGoogle => 'In Google Wallet · open';

  @override
  String get walletOpenWeb => 'Open web card';

  @override
  String get walletWebHint =>
      'Save the web card to your home screen to keep it one tap away.';

  @override
  String get walletOpenFailed => 'Couldn’t open the card. Please try again.';

  @override
  String get walletShowAtDesk => 'Show this at the desk';

  @override
  String get walletQrLabel => 'Card QR code for the reception to scan';

  @override
  String get walletDeskCode => 'Desk code';

  @override
  String get walletCopyCode => 'Copy code';

  @override
  String get walletCodeCopied => 'Code copied';

  @override
  String get nearbyTitle => 'Welcome me when I pass by';

  @override
  String get nearbyBody =>
      'Get a short note from the salon when you’re nearby — never more often than the salon’s limit.';

  @override
  String get nearbyPrivacy =>
      'Only entering the salon’s area is used. Your route is never tracked or stored.';

  @override
  String get nearbyNeedsAlways =>
      'Allow location “Always” so this works when the app is closed.';

  @override
  String get nearbyPermissionNeeded =>
      'Location access is needed for nearby alerts.';

  @override
  String get nearbyOpenSettings => 'Open settings';

  @override
  String get nearbyOnToast => 'Nearby alerts are on';

  @override
  String get nearbyOffToast => 'Nearby alerts are off';

  @override
  String get nearbyRetry => 'Couldn’t load nearby alerts. Retry';
}
