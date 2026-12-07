import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_ar.dart';
import 'app_localizations_en.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'generated/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale)
    : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
        delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
      ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('ar'),
    Locale('en'),
  ];

  /// No description provided for @appTitle.
  ///
  /// In en, this message translates to:
  /// **'Smart Barber'**
  String get appTitle;

  /// No description provided for @languageTitle.
  ///
  /// In en, this message translates to:
  /// **'Choose your language'**
  String get languageTitle;

  /// No description provided for @languageSubtitle.
  ///
  /// In en, this message translates to:
  /// **'اختر لغتك'**
  String get languageSubtitle;

  /// No description provided for @languageChangeLater.
  ///
  /// In en, this message translates to:
  /// **'You can change this later in your profile.'**
  String get languageChangeLater;

  /// No description provided for @phoneTitle.
  ///
  /// In en, this message translates to:
  /// **'Sign in with your mobile'**
  String get phoneTitle;

  /// No description provided for @phoneSubtitle.
  ///
  /// In en, this message translates to:
  /// **'We’ll send you a 6-digit code.'**
  String get phoneSubtitle;

  /// No description provided for @phoneLabel.
  ///
  /// In en, this message translates to:
  /// **'Mobile number'**
  String get phoneLabel;

  /// No description provided for @phoneHint.
  ///
  /// In en, this message translates to:
  /// **'5512 3456'**
  String get phoneHint;

  /// No description provided for @phoneInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid mobile number.'**
  String get phoneInvalid;

  /// No description provided for @sendCode.
  ///
  /// In en, this message translates to:
  /// **'Send code'**
  String get sendCode;

  /// No description provided for @sessionExpired.
  ///
  /// In en, this message translates to:
  /// **'Your session ended. Please sign in again.'**
  String get sessionExpired;

  /// No description provided for @otpTitle.
  ///
  /// In en, this message translates to:
  /// **'Enter the code'**
  String get otpTitle;

  /// No description provided for @otpSubtitle.
  ///
  /// In en, this message translates to:
  /// **'We sent it to {phone}'**
  String otpSubtitle(String phone);

  /// No description provided for @otpLabel.
  ///
  /// In en, this message translates to:
  /// **'6-digit code'**
  String get otpLabel;

  /// No description provided for @otpInvalidFormat.
  ///
  /// In en, this message translates to:
  /// **'Enter the 6 digits from the message.'**
  String get otpInvalidFormat;

  /// No description provided for @verify.
  ///
  /// In en, this message translates to:
  /// **'Verify'**
  String get verify;

  /// No description provided for @resendIn.
  ///
  /// In en, this message translates to:
  /// **'Resend code in {seconds}s'**
  String resendIn(int seconds);

  /// No description provided for @resend.
  ///
  /// In en, this message translates to:
  /// **'Resend code'**
  String get resend;

  /// No description provided for @codeResent.
  ///
  /// In en, this message translates to:
  /// **'A new code is on its way.'**
  String get codeResent;

  /// No description provided for @changeNumber.
  ///
  /// In en, this message translates to:
  /// **'Change number'**
  String get changeNumber;

  /// No description provided for @tabHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get tabHome;

  /// No description provided for @tabBook.
  ///
  /// In en, this message translates to:
  /// **'Book'**
  String get tabBook;

  /// No description provided for @tabAiStudio.
  ///
  /// In en, this message translates to:
  /// **'AI Studio'**
  String get tabAiStudio;

  /// No description provided for @tabAppointments.
  ///
  /// In en, this message translates to:
  /// **'Visits'**
  String get tabAppointments;

  /// No description provided for @tabProfile.
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get tabProfile;

  /// No description provided for @greetingMorning.
  ///
  /// In en, this message translates to:
  /// **'Good morning'**
  String get greetingMorning;

  /// No description provided for @greetingAfternoon.
  ///
  /// In en, this message translates to:
  /// **'Good afternoon'**
  String get greetingAfternoon;

  /// No description provided for @greetingEvening.
  ///
  /// In en, this message translates to:
  /// **'Good evening'**
  String get greetingEvening;

  /// No description provided for @homeSoonTitle.
  ///
  /// In en, this message translates to:
  /// **'Your salon, one tap away'**
  String get homeSoonTitle;

  /// No description provided for @homeSoonBody.
  ///
  /// In en, this message translates to:
  /// **'Your next appointment, favourite services and rewards will appear here.'**
  String get homeSoonBody;

  /// No description provided for @bookSoonTitle.
  ///
  /// In en, this message translates to:
  /// **'Booking opens soon'**
  String get bookSoonTitle;

  /// No description provided for @bookSoonBody.
  ///
  /// In en, this message translates to:
  /// **'Choose a service, your barber and a time — all in a few taps.'**
  String get bookSoonBody;

  /// No description provided for @appointmentsSoonTitle.
  ///
  /// In en, this message translates to:
  /// **'No appointments yet'**
  String get appointmentsSoonTitle;

  /// No description provided for @appointmentsSoonBody.
  ///
  /// In en, this message translates to:
  /// **'Upcoming and past visits will be listed here.'**
  String get appointmentsSoonBody;

  /// No description provided for @profileTitle.
  ///
  /// In en, this message translates to:
  /// **'Profile'**
  String get profileTitle;

  /// No description provided for @profileGuestName.
  ///
  /// In en, this message translates to:
  /// **'Welcome'**
  String get profileGuestName;

  /// No description provided for @profileLanguage.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get profileLanguage;

  /// No description provided for @profileTheme.
  ///
  /// In en, this message translates to:
  /// **'Appearance'**
  String get profileTheme;

  /// No description provided for @profileVersion.
  ///
  /// In en, this message translates to:
  /// **'Version {version}'**
  String profileVersion(String version);

  /// No description provided for @signOutConfirmTitle.
  ///
  /// In en, this message translates to:
  /// **'Sign out?'**
  String get signOutConfirmTitle;

  /// No description provided for @signOutConfirmBody.
  ///
  /// In en, this message translates to:
  /// **'You’ll need a new code to sign in again.'**
  String get signOutConfirmBody;

  /// No description provided for @greetingWithName.
  ///
  /// In en, this message translates to:
  /// **'{greeting}, {name}'**
  String greetingWithName(String greeting, String name);

  /// No description provided for @accountDeleted.
  ///
  /// In en, this message translates to:
  /// **'Your account was deleted. Your salons keep only anonymous records.'**
  String get accountDeleted;

  /// No description provided for @addToCalendar.
  ///
  /// In en, this message translates to:
  /// **'Add to calendar'**
  String get addToCalendar;

  /// No description provided for @anyBarber.
  ///
  /// In en, this message translates to:
  /// **'Any available barber'**
  String get anyBarber;

  /// No description provided for @anyBarberHint.
  ///
  /// In en, this message translates to:
  /// **'We’ll seat you with the first free barber.'**
  String get anyBarberHint;

  /// No description provided for @bookAgain.
  ///
  /// In en, this message translates to:
  /// **'Book again: {services}'**
  String bookAgain(String services);

  /// No description provided for @bookAnother.
  ///
  /// In en, this message translates to:
  /// **'Book another'**
  String get bookAnother;

  /// No description provided for @bookNow.
  ///
  /// In en, this message translates to:
  /// **'Book now'**
  String get bookNow;

  /// No description provided for @bookingCancelled.
  ///
  /// In en, this message translates to:
  /// **'Booking cancelled.'**
  String get bookingCancelled;

  /// No description provided for @bookingConfirmedTitle.
  ///
  /// In en, this message translates to:
  /// **'You’re booked'**
  String get bookingConfirmedTitle;

  /// No description provided for @bookingDetailTitle.
  ///
  /// In en, this message translates to:
  /// **'Appointment'**
  String get bookingDetailTitle;

  /// No description provided for @bookingPendingBody.
  ///
  /// In en, this message translates to:
  /// **'The salon will confirm shortly. We’ll let you know.'**
  String get bookingPendingBody;

  /// No description provided for @bookingPendingTitle.
  ///
  /// In en, this message translates to:
  /// **'Request sent'**
  String get bookingPendingTitle;

  /// No description provided for @branchPickerTitle.
  ///
  /// In en, this message translates to:
  /// **'Choose a branch'**
  String get branchPickerTitle;

  /// No description provided for @bundlesTitle.
  ///
  /// In en, this message translates to:
  /// **'Packages'**
  String get bundlesTitle;

  /// No description provided for @callSalon.
  ///
  /// In en, this message translates to:
  /// **'Call'**
  String get callSalon;

  /// No description provided for @cameraPermissionBody.
  ///
  /// In en, this message translates to:
  /// **'Allow camera access in Settings, or type the salon code instead.'**
  String get cameraPermissionBody;

  /// No description provided for @cameraPermissionTitle.
  ///
  /// In en, this message translates to:
  /// **'Camera access is off'**
  String get cameraPermissionTitle;

  /// No description provided for @cameraUnavailable.
  ///
  /// In en, this message translates to:
  /// **'The camera isn’t available'**
  String get cameraUnavailable;

  /// No description provided for @cancelBooking.
  ///
  /// In en, this message translates to:
  /// **'Cancel booking'**
  String get cancelBooking;

  /// No description provided for @cancelBookingBody.
  ///
  /// In en, this message translates to:
  /// **'This frees the time for someone else.'**
  String get cancelBookingBody;

  /// No description provided for @cancelBookingTitle.
  ///
  /// In en, this message translates to:
  /// **'Cancel this appointment?'**
  String get cancelBookingTitle;

  /// No description provided for @cancelPolicy.
  ///
  /// In en, this message translates to:
  /// **'Free changes until {day}, {time}. After that, please call the salon.'**
  String cancelPolicy(String day, String time);

  /// No description provided for @cancelPolicyAnytime.
  ///
  /// In en, this message translates to:
  /// **'You can change or cancel up to the start time.'**
  String get cancelPolicyAnytime;

  /// No description provided for @cannotRescheduleBody.
  ///
  /// In en, this message translates to:
  /// **'This appointment can no longer be changed in the app. Please call the salon.'**
  String get cannotRescheduleBody;

  /// No description provided for @cannotRescheduleTitle.
  ///
  /// In en, this message translates to:
  /// **'Can’t change this appointment'**
  String get cannotRescheduleTitle;

  /// No description provided for @changePhoto.
  ///
  /// In en, this message translates to:
  /// **'Change photo'**
  String get changePhoto;

  /// No description provided for @closedToday.
  ///
  /// In en, this message translates to:
  /// **'Closed today'**
  String get closedToday;

  /// No description provided for @confirm.
  ///
  /// In en, this message translates to:
  /// **'Confirm'**
  String get confirm;

  /// No description provided for @confirmBooking.
  ///
  /// In en, this message translates to:
  /// **'Confirm booking'**
  String get confirmBooking;

  /// No description provided for @confirmNewTime.
  ///
  /// In en, this message translates to:
  /// **'Confirm new time'**
  String get confirmNewTime;

  /// No description provided for @currentSalon.
  ///
  /// In en, this message translates to:
  /// **'Your salon'**
  String get currentSalon;

  /// No description provided for @deleteAccount.
  ///
  /// In en, this message translates to:
  /// **'Delete my account'**
  String get deleteAccount;

  /// No description provided for @deleteAccountBody.
  ///
  /// In en, this message translates to:
  /// **'You’ll be signed out on every device. Your name and number are removed from every salon you visited; receipts stay as anonymous records. This can’t be undone.'**
  String get deleteAccountBody;

  /// No description provided for @deleteAccountConfirm.
  ///
  /// In en, this message translates to:
  /// **'Delete'**
  String get deleteAccountConfirm;

  /// No description provided for @deleteAccountHint.
  ///
  /// In en, this message translates to:
  /// **'Removes your profile, photo and visit notes.'**
  String get deleteAccountHint;

  /// No description provided for @deleteAccountTitle.
  ///
  /// In en, this message translates to:
  /// **'Delete your account?'**
  String get deleteAccountTitle;

  /// No description provided for @directions.
  ///
  /// In en, this message translates to:
  /// **'Directions'**
  String get directions;

  /// No description provided for @discount.
  ///
  /// In en, this message translates to:
  /// **'Discount'**
  String get discount;

  /// No description provided for @durationHours.
  ///
  /// In en, this message translates to:
  /// **'{hours} h'**
  String durationHours(int hours);

  /// No description provided for @durationHoursMinutes.
  ///
  /// In en, this message translates to:
  /// **'{hours} h {minutes} min'**
  String durationHoursMinutes(int hours, int minutes);

  /// No description provided for @durationMinutes.
  ///
  /// In en, this message translates to:
  /// **'{minutes} min'**
  String durationMinutes(int minutes);

  /// No description provided for @editName.
  ///
  /// In en, this message translates to:
  /// **'Edit name'**
  String get editName;

  /// No description provided for @keepBooking.
  ///
  /// In en, this message translates to:
  /// **'Keep it'**
  String get keepBooking;

  /// No description provided for @nameLabel.
  ///
  /// In en, this message translates to:
  /// **'Your name'**
  String get nameLabel;

  /// No description provided for @nextAppointment.
  ///
  /// In en, this message translates to:
  /// **'Next appointment'**
  String get nextAppointment;

  /// No description provided for @noBranchesBody.
  ///
  /// In en, this message translates to:
  /// **'This salon has no open branch right now.'**
  String get noBranchesBody;

  /// No description provided for @noBranchesTitle.
  ///
  /// In en, this message translates to:
  /// **'No branch available'**
  String get noBranchesTitle;

  /// No description provided for @noNextAppointment.
  ///
  /// In en, this message translates to:
  /// **'You have no upcoming appointment.'**
  String get noNextAppointment;

  /// No description provided for @noPastBody.
  ///
  /// In en, this message translates to:
  /// **'Completed and cancelled visits appear here.'**
  String get noPastBody;

  /// No description provided for @noPastTitle.
  ///
  /// In en, this message translates to:
  /// **'No past visits'**
  String get noPastTitle;

  /// No description provided for @noServicesBody.
  ///
  /// In en, this message translates to:
  /// **'This branch has no services you can book online yet.'**
  String get noServicesBody;

  /// No description provided for @noServicesTitle.
  ///
  /// In en, this message translates to:
  /// **'No services online'**
  String get noServicesTitle;

  /// No description provided for @noSlotsBody.
  ///
  /// In en, this message translates to:
  /// **'Try another day or another barber.'**
  String get noSlotsBody;

  /// No description provided for @noSlotsTitle.
  ///
  /// In en, this message translates to:
  /// **'No free times this day'**
  String get noSlotsTitle;

  /// No description provided for @noUpcomingBody.
  ///
  /// In en, this message translates to:
  /// **'Book your next visit in a few taps.'**
  String get noUpcomingBody;

  /// No description provided for @noUpcomingTitle.
  ///
  /// In en, this message translates to:
  /// **'No upcoming visits'**
  String get noUpcomingTitle;

  /// No description provided for @notesHint.
  ///
  /// In en, this message translates to:
  /// **'Anything the barber should know'**
  String get notesHint;

  /// No description provided for @notesLabel.
  ///
  /// In en, this message translates to:
  /// **'Note (optional)'**
  String get notesLabel;

  /// No description provided for @notificationSettings.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get notificationSettings;

  /// No description provided for @notifyBookingUpdates.
  ///
  /// In en, this message translates to:
  /// **'Booking updates'**
  String get notifyBookingUpdates;

  /// No description provided for @notifyBookingUpdatesHint.
  ///
  /// In en, this message translates to:
  /// **'Confirmations, changes and cancellations.'**
  String get notifyBookingUpdatesHint;

  /// No description provided for @notifyOffers.
  ///
  /// In en, this message translates to:
  /// **'Offers'**
  String get notifyOffers;

  /// No description provided for @notifyOffersHint.
  ///
  /// In en, this message translates to:
  /// **'Promotions from salons you visit.'**
  String get notifyOffersHint;

  /// No description provided for @notifyReminders.
  ///
  /// In en, this message translates to:
  /// **'Reminders'**
  String get notifyReminders;

  /// No description provided for @notifyRemindersHint.
  ///
  /// In en, this message translates to:
  /// **'A day before and two hours before your appointment.'**
  String get notifyRemindersHint;

  /// No description provided for @notifySystemHint.
  ///
  /// In en, this message translates to:
  /// **'You can also turn notifications off in your phone’s settings.'**
  String get notifySystemHint;

  /// No description provided for @openToday.
  ///
  /// In en, this message translates to:
  /// **'Open today {hours}'**
  String openToday(String hours);

  /// No description provided for @past.
  ///
  /// In en, this message translates to:
  /// **'Past'**
  String get past;

  /// No description provided for @payAtSalon.
  ///
  /// In en, this message translates to:
  /// **'You pay at the salon.'**
  String get payAtSalon;

  /// No description provided for @photoUpdated.
  ///
  /// In en, this message translates to:
  /// **'Photo updated.'**
  String get photoUpdated;

  /// No description provided for @popularServices.
  ///
  /// In en, this message translates to:
  /// **'Popular services'**
  String get popularServices;

  /// No description provided for @rateLastVisit.
  ///
  /// In en, this message translates to:
  /// **'How was your last visit?'**
  String get rateLastVisit;

  /// No description provided for @rateLastVisitWith.
  ///
  /// In en, this message translates to:
  /// **'How was your visit with {barber}?'**
  String rateLastVisitWith(String barber);

  /// No description provided for @rateVisit.
  ///
  /// In en, this message translates to:
  /// **'Rate your visit'**
  String get rateVisit;

  /// No description provided for @rateVisitBody.
  ///
  /// In en, this message translates to:
  /// **'Your rating helps the salon and other customers.'**
  String get rateVisitBody;

  /// No description provided for @rateVisitTitle.
  ///
  /// In en, this message translates to:
  /// **'Rate your visit'**
  String get rateVisitTitle;

  /// No description provided for @ratingCommentHint.
  ///
  /// In en, this message translates to:
  /// **'What did you like? What could be better?'**
  String get ratingCommentHint;

  /// No description provided for @ratingCommentLabel.
  ///
  /// In en, this message translates to:
  /// **'Comment (optional)'**
  String get ratingCommentLabel;

  /// No description provided for @ratingRequired.
  ///
  /// In en, this message translates to:
  /// **'Choose 1 to 5 stars.'**
  String get ratingRequired;

  /// No description provided for @ratingSubmit.
  ///
  /// In en, this message translates to:
  /// **'Send rating'**
  String get ratingSubmit;

  /// No description provided for @ratingThanks.
  ///
  /// In en, this message translates to:
  /// **'Thanks for your rating.'**
  String get ratingThanks;

  /// No description provided for @reschedule.
  ///
  /// In en, this message translates to:
  /// **'Reschedule'**
  String get reschedule;

  /// No description provided for @rescheduleCurrent.
  ///
  /// In en, this message translates to:
  /// **'Currently {day} at {time}'**
  String rescheduleCurrent(String day, String time);

  /// No description provided for @rescheduled.
  ///
  /// In en, this message translates to:
  /// **'Appointment moved.'**
  String get rescheduled;

  /// No description provided for @salonBranches.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 branch} other{{count} branches}}'**
  String salonBranches(int count);

  /// No description provided for @salonChooseAnother.
  ///
  /// In en, this message translates to:
  /// **'Choose another salon'**
  String get salonChooseAnother;

  /// No description provided for @salonCodeHint.
  ///
  /// In en, this message translates to:
  /// **'e.g. elite-barbers'**
  String get salonCodeHint;

  /// No description provided for @salonCodeLabel.
  ///
  /// In en, this message translates to:
  /// **'Salon code or link'**
  String get salonCodeLabel;

  /// No description provided for @salonCodeNotFound.
  ///
  /// In en, this message translates to:
  /// **'We couldn’t find this salon.'**
  String get salonCodeNotFound;

  /// No description provided for @salonCodeRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter the salon code or link.'**
  String get salonCodeRequired;

  /// No description provided for @salonEntrySubtitle.
  ///
  /// In en, this message translates to:
  /// **'Scan the QR code at the salon, use its link, or enter its code.'**
  String get salonEntrySubtitle;

  /// No description provided for @salonEntryTitle.
  ///
  /// In en, this message translates to:
  /// **'Find your salon'**
  String get salonEntryTitle;

  /// No description provided for @salonLinkNotFoundBody.
  ///
  /// In en, this message translates to:
  /// **'The link may be old or the salon may be closed.'**
  String get salonLinkNotFoundBody;

  /// No description provided for @salonOpen.
  ///
  /// In en, this message translates to:
  /// **'Open salon'**
  String get salonOpen;

  /// No description provided for @salonScanHint.
  ///
  /// In en, this message translates to:
  /// **'Point the camera at the salon’s QR code.'**
  String get salonScanHint;

  /// No description provided for @salonScanQr.
  ///
  /// In en, this message translates to:
  /// **'Scan QR code'**
  String get salonScanQr;

  /// No description provided for @salonSearchEmpty.
  ///
  /// In en, this message translates to:
  /// **'No salons found'**
  String get salonSearchEmpty;

  /// No description provided for @salonSearchEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Only salons that chose to appear in search are listed. Ask your salon for its QR code.'**
  String get salonSearchEmptyBody;

  /// No description provided for @salonSearchHelper.
  ///
  /// In en, this message translates to:
  /// **'At least 2 letters'**
  String get salonSearchHelper;

  /// No description provided for @salonSearchLabel.
  ///
  /// In en, this message translates to:
  /// **'Salon name'**
  String get salonSearchLabel;

  /// No description provided for @salonSearchTitle.
  ///
  /// In en, this message translates to:
  /// **'Search'**
  String get salonSearchTitle;

  /// No description provided for @salonYours.
  ///
  /// In en, this message translates to:
  /// **'Your salons'**
  String get salonYours;

  /// No description provided for @salonYoursEmpty.
  ///
  /// In en, this message translates to:
  /// **'Salons you book with will appear here.'**
  String get salonYoursEmpty;

  /// No description provided for @save.
  ///
  /// In en, this message translates to:
  /// **'Save'**
  String get save;

  /// No description provided for @servicesTitle.
  ///
  /// In en, this message translates to:
  /// **'Services'**
  String get servicesTitle;

  /// No description provided for @slotTakenAlternatives.
  ///
  /// In en, this message translates to:
  /// **'Next free times'**
  String get slotTakenAlternatives;

  /// No description provided for @slotTakenMessage.
  ///
  /// In en, this message translates to:
  /// **'Someone just booked that time. Please pick another one.'**
  String get slotTakenMessage;

  /// No description provided for @specialtyBeard.
  ///
  /// In en, this message translates to:
  /// **'Beard'**
  String get specialtyBeard;

  /// No description provided for @specialtyClassicCut.
  ///
  /// In en, this message translates to:
  /// **'Classic cut'**
  String get specialtyClassicCut;

  /// No description provided for @specialtyColoring.
  ///
  /// In en, this message translates to:
  /// **'Colouring'**
  String get specialtyColoring;

  /// No description provided for @specialtyFacial.
  ///
  /// In en, this message translates to:
  /// **'Facial'**
  String get specialtyFacial;

  /// No description provided for @specialtyFade.
  ///
  /// In en, this message translates to:
  /// **'Fade'**
  String get specialtyFade;

  /// No description provided for @specialtyKids.
  ///
  /// In en, this message translates to:
  /// **'Kids'**
  String get specialtyKids;

  /// No description provided for @specialtyLongHair.
  ///
  /// In en, this message translates to:
  /// **'Long hair'**
  String get specialtyLongHair;

  /// No description provided for @specialtyShave.
  ///
  /// In en, this message translates to:
  /// **'Shave'**
  String get specialtyShave;

  /// No description provided for @specialtyStyling.
  ///
  /// In en, this message translates to:
  /// **'Styling'**
  String get specialtyStyling;

  /// No description provided for @starsLabel.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 star} other{{count} stars}}'**
  String starsLabel(int count);

  /// No description provided for @statusArrived.
  ///
  /// In en, this message translates to:
  /// **'Arrived'**
  String get statusArrived;

  /// No description provided for @statusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get statusCancelled;

  /// No description provided for @statusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statusCompleted;

  /// No description provided for @statusConfirmed.
  ///
  /// In en, this message translates to:
  /// **'Confirmed'**
  String get statusConfirmed;

  /// No description provided for @statusInService.
  ///
  /// In en, this message translates to:
  /// **'In the chair'**
  String get statusInService;

  /// No description provided for @statusNoShow.
  ///
  /// In en, this message translates to:
  /// **'Missed'**
  String get statusNoShow;

  /// No description provided for @statusPending.
  ///
  /// In en, this message translates to:
  /// **'Awaiting confirmation'**
  String get statusPending;

  /// No description provided for @statusUnknown.
  ///
  /// In en, this message translates to:
  /// **'Updated'**
  String get statusUnknown;

  /// No description provided for @stepBarber.
  ///
  /// In en, this message translates to:
  /// **'Choose your barber'**
  String get stepBarber;

  /// No description provided for @stepOf.
  ///
  /// In en, this message translates to:
  /// **'{current} of {total}'**
  String stepOf(int current, int total);

  /// No description provided for @stepServices.
  ///
  /// In en, this message translates to:
  /// **'Choose services'**
  String get stepServices;

  /// No description provided for @stepSummary.
  ///
  /// In en, this message translates to:
  /// **'Review and confirm'**
  String get stepSummary;

  /// No description provided for @stepTime.
  ///
  /// In en, this message translates to:
  /// **'Pick a time'**
  String get stepTime;

  /// No description provided for @switchSalon.
  ///
  /// In en, this message translates to:
  /// **'Change salon'**
  String get switchSalon;

  /// No description provided for @tax.
  ///
  /// In en, this message translates to:
  /// **'VAT'**
  String get tax;

  /// No description provided for @timelineRescheduled.
  ///
  /// In en, this message translates to:
  /// **'Rescheduled'**
  String get timelineRescheduled;

  /// No description provided for @timelineTitle.
  ///
  /// In en, this message translates to:
  /// **'History'**
  String get timelineTitle;

  /// No description provided for @today.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get today;

  /// No description provided for @total.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get total;

  /// No description provided for @upcoming.
  ///
  /// In en, this message translates to:
  /// **'Upcoming'**
  String get upcoming;

  /// No description provided for @viewBooking.
  ///
  /// In en, this message translates to:
  /// **'View appointment'**
  String get viewBooking;

  /// No description provided for @yourRating.
  ///
  /// In en, this message translates to:
  /// **'Your rating'**
  String get yourRating;

  /// No description provided for @cannotOpenLink.
  ///
  /// In en, this message translates to:
  /// **'We couldn’t open this on your phone.'**
  String get cannotOpenLink;

  /// No description provided for @loyaltyTitle.
  ///
  /// In en, this message translates to:
  /// **'My rewards'**
  String get loyaltyTitle;

  /// No description provided for @loyaltyHomeBody.
  ///
  /// In en, this message translates to:
  /// **'Your punch card, points and membership at this salon.'**
  String get loyaltyHomeBody;

  /// No description provided for @loyaltyEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'No rewards yet'**
  String get loyaltyEmptyTitle;

  /// No description provided for @loyaltyEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'This salon hasn’t started a loyalty program yet. Check back soon.'**
  String get loyaltyEmptyBody;

  /// No description provided for @loyaltyRewardReady.
  ///
  /// In en, this message translates to:
  /// **'Reward ready'**
  String get loyaltyRewardReady;

  /// No description provided for @loyaltyRewardReadyBody.
  ///
  /// In en, this message translates to:
  /// **'Your reward is ready. Ask at the till on your next visit.'**
  String get loyaltyRewardReadyBody;

  /// No description provided for @loyaltyPunchesOf.
  ///
  /// In en, this message translates to:
  /// **'{n} / {of}'**
  String loyaltyPunchesOf(String n, String of);

  /// No description provided for @loyaltyVisitsToGo.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 more visit to your reward} other{{count} more visits to your reward}}'**
  String loyaltyVisitsToGo(int count);

  /// No description provided for @loyaltyPoints.
  ///
  /// In en, this message translates to:
  /// **'{n} points'**
  String loyaltyPoints(String n);

  /// No description provided for @loyaltyPointsWorth.
  ///
  /// In en, this message translates to:
  /// **'Worth {amount}'**
  String loyaltyPointsWorth(String amount);

  /// No description provided for @loyaltyHistory.
  ///
  /// In en, this message translates to:
  /// **'History'**
  String get loyaltyHistory;

  /// No description provided for @loyaltyEntryEarn.
  ///
  /// In en, this message translates to:
  /// **'Earned'**
  String get loyaltyEntryEarn;

  /// No description provided for @loyaltyEntryRedeem.
  ///
  /// In en, this message translates to:
  /// **'Used'**
  String get loyaltyEntryRedeem;

  /// No description provided for @loyaltyEntryExpire.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get loyaltyEntryExpire;

  /// No description provided for @loyaltyEntryReverse.
  ///
  /// In en, this message translates to:
  /// **'Refunded'**
  String get loyaltyEntryReverse;

  /// No description provided for @loyaltyEntryAdjust.
  ///
  /// In en, this message translates to:
  /// **'Adjusted'**
  String get loyaltyEntryAdjust;

  /// No description provided for @loyaltyFootnote.
  ///
  /// In en, this message translates to:
  /// **'Rewards are earned on paid visits and used at the salon.'**
  String get loyaltyFootnote;

  /// No description provided for @membershipsTitle.
  ///
  /// In en, this message translates to:
  /// **'Memberships'**
  String get membershipsTitle;

  /// No description provided for @membershipActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get membershipActive;

  /// No description provided for @membershipPaused.
  ///
  /// In en, this message translates to:
  /// **'Paused'**
  String get membershipPaused;

  /// No description provided for @membershipCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get membershipCancelled;

  /// No description provided for @membershipExpired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get membershipExpired;

  /// No description provided for @membershipPausedUntil.
  ///
  /// In en, this message translates to:
  /// **'Paused until {date}'**
  String membershipPausedUntil(String date);

  /// No description provided for @membershipEndsOn.
  ///
  /// In en, this message translates to:
  /// **'Ends {date}'**
  String membershipEndsOn(String date);

  /// No description provided for @membershipRenewsOn.
  ///
  /// In en, this message translates to:
  /// **'Renews {date}'**
  String membershipRenewsOn(String date);

  /// No description provided for @membershipUsedOf.
  ///
  /// In en, this message translates to:
  /// **'{used} of {of} used'**
  String membershipUsedOf(int used, int of);

  /// No description provided for @addFavourite.
  ///
  /// In en, this message translates to:
  /// **'Add to favourites'**
  String get addFavourite;

  /// No description provided for @removeFavourite.
  ///
  /// In en, this message translates to:
  /// **'Remove from favourites'**
  String get removeFavourite;

  /// No description provided for @barberBusySoon.
  ///
  /// In en, this message translates to:
  /// **'Your barber has no free time soon — these are with another barber.'**
  String get barberBusySoon;

  /// No description provided for @beard.
  ///
  /// In en, this message translates to:
  /// **'Beard'**
  String get beard;

  /// No description provided for @hair.
  ///
  /// In en, this message translates to:
  /// **'Hair'**
  String get hair;

  /// No description provided for @chooseAnotherTime.
  ///
  /// In en, this message translates to:
  /// **'Choose another time'**
  String get chooseAnotherTime;

  /// No description provided for @guardNumbersLabel.
  ///
  /// In en, this message translates to:
  /// **'Guards'**
  String get guardNumbersLabel;

  /// No description provided for @guardSides.
  ///
  /// In en, this message translates to:
  /// **'Sides'**
  String get guardSides;

  /// No description provided for @guardTop.
  ///
  /// In en, this message translates to:
  /// **'Top'**
  String get guardTop;

  /// No description provided for @guardBack.
  ///
  /// In en, this message translates to:
  /// **'Back'**
  String get guardBack;

  /// No description provided for @historyEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'No haircut history yet'**
  String get historyEmptyTitle;

  /// No description provided for @historyEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'After each visit your barber records the style here, so you can ask for the same next time.'**
  String get historyEmptyBody;

  /// No description provided for @noTimesSoon.
  ///
  /// In en, this message translates to:
  /// **'No free times in the next two weeks.'**
  String get noTimesSoon;

  /// No description provided for @nothingRecorded.
  ///
  /// In en, this message translates to:
  /// **'Your barber didn’t record a style for this visit.'**
  String get nothingRecorded;

  /// No description provided for @nothingToRepeat.
  ///
  /// In en, this message translates to:
  /// **'There’s no completed visit to repeat yet.'**
  String get nothingToRepeat;

  /// No description provided for @photoConsentTitle.
  ///
  /// In en, this message translates to:
  /// **'Keep photos of my cuts here'**
  String get photoConsentTitle;

  /// No description provided for @photoConsentBody.
  ///
  /// In en, this message translates to:
  /// **'Private to you and the salon’s barbers, so they can repeat your cut. Turn off to delete them.'**
  String get photoConsentBody;

  /// No description provided for @photoOf.
  ///
  /// In en, this message translates to:
  /// **'Photo: {angle}'**
  String photoOf(String angle);

  /// No description provided for @productsLabel.
  ///
  /// In en, this message translates to:
  /// **'Products'**
  String get productsLabel;

  /// No description provided for @servicesLabel.
  ///
  /// In en, this message translates to:
  /// **'Services'**
  String get servicesLabel;

  /// No description provided for @sameAsLastTime.
  ///
  /// In en, this message translates to:
  /// **'Same as last time'**
  String get sameAsLastTime;

  /// No description provided for @styleHistory.
  ///
  /// In en, this message translates to:
  /// **'History'**
  String get styleHistory;

  /// No description provided for @visitDetail.
  ///
  /// In en, this message translates to:
  /// **'Your visit'**
  String get visitDetail;

  /// No description provided for @withBarber.
  ///
  /// In en, this message translates to:
  /// **'with {name}'**
  String withBarber(String name);

  /// No description provided for @withdraw.
  ///
  /// In en, this message translates to:
  /// **'Turn off and delete'**
  String get withdraw;

  /// No description provided for @withdrawPhotosTitle.
  ///
  /// In en, this message translates to:
  /// **'Delete my photos?'**
  String get withdrawPhotosTitle;

  /// No description provided for @withdrawPhotosBody.
  ///
  /// In en, this message translates to:
  /// **'The salon will stop taking photos of your cuts and the ones it has will be deleted. You can turn this on again any time.'**
  String get withdrawPhotosBody;

  /// No description provided for @aiPromoTitle.
  ///
  /// In en, this message translates to:
  /// **'Try a style on your own photo'**
  String get aiPromoTitle;

  /// No description provided for @aiPromoBody.
  ///
  /// In en, this message translates to:
  /// **'Preview a cut on your photo before you book it.'**
  String get aiPromoBody;

  /// No description provided for @aiStudioTitle.
  ///
  /// In en, this message translates to:
  /// **'AI Hair Studio'**
  String get aiStudioTitle;

  /// No description provided for @aiNotOfferedTitle.
  ///
  /// In en, this message translates to:
  /// **'Not offered at this salon'**
  String get aiNotOfferedTitle;

  /// No description provided for @aiNotOfferedBody.
  ///
  /// In en, this message translates to:
  /// **'This salon hasn’t turned on AI Hair Studio yet.'**
  String get aiNotOfferedBody;

  /// No description provided for @aiTriesLeft.
  ///
  /// In en, this message translates to:
  /// **'{count} of {limit} try-ons left today'**
  String aiTriesLeft(int count, int limit);

  /// No description provided for @aiDailyLimitReached.
  ///
  /// In en, this message translates to:
  /// **'You’ve used today’s try-ons. Come back tomorrow for more.'**
  String get aiDailyLimitReached;

  /// No description provided for @aiSalonQuotaReached.
  ///
  /// In en, this message translates to:
  /// **'Try-ons are paused at this salon for this month.'**
  String get aiSalonQuotaReached;

  /// No description provided for @aiAddPhoto.
  ///
  /// In en, this message translates to:
  /// **'Add a photo'**
  String get aiAddPhoto;

  /// No description provided for @aiAddPhotoBody.
  ///
  /// In en, this message translates to:
  /// **'Take a clear, front-facing photo. Only you can see it.'**
  String get aiAddPhotoBody;

  /// No description provided for @aiPrivacyNote.
  ///
  /// In en, this message translates to:
  /// **'Your photo stays private. It’s deleted automatically after {days} days, or whenever you choose.'**
  String aiPrivacyNote(int days);

  /// No description provided for @aiContinueLastPhoto.
  ///
  /// In en, this message translates to:
  /// **'Use my last photo'**
  String get aiContinueLastPhoto;

  /// No description provided for @aiGuideTitle.
  ///
  /// In en, this message translates to:
  /// **'Get a good photo'**
  String get aiGuideTitle;

  /// No description provided for @aiGuideFace.
  ///
  /// In en, this message translates to:
  /// **'Face the camera, head inside the oval'**
  String get aiGuideFace;

  /// No description provided for @aiGuideLight.
  ///
  /// In en, this message translates to:
  /// **'Even light, no strong shadows'**
  String get aiGuideLight;

  /// No description provided for @aiGuideClear.
  ///
  /// In en, this message translates to:
  /// **'No hat or sunglasses; hair off the face'**
  String get aiGuideClear;

  /// No description provided for @aiTakePhoto.
  ///
  /// In en, this message translates to:
  /// **'Take a photo'**
  String get aiTakePhoto;

  /// No description provided for @aiChoosePhoto.
  ///
  /// In en, this message translates to:
  /// **'Choose from gallery'**
  String get aiChoosePhoto;

  /// No description provided for @aiUploading.
  ///
  /// In en, this message translates to:
  /// **'Uploading your photo…'**
  String get aiUploading;

  /// No description provided for @aiPhotoReadError.
  ///
  /// In en, this message translates to:
  /// **'We couldn’t read that photo. Please try another.'**
  String get aiPhotoReadError;

  /// No description provided for @aiPickHairStyle.
  ///
  /// In en, this message translates to:
  /// **'Haircut'**
  String get aiPickHairStyle;

  /// No description provided for @aiPickBeard.
  ///
  /// In en, this message translates to:
  /// **'Beard'**
  String get aiPickBeard;

  /// No description provided for @aiPickLength.
  ///
  /// In en, this message translates to:
  /// **'Length'**
  String get aiPickLength;

  /// No description provided for @aiPickFade.
  ///
  /// In en, this message translates to:
  /// **'Fade'**
  String get aiPickFade;

  /// No description provided for @aiPickColour.
  ///
  /// In en, this message translates to:
  /// **'Colour'**
  String get aiPickColour;

  /// No description provided for @aiKeepAsIs.
  ///
  /// In en, this message translates to:
  /// **'Keep as is'**
  String get aiKeepAsIs;

  /// No description provided for @aiTryItOn.
  ///
  /// In en, this message translates to:
  /// **'Try it on'**
  String get aiTryItOn;

  /// No description provided for @aiChooseSomething.
  ///
  /// In en, this message translates to:
  /// **'Choose at least one change to try.'**
  String get aiChooseSomething;

  /// No description provided for @aiGeneratingTitle.
  ///
  /// In en, this message translates to:
  /// **'Creating your preview…'**
  String get aiGeneratingTitle;

  /// No description provided for @aiGeneratingQueued.
  ///
  /// In en, this message translates to:
  /// **'Waiting for a free slot'**
  String get aiGeneratingQueued;

  /// No description provided for @aiGeneratingProcessing.
  ///
  /// In en, this message translates to:
  /// **'Styling your photo — this usually takes under a minute'**
  String get aiGeneratingProcessing;

  /// No description provided for @aiGeneratingSlow.
  ///
  /// In en, this message translates to:
  /// **'This is taking longer than usual. We’ll keep checking.'**
  String get aiGeneratingSlow;

  /// No description provided for @aiBefore.
  ///
  /// In en, this message translates to:
  /// **'Before'**
  String get aiBefore;

  /// No description provided for @aiAfter.
  ///
  /// In en, this message translates to:
  /// **'After'**
  String get aiAfter;

  /// No description provided for @aiCompareHint.
  ///
  /// In en, this message translates to:
  /// **'Drag to compare'**
  String get aiCompareHint;

  /// No description provided for @aiPreviewDisclaimer.
  ///
  /// In en, this message translates to:
  /// **'A preview to help you choose. The real result depends on your hair.'**
  String get aiPreviewDisclaimer;

  /// No description provided for @aiTryAnother.
  ///
  /// In en, this message translates to:
  /// **'Try another'**
  String get aiTryAnother;

  /// No description provided for @aiSave.
  ///
  /// In en, this message translates to:
  /// **'Save'**
  String get aiSave;

  /// No description provided for @aiSaved.
  ///
  /// In en, this message translates to:
  /// **'Saved'**
  String get aiSaved;

  /// No description provided for @aiBookThisStyle.
  ///
  /// In en, this message translates to:
  /// **'Book this style'**
  String get aiBookThisStyle;

  /// No description provided for @aiShare.
  ///
  /// In en, this message translates to:
  /// **'Share'**
  String get aiShare;

  /// No description provided for @aiRetry.
  ///
  /// In en, this message translates to:
  /// **'Try again'**
  String get aiRetry;

  /// No description provided for @aiUseAnotherPhoto.
  ///
  /// In en, this message translates to:
  /// **'Use another photo'**
  String get aiUseAnotherPhoto;

  /// No description provided for @aiDeletePhoto.
  ///
  /// In en, this message translates to:
  /// **'Delete my photo'**
  String get aiDeletePhoto;

  /// No description provided for @aiDeletePhotoTitle.
  ///
  /// In en, this message translates to:
  /// **'Delete this photo?'**
  String get aiDeletePhotoTitle;

  /// No description provided for @aiDeletePhotoBody.
  ///
  /// In en, this message translates to:
  /// **'Your photo and every preview made from it, including saved ones, will be deleted.'**
  String get aiDeletePhotoBody;

  /// No description provided for @aiDeleted.
  ///
  /// In en, this message translates to:
  /// **'Your photo was deleted.'**
  String get aiDeleted;

  /// No description provided for @aiSavedStyles.
  ///
  /// In en, this message translates to:
  /// **'Saved styles'**
  String get aiSavedStyles;

  /// No description provided for @aiRemoveSaved.
  ///
  /// In en, this message translates to:
  /// **'Remove from saved'**
  String get aiRemoveSaved;

  /// No description provided for @aiSuitsMeTitle.
  ///
  /// In en, this message translates to:
  /// **'Which style suits me?'**
  String get aiSuitsMeTitle;

  /// No description provided for @aiSuitsMeBody.
  ///
  /// In en, this message translates to:
  /// **'Answer three quick questions and get suggestions from this salon’s styles.'**
  String get aiSuitsMeBody;

  /// No description provided for @aiQuizMaintenance.
  ///
  /// In en, this message translates to:
  /// **'How much styling time do you want?'**
  String get aiQuizMaintenance;

  /// No description provided for @aiQuizLength.
  ///
  /// In en, this message translates to:
  /// **'Which length do you prefer?'**
  String get aiQuizLength;

  /// No description provided for @aiQuizVibe.
  ///
  /// In en, this message translates to:
  /// **'What look are you after?'**
  String get aiQuizVibe;

  /// No description provided for @aiMaintenanceLow.
  ///
  /// In en, this message translates to:
  /// **'Little'**
  String get aiMaintenanceLow;

  /// No description provided for @aiMaintenanceMedium.
  ///
  /// In en, this message translates to:
  /// **'Some'**
  String get aiMaintenanceMedium;

  /// No description provided for @aiMaintenanceHigh.
  ///
  /// In en, this message translates to:
  /// **'I enjoy styling'**
  String get aiMaintenanceHigh;

  /// No description provided for @aiLengthShort.
  ///
  /// In en, this message translates to:
  /// **'Short'**
  String get aiLengthShort;

  /// No description provided for @aiLengthMedium.
  ///
  /// In en, this message translates to:
  /// **'Medium'**
  String get aiLengthMedium;

  /// No description provided for @aiLengthLong.
  ///
  /// In en, this message translates to:
  /// **'Long'**
  String get aiLengthLong;

  /// No description provided for @aiVibeClassic.
  ///
  /// In en, this message translates to:
  /// **'Classic'**
  String get aiVibeClassic;

  /// No description provided for @aiVibeModern.
  ///
  /// In en, this message translates to:
  /// **'Modern'**
  String get aiVibeModern;

  /// No description provided for @aiVibeBold.
  ///
  /// In en, this message translates to:
  /// **'Bold'**
  String get aiVibeBold;

  /// No description provided for @aiVibeNatural.
  ///
  /// In en, this message translates to:
  /// **'Natural'**
  String get aiVibeNatural;

  /// No description provided for @aiShowSuggestions.
  ///
  /// In en, this message translates to:
  /// **'Show suggestions'**
  String get aiShowSuggestions;

  /// No description provided for @aiTopPick.
  ///
  /// In en, this message translates to:
  /// **'Top suggestion'**
  String get aiTopPick;

  /// No description provided for @aiAlternative.
  ///
  /// In en, this message translates to:
  /// **'Also worth a look'**
  String get aiAlternative;

  /// No description provided for @aiNoSuggestionTitle.
  ///
  /// In en, this message translates to:
  /// **'No close match'**
  String get aiNoSuggestionTitle;

  /// No description provided for @aiNoSuggestionBody.
  ///
  /// In en, this message translates to:
  /// **'None of this salon’s styles match those answers closely. Try different answers, or ask your barber.'**
  String get aiNoSuggestionBody;

  /// No description provided for @aiTryThis.
  ///
  /// In en, this message translates to:
  /// **'Try it on my photo'**
  String get aiTryThis;

  /// No description provided for @aiFadeNone.
  ///
  /// In en, this message translates to:
  /// **'No fade'**
  String get aiFadeNone;

  /// No description provided for @aiFadeLow.
  ///
  /// In en, this message translates to:
  /// **'Low'**
  String get aiFadeLow;

  /// No description provided for @aiFadeMid.
  ///
  /// In en, this message translates to:
  /// **'Mid'**
  String get aiFadeMid;

  /// No description provided for @aiFadeHigh.
  ///
  /// In en, this message translates to:
  /// **'High'**
  String get aiFadeHigh;

  /// No description provided for @aiFadeSkin.
  ///
  /// In en, this message translates to:
  /// **'Skin'**
  String get aiFadeSkin;

  /// No description provided for @aiColourNatural.
  ///
  /// In en, this message translates to:
  /// **'Natural'**
  String get aiColourNatural;

  /// No description provided for @aiColourBlack.
  ///
  /// In en, this message translates to:
  /// **'Black'**
  String get aiColourBlack;

  /// No description provided for @aiColourDarkBrown.
  ///
  /// In en, this message translates to:
  /// **'Dark brown'**
  String get aiColourDarkBrown;

  /// No description provided for @aiColourLightBrown.
  ///
  /// In en, this message translates to:
  /// **'Light brown'**
  String get aiColourLightBrown;

  /// No description provided for @aiColourGrey.
  ///
  /// In en, this message translates to:
  /// **'Grey'**
  String get aiColourGrey;

  /// No description provided for @aiWithBarber.
  ///
  /// In en, this message translates to:
  /// **'with {name}'**
  String aiWithBarber(String name);

  /// No description provided for @rebookTitle.
  ///
  /// In en, this message translates to:
  /// **'Time for a fresh cut?'**
  String get rebookTitle;

  /// No description provided for @rebookBody.
  ///
  /// In en, this message translates to:
  /// **'You usually come every {days} days — we expected you around {date}.'**
  String rebookBody(int days, String date);

  /// No description provided for @remindMeLater.
  ///
  /// In en, this message translates to:
  /// **'Remind me later'**
  String get remindMeLater;

  /// No description provided for @remindLaterDone.
  ///
  /// In en, this message translates to:
  /// **'We’ll remind you again in a few days.'**
  String get remindLaterDone;

  /// No description provided for @queueTitle.
  ///
  /// In en, this message translates to:
  /// **'Walk-in queue'**
  String get queueTitle;

  /// No description provided for @queueWalkIn.
  ///
  /// In en, this message translates to:
  /// **'Walk in now'**
  String get queueWalkIn;

  /// No description provided for @queueWaitNow.
  ///
  /// In en, this message translates to:
  /// **'About {minutes} min wait right now'**
  String queueWaitNow(int minutes);

  /// No description provided for @queueClosedToday.
  ///
  /// In en, this message translates to:
  /// **'The queue is closed for the rest of today.'**
  String get queueClosedToday;

  /// No description provided for @queueJoinTitle.
  ///
  /// In en, this message translates to:
  /// **'Join the queue'**
  String get queueJoinTitle;

  /// No description provided for @queueJoinBody.
  ///
  /// In en, this message translates to:
  /// **'No appointment? Join the line and see your place live.'**
  String get queueJoinBody;

  /// No description provided for @queueBranch.
  ///
  /// In en, this message translates to:
  /// **'Branch'**
  String get queueBranch;

  /// No description provided for @queueBranchWait.
  ///
  /// In en, this message translates to:
  /// **'{count} waiting · about {minutes} min'**
  String queueBranchWait(int count, int minutes);

  /// No description provided for @queueServices.
  ///
  /// In en, this message translates to:
  /// **'What would you like?'**
  String get queueServices;

  /// No description provided for @queueBarber.
  ///
  /// In en, this message translates to:
  /// **'Barber'**
  String get queueBarber;

  /// No description provided for @queuePickService.
  ///
  /// In en, this message translates to:
  /// **'Choose at least one service to see your wait.'**
  String get queuePickService;

  /// No description provided for @queueWaitIfJoin.
  ///
  /// In en, this message translates to:
  /// **'About {minutes} min wait if you join now'**
  String queueWaitIfJoin(int minutes);

  /// No description provided for @queueJoin.
  ///
  /// In en, this message translates to:
  /// **'Join now'**
  String get queueJoin;

  /// No description provided for @queueJoined.
  ///
  /// In en, this message translates to:
  /// **'You’re in the queue.'**
  String get queueJoined;

  /// No description provided for @queuePosition.
  ///
  /// In en, this message translates to:
  /// **'You’re number {position}'**
  String queuePosition(int position);

  /// No description provided for @queueAhead.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 person ahead of you} other{{count} people ahead of you}}'**
  String queueAhead(int count);

  /// No description provided for @queueEstimate.
  ///
  /// In en, this message translates to:
  /// **'Your turn around {time} (about {minutes} min)'**
  String queueEstimate(String time, int minutes);

  /// No description provided for @queueNoEstimate.
  ///
  /// In en, this message translates to:
  /// **'We’ll let you know when a chair is free.'**
  String get queueNoEstimate;

  /// No description provided for @queueYourTurn.
  ///
  /// In en, this message translates to:
  /// **'It’s your turn!'**
  String get queueYourTurn;

  /// No description provided for @queueGoToBarber.
  ///
  /// In en, this message translates to:
  /// **'Please go to {name}.'**
  String queueGoToBarber(String name);

  /// No description provided for @queueGoToChair.
  ///
  /// In en, this message translates to:
  /// **'Please come to the front desk.'**
  String get queueGoToChair;

  /// No description provided for @queueInChair.
  ///
  /// In en, this message translates to:
  /// **'You’re in the chair'**
  String get queueInChair;

  /// No description provided for @queueEnjoy.
  ///
  /// In en, this message translates to:
  /// **'Enjoy your cut.'**
  String get queueEnjoy;

  /// No description provided for @queueLiveNote.
  ///
  /// In en, this message translates to:
  /// **'This updates by itself. We’ll also notify you when you’re next.'**
  String get queueLiveNote;

  /// No description provided for @queueLeave.
  ///
  /// In en, this message translates to:
  /// **'Leave the queue'**
  String get queueLeave;

  /// No description provided for @queueLeaveTitle.
  ///
  /// In en, this message translates to:
  /// **'Leave the queue?'**
  String get queueLeaveTitle;

  /// No description provided for @queueLeaveBody.
  ///
  /// In en, this message translates to:
  /// **'You’ll lose your place in line.'**
  String get queueLeaveBody;

  /// No description provided for @queueStay.
  ///
  /// In en, this message translates to:
  /// **'Stay'**
  String get queueStay;

  /// No description provided for @queueLeft.
  ///
  /// In en, this message translates to:
  /// **'You left the queue.'**
  String get queueLeft;

  /// No description provided for @matchNote.
  ///
  /// In en, this message translates to:
  /// **'Suggested matches for your services — a guide, not a guarantee.'**
  String get matchNote;

  /// No description provided for @matchScore.
  ///
  /// In en, this message translates to:
  /// **'{score}% match'**
  String matchScore(int score);

  /// No description provided for @bestMatch.
  ///
  /// In en, this message translates to:
  /// **'Best match · {score}%'**
  String bestMatch(int score);

  /// No description provided for @notificationsTitle.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get notificationsTitle;

  /// No description provided for @notificationsReadAll.
  ///
  /// In en, this message translates to:
  /// **'Mark all read'**
  String get notificationsReadAll;

  /// No description provided for @notificationsEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'Nothing here yet'**
  String get notificationsEmptyTitle;

  /// No description provided for @notificationsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Booking updates, reminders and rewards from the salon will appear here.'**
  String get notificationsEmptyBody;

  /// No description provided for @messagingTitle.
  ///
  /// In en, this message translates to:
  /// **'WhatsApp and SMS'**
  String get messagingTitle;

  /// No description provided for @messagingHint.
  ///
  /// In en, this message translates to:
  /// **'The salon only messages you here if you agree. Reply STOP on WhatsApp at any time to stop.'**
  String get messagingHint;

  /// No description provided for @consentWhatsappUpdates.
  ///
  /// In en, this message translates to:
  /// **'Booking updates on WhatsApp'**
  String get consentWhatsappUpdates;

  /// No description provided for @consentWhatsappUpdatesHint.
  ///
  /// In en, this message translates to:
  /// **'Confirmations, changes and reminders.'**
  String get consentWhatsappUpdatesHint;

  /// No description provided for @consentWhatsappOffers.
  ///
  /// In en, this message translates to:
  /// **'Offers on WhatsApp'**
  String get consentWhatsappOffers;

  /// No description provided for @consentWhatsappOffersHint.
  ///
  /// In en, this message translates to:
  /// **'Occasional offers from the salon.'**
  String get consentWhatsappOffersHint;

  /// No description provided for @consentSmsOffers.
  ///
  /// In en, this message translates to:
  /// **'Offers by SMS'**
  String get consentSmsOffers;

  /// No description provided for @consentSmsOffersHint.
  ///
  /// In en, this message translates to:
  /// **'Occasional offers from the salon by text message.'**
  String get consentSmsOffersHint;

  /// No description provided for @consentWhatsappUnavailable.
  ///
  /// In en, this message translates to:
  /// **'This salon doesn’t send WhatsApp messages yet.'**
  String get consentWhatsappUnavailable;

  /// No description provided for @walletTitle.
  ///
  /// In en, this message translates to:
  /// **'My digital card'**
  String get walletTitle;

  /// No description provided for @walletEntryTitle.
  ///
  /// In en, this message translates to:
  /// **'Digital stamp card'**
  String get walletEntryTitle;

  /// No description provided for @walletEntryBody.
  ///
  /// In en, this message translates to:
  /// **'Add it to your phone’s wallet and see every visit.'**
  String get walletEntryBody;

  /// No description provided for @walletUnavailableTitle.
  ///
  /// In en, this message translates to:
  /// **'No digital card here yet'**
  String get walletUnavailableTitle;

  /// No description provided for @walletUnavailableBody.
  ///
  /// In en, this message translates to:
  /// **'This salon doesn’t offer digital stamp cards yet.'**
  String get walletUnavailableBody;

  /// No description provided for @walletInactive.
  ///
  /// In en, this message translates to:
  /// **'This card is paused by the salon. Your stamps are kept.'**
  String get walletInactive;

  /// No description provided for @walletVisitsLabel.
  ///
  /// In en, this message translates to:
  /// **'Haircuts'**
  String get walletVisitsLabel;

  /// No description provided for @walletHaircuts.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =0{No haircuts yet} =1{1 haircut so far} other{{count} haircuts so far}}'**
  String walletHaircuts(int count);

  /// No description provided for @walletStampsLeft.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =0{Your reward is on the next visit} =1{1 more stamp to your reward} other{{count} more stamps to your reward}}'**
  String walletStampsLeft(int count);

  /// No description provided for @walletRewardReadyBody.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{Your reward is ready — ask at the desk on your next visit.} other{{count} rewards are ready — ask at the desk on your next visit.}}'**
  String walletRewardReadyBody(int count);

  /// No description provided for @walletRewardReady.
  ///
  /// In en, this message translates to:
  /// **'{n} ready'**
  String walletRewardReady(String n);

  /// No description provided for @walletGetTitle.
  ///
  /// In en, this message translates to:
  /// **'Your stamp card, in your pocket'**
  String get walletGetTitle;

  /// No description provided for @walletGetBody.
  ///
  /// In en, this message translates to:
  /// **'A digital card with your stamps and every haircut, always up to date.'**
  String get walletGetBody;

  /// No description provided for @walletGetPointStamps.
  ///
  /// In en, this message translates to:
  /// **'Stamps are added automatically when you pay at the salon.'**
  String get walletGetPointStamps;

  /// No description provided for @walletGetPointWallet.
  ///
  /// In en, this message translates to:
  /// **'Add it to Apple Wallet or Google Wallet in one tap.'**
  String get walletGetPointWallet;

  /// No description provided for @walletGetPointPhones.
  ///
  /// In en, this message translates to:
  /// **'Works on every phone through the web card.'**
  String get walletGetPointPhones;

  /// No description provided for @walletGetCta.
  ///
  /// In en, this message translates to:
  /// **'Get my card'**
  String get walletGetCta;

  /// No description provided for @walletAddApple.
  ///
  /// In en, this message translates to:
  /// **'Add to Apple Wallet'**
  String get walletAddApple;

  /// No description provided for @walletAddGoogle.
  ///
  /// In en, this message translates to:
  /// **'Add to Google Wallet'**
  String get walletAddGoogle;

  /// No description provided for @walletInApple.
  ///
  /// In en, this message translates to:
  /// **'In Apple Wallet · open'**
  String get walletInApple;

  /// No description provided for @walletInGoogle.
  ///
  /// In en, this message translates to:
  /// **'In Google Wallet · open'**
  String get walletInGoogle;

  /// No description provided for @walletOpenWeb.
  ///
  /// In en, this message translates to:
  /// **'Open web card'**
  String get walletOpenWeb;

  /// No description provided for @walletWebHint.
  ///
  /// In en, this message translates to:
  /// **'Save the web card to your home screen to keep it one tap away.'**
  String get walletWebHint;

  /// No description provided for @walletOpenFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn’t open the card. Please try again.'**
  String get walletOpenFailed;

  /// No description provided for @walletShowAtDesk.
  ///
  /// In en, this message translates to:
  /// **'Show this at the desk'**
  String get walletShowAtDesk;

  /// No description provided for @walletQrLabel.
  ///
  /// In en, this message translates to:
  /// **'Card QR code for the reception to scan'**
  String get walletQrLabel;

  /// No description provided for @walletDeskCode.
  ///
  /// In en, this message translates to:
  /// **'Desk code'**
  String get walletDeskCode;

  /// No description provided for @walletCopyCode.
  ///
  /// In en, this message translates to:
  /// **'Copy code'**
  String get walletCopyCode;

  /// No description provided for @walletCodeCopied.
  ///
  /// In en, this message translates to:
  /// **'Code copied'**
  String get walletCodeCopied;

  /// No description provided for @nearbyTitle.
  ///
  /// In en, this message translates to:
  /// **'Welcome me when I pass by'**
  String get nearbyTitle;

  /// No description provided for @nearbyBody.
  ///
  /// In en, this message translates to:
  /// **'Get a short note from the salon when you’re nearby — never more often than the salon’s limit.'**
  String get nearbyBody;

  /// No description provided for @nearbyPrivacy.
  ///
  /// In en, this message translates to:
  /// **'Only entering the salon’s area is used. Your route is never tracked or stored.'**
  String get nearbyPrivacy;

  /// No description provided for @nearbyNeedsAlways.
  ///
  /// In en, this message translates to:
  /// **'Allow location “Always” so this works when the app is closed.'**
  String get nearbyNeedsAlways;

  /// No description provided for @nearbyPermissionNeeded.
  ///
  /// In en, this message translates to:
  /// **'Location access is needed for nearby alerts.'**
  String get nearbyPermissionNeeded;

  /// No description provided for @nearbyOpenSettings.
  ///
  /// In en, this message translates to:
  /// **'Open settings'**
  String get nearbyOpenSettings;

  /// No description provided for @nearbyOnToast.
  ///
  /// In en, this message translates to:
  /// **'Nearby alerts are on'**
  String get nearbyOnToast;

  /// No description provided for @nearbyOffToast.
  ///
  /// In en, this message translates to:
  /// **'Nearby alerts are off'**
  String get nearbyOffToast;

  /// No description provided for @nearbyRetry.
  ///
  /// In en, this message translates to:
  /// **'Couldn’t load nearby alerts. Retry'**
  String get nearbyRetry;
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['ar', 'en'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'ar':
      return AppLocalizationsAr();
    case 'en':
      return AppLocalizationsEn();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
