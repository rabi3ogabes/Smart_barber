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
  /// **'Smart Barber Staff'**
  String get appTitle;

  /// No description provided for @loginTitle.
  ///
  /// In en, this message translates to:
  /// **'Staff sign in'**
  String get loginTitle;

  /// No description provided for @loginSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Use the email and password from your salon invitation.'**
  String get loginSubtitle;

  /// No description provided for @email.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get email;

  /// No description provided for @password.
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get password;

  /// No description provided for @signIn.
  ///
  /// In en, this message translates to:
  /// **'Sign in'**
  String get signIn;

  /// No description provided for @emailInvalid.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid email address.'**
  String get emailInvalid;

  /// No description provided for @passwordRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter your password.'**
  String get passwordRequired;

  /// No description provided for @twoFactorTitle.
  ///
  /// In en, this message translates to:
  /// **'Two-factor authentication'**
  String get twoFactorTitle;

  /// No description provided for @twoFactorSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Enter the 6-digit code from your authenticator app.'**
  String get twoFactorSubtitle;

  /// No description provided for @recoverySubtitle.
  ///
  /// In en, this message translates to:
  /// **'Enter one of your saved recovery codes.'**
  String get recoverySubtitle;

  /// No description provided for @code.
  ///
  /// In en, this message translates to:
  /// **'Authentication code'**
  String get code;

  /// No description provided for @recoveryCode.
  ///
  /// In en, this message translates to:
  /// **'Recovery code'**
  String get recoveryCode;

  /// No description provided for @verify.
  ///
  /// In en, this message translates to:
  /// **'Verify'**
  String get verify;

  /// No description provided for @useRecovery.
  ///
  /// In en, this message translates to:
  /// **'Use a recovery code instead'**
  String get useRecovery;

  /// No description provided for @useAuthenticator.
  ///
  /// In en, this message translates to:
  /// **'Use the authenticator app'**
  String get useAuthenticator;

  /// No description provided for @codeRequired.
  ///
  /// In en, this message translates to:
  /// **'Enter the code.'**
  String get codeRequired;

  /// No description provided for @salonPickerTitle.
  ///
  /// In en, this message translates to:
  /// **'Choose a salon'**
  String get salonPickerTitle;

  /// No description provided for @salonPickerSubtitle.
  ///
  /// In en, this message translates to:
  /// **'You work in more than one salon. You can switch later by signing in again.'**
  String get salonPickerSubtitle;

  /// No description provided for @sessionExpired.
  ///
  /// In en, this message translates to:
  /// **'Your session ended. Please sign in again.'**
  String get sessionExpired;

  /// No description provided for @startOver.
  ///
  /// In en, this message translates to:
  /// **'Start over'**
  String get startOver;

  /// No description provided for @tabToday.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get tabToday;

  /// No description provided for @tabQueue.
  ///
  /// In en, this message translates to:
  /// **'Queue'**
  String get tabQueue;

  /// No description provided for @tabCustomers.
  ///
  /// In en, this message translates to:
  /// **'Customers'**
  String get tabCustomers;

  /// No description provided for @tabPos.
  ///
  /// In en, this message translates to:
  /// **'POS'**
  String get tabPos;

  /// No description provided for @tabMe.
  ///
  /// In en, this message translates to:
  /// **'Me'**
  String get tabMe;

  /// No description provided for @posSoonTitle.
  ///
  /// In en, this message translates to:
  /// **'Checkout'**
  String get posSoonTitle;

  /// No description provided for @posSoonBody.
  ///
  /// In en, this message translates to:
  /// **'Take payments and tips right from your phone.'**
  String get posSoonBody;

  /// No description provided for @meTitle.
  ///
  /// In en, this message translates to:
  /// **'Me'**
  String get meTitle;

  /// No description provided for @meSalon.
  ///
  /// In en, this message translates to:
  /// **'Salon'**
  String get meSalon;

  /// No description provided for @meRoles.
  ///
  /// In en, this message translates to:
  /// **'Role'**
  String get meRoles;

  /// No description provided for @meLanguage.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get meLanguage;

  /// No description provided for @meTheme.
  ///
  /// In en, this message translates to:
  /// **'Appearance'**
  String get meTheme;

  /// No description provided for @roleOwner.
  ///
  /// In en, this message translates to:
  /// **'Owner'**
  String get roleOwner;

  /// No description provided for @roleGeneralManager.
  ///
  /// In en, this message translates to:
  /// **'General manager'**
  String get roleGeneralManager;

  /// No description provided for @roleBranchManager.
  ///
  /// In en, this message translates to:
  /// **'Branch manager'**
  String get roleBranchManager;

  /// No description provided for @roleReceptionist.
  ///
  /// In en, this message translates to:
  /// **'Receptionist'**
  String get roleReceptionist;

  /// No description provided for @roleBarber.
  ///
  /// In en, this message translates to:
  /// **'Barber'**
  String get roleBarber;

  /// No description provided for @roleAccountant.
  ///
  /// In en, this message translates to:
  /// **'Accountant'**
  String get roleAccountant;

  /// No description provided for @roleMarketingManager.
  ///
  /// In en, this message translates to:
  /// **'Marketing manager'**
  String get roleMarketingManager;

  /// No description provided for @roleInventoryManager.
  ///
  /// In en, this message translates to:
  /// **'Inventory manager'**
  String get roleInventoryManager;

  /// No description provided for @signOutConfirmTitle.
  ///
  /// In en, this message translates to:
  /// **'Sign out?'**
  String get signOutConfirmTitle;

  /// No description provided for @signOutConfirmBody.
  ///
  /// In en, this message translates to:
  /// **'You’ll need your password to sign in again.'**
  String get signOutConfirmBody;

  /// No description provided for @actionArrived.
  ///
  /// In en, this message translates to:
  /// **'Customer arrived'**
  String get actionArrived;

  /// No description provided for @actionStart.
  ///
  /// In en, this message translates to:
  /// **'Start service'**
  String get actionStart;

  /// No description provided for @actionComplete.
  ///
  /// In en, this message translates to:
  /// **'Complete'**
  String get actionComplete;

  /// No description provided for @addService.
  ///
  /// In en, this message translates to:
  /// **'Add a service or add-on'**
  String get addService;

  /// No description provided for @addServiceTitle.
  ///
  /// In en, this message translates to:
  /// **'Add to this visit'**
  String get addServiceTitle;

  /// No description provided for @addedToSale.
  ///
  /// In en, this message translates to:
  /// **'Added. Total now {total}'**
  String addedToSale(String total);

  /// No description provided for @askPhotoConsent.
  ///
  /// In en, this message translates to:
  /// **'Customer agrees to photos'**
  String get askPhotoConsent;

  /// No description provided for @backToToday.
  ///
  /// In en, this message translates to:
  /// **'Back to today'**
  String get backToToday;

  /// No description provided for @beardStyle.
  ///
  /// In en, this message translates to:
  /// **'Beard'**
  String get beardStyle;

  /// No description provided for @bookingTitle.
  ///
  /// In en, this message translates to:
  /// **'Booking'**
  String get bookingTitle;

  /// No description provided for @cancelRequest.
  ///
  /// In en, this message translates to:
  /// **'Cancel request'**
  String get cancelRequest;

  /// No description provided for @consentAgreed.
  ///
  /// In en, this message translates to:
  /// **'They agree'**
  String get consentAgreed;

  /// No description provided for @consentBody.
  ///
  /// In en, this message translates to:
  /// **'Ask {name}: may we keep photos of their cut here, privately, to repeat it next time? They can withdraw this any time in their app.'**
  String consentBody(String name);

  /// No description provided for @consentTitle.
  ///
  /// In en, this message translates to:
  /// **'Photo consent'**
  String get consentTitle;

  /// No description provided for @customerCardTitle.
  ///
  /// In en, this message translates to:
  /// **'Customer'**
  String get customerCardTitle;

  /// No description provided for @customerNote.
  ///
  /// In en, this message translates to:
  /// **'Customer note: {note}'**
  String customerNote(String note);

  /// No description provided for @customersHintTitle.
  ///
  /// In en, this message translates to:
  /// **'Find a customer'**
  String get customersHintTitle;

  /// No description provided for @customersHintBody.
  ///
  /// In en, this message translates to:
  /// **'Search by name or phone to open their card and history.'**
  String get customersHintBody;

  /// No description provided for @decrease.
  ///
  /// In en, this message translates to:
  /// **'Less'**
  String get decrease;

  /// No description provided for @increase.
  ///
  /// In en, this message translates to:
  /// **'More'**
  String get increase;

  /// No description provided for @discount.
  ///
  /// In en, this message translates to:
  /// **'Discount'**
  String get discount;

  /// No description provided for @favouriteStyles.
  ///
  /// In en, this message translates to:
  /// **'Favourite styles'**
  String get favouriteStyles;

  /// No description provided for @fromDate.
  ///
  /// In en, this message translates to:
  /// **'From'**
  String get fromDate;

  /// No description provided for @toDate.
  ///
  /// In en, this message translates to:
  /// **'To'**
  String get toDate;

  /// No description provided for @guardNumbers.
  ///
  /// In en, this message translates to:
  /// **'Guard numbers'**
  String get guardNumbers;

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

  /// No description provided for @hairStyle.
  ///
  /// In en, this message translates to:
  /// **'Hair'**
  String get hairStyle;

  /// No description provided for @inTheChair.
  ///
  /// In en, this message translates to:
  /// **'In the chair'**
  String get inTheChair;

  /// No description provided for @nextUp.
  ///
  /// In en, this message translates to:
  /// **'Next up'**
  String get nextUp;

  /// No description provided for @timelineToday.
  ///
  /// In en, this message translates to:
  /// **'Today’s timeline'**
  String get timelineToday;

  /// No description provided for @lastStyle.
  ///
  /// In en, this message translates to:
  /// **'Last style'**
  String get lastStyle;

  /// No description provided for @lastVisitOn.
  ///
  /// In en, this message translates to:
  /// **'Last visit {date}: {services}'**
  String lastVisitOn(String date, String services);

  /// No description provided for @loyalty.
  ///
  /// In en, this message translates to:
  /// **'Loyalty'**
  String get loyalty;

  /// No description provided for @minutes.
  ///
  /// In en, this message translates to:
  /// **'{count} min'**
  String minutes(int count);

  /// No description provided for @mySchedule.
  ///
  /// In en, this message translates to:
  /// **'My schedule'**
  String get mySchedule;

  /// No description provided for @myTakingsToday.
  ///
  /// In en, this message translates to:
  /// **'My takings today'**
  String get myTakingsToday;

  /// No description provided for @noBookingsToday.
  ///
  /// In en, this message translates to:
  /// **'No bookings today'**
  String get noBookingsToday;

  /// No description provided for @noBookingsTodayBody.
  ///
  /// In en, this message translates to:
  /// **'New bookings appear here as they come in.'**
  String get noBookingsTodayBody;

  /// No description provided for @noCustomersFound.
  ///
  /// In en, this message translates to:
  /// **'No customers found'**
  String get noCustomersFound;

  /// No description provided for @noHistoryYet.
  ///
  /// In en, this message translates to:
  /// **'No visits recorded yet.'**
  String get noHistoryYet;

  /// No description provided for @noPhotoConsent.
  ///
  /// In en, this message translates to:
  /// **'No photo consent at this salon yet.'**
  String get noPhotoConsent;

  /// No description provided for @noShifts.
  ///
  /// In en, this message translates to:
  /// **'No working hours'**
  String get noShifts;

  /// No description provided for @noShiftsBody.
  ///
  /// In en, this message translates to:
  /// **'Your manager hasn’t set your hours for the next two weeks.'**
  String get noShiftsBody;

  /// No description provided for @noShowsCount.
  ///
  /// In en, this message translates to:
  /// **'{count} no-shows'**
  String noShowsCount(int count);

  /// No description provided for @noTimeOff.
  ///
  /// In en, this message translates to:
  /// **'No time-off requests'**
  String get noTimeOff;

  /// No description provided for @noTimeOffBody.
  ///
  /// In en, this message translates to:
  /// **'Request days off here; your manager approves them.'**
  String get noTimeOffBody;

  /// No description provided for @noteForCustomer.
  ///
  /// In en, this message translates to:
  /// **'Note for the customer'**
  String get noteForCustomer;

  /// No description provided for @noteForCustomerHint.
  ///
  /// In en, this message translates to:
  /// **'Shown in their app, e.g. styling tips.'**
  String get noteForCustomerHint;

  /// No description provided for @privateNote.
  ///
  /// In en, this message translates to:
  /// **'Private note'**
  String get privateNote;

  /// No description provided for @privateNoteHint.
  ///
  /// In en, this message translates to:
  /// **'Staff only. Never shown to the customer.'**
  String get privateNoteHint;

  /// No description provided for @notesLabel.
  ///
  /// In en, this message translates to:
  /// **'Notes: {notes}'**
  String notesLabel(String notes);

  /// No description provided for @owes.
  ///
  /// In en, this message translates to:
  /// **'Owes {amount}'**
  String owes(String amount);

  /// No description provided for @photoAngle.
  ///
  /// In en, this message translates to:
  /// **'Photo: {angle}'**
  String photoAngle(String angle);

  /// No description provided for @photosAllowed.
  ///
  /// In en, this message translates to:
  /// **'Photos allowed'**
  String get photosAllowed;

  /// No description provided for @photosNotAllowed.
  ///
  /// In en, this message translates to:
  /// **'No photos'**
  String get photosNotAllowed;

  /// No description provided for @pickValidDates.
  ///
  /// In en, this message translates to:
  /// **'Choose a start and an end date.'**
  String get pickValidDates;

  /// No description provided for @pointsCount.
  ///
  /// In en, this message translates to:
  /// **'{count} pts'**
  String pointsCount(int count);

  /// No description provided for @prefersBarber.
  ///
  /// In en, this message translates to:
  /// **'Prefers {name}'**
  String prefersBarber(String name);

  /// No description provided for @privateNoteLine.
  ///
  /// In en, this message translates to:
  /// **'Private: {note}'**
  String privateNoteLine(String note);

  /// No description provided for @productsHint.
  ///
  /// In en, this message translates to:
  /// **'Comma-separated, e.g. matte wax'**
  String get productsHint;

  /// No description provided for @productsLine.
  ///
  /// In en, this message translates to:
  /// **'Products: {products}'**
  String productsLine(String products);

  /// No description provided for @productsUsed.
  ///
  /// In en, this message translates to:
  /// **'Products used'**
  String get productsUsed;

  /// No description provided for @reasonOptional.
  ///
  /// In en, this message translates to:
  /// **'Reason (optional)'**
  String get reasonOptional;

  /// No description provided for @recordStyle.
  ///
  /// In en, this message translates to:
  /// **'Record the style'**
  String get recordStyle;

  /// No description provided for @requestTimeOff.
  ///
  /// In en, this message translates to:
  /// **'Request time off'**
  String get requestTimeOff;

  /// No description provided for @rewardReady.
  ///
  /// In en, this message translates to:
  /// **'Reward ready'**
  String get rewardReady;

  /// No description provided for @salePaid.
  ///
  /// In en, this message translates to:
  /// **'Paid. Thank you!'**
  String get salePaid;

  /// No description provided for @saleReadyForYou.
  ///
  /// In en, this message translates to:
  /// **'Ready to take payment at the till.'**
  String get saleReadyForYou;

  /// No description provided for @saleSentToReception.
  ///
  /// In en, this message translates to:
  /// **'Sent to reception — the customer pays at the till.'**
  String get saleSentToReception;

  /// No description provided for @saleTitle.
  ///
  /// In en, this message translates to:
  /// **'Sale'**
  String get saleTitle;

  /// No description provided for @saveAndContinue.
  ///
  /// In en, this message translates to:
  /// **'Save and continue'**
  String get saveAndContinue;

  /// No description provided for @searchCustomers.
  ///
  /// In en, this message translates to:
  /// **'Search'**
  String get searchCustomers;

  /// No description provided for @searchCustomersHint.
  ///
  /// In en, this message translates to:
  /// **'Name or phone'**
  String get searchCustomersHint;

  /// No description provided for @sendRequest.
  ///
  /// In en, this message translates to:
  /// **'Send request'**
  String get sendRequest;

  /// No description provided for @servicesCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 service} other{{count} services}}'**
  String servicesCount(int count);

  /// No description provided for @statusPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get statusPending;

  /// No description provided for @statusConfirmed.
  ///
  /// In en, this message translates to:
  /// **'Confirmed'**
  String get statusConfirmed;

  /// No description provided for @statusArrived.
  ///
  /// In en, this message translates to:
  /// **'Arrived'**
  String get statusArrived;

  /// No description provided for @statusInService.
  ///
  /// In en, this message translates to:
  /// **'In service'**
  String get statusInService;

  /// No description provided for @statusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statusCompleted;

  /// No description provided for @statusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get statusCancelled;

  /// No description provided for @statusNoShow.
  ///
  /// In en, this message translates to:
  /// **'No-show'**
  String get statusNoShow;

  /// No description provided for @stylesUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Styles couldn’t load. Pull to retry.'**
  String get stylesUnavailable;

  /// No description provided for @takePhoto.
  ///
  /// In en, this message translates to:
  /// **'Take a photo'**
  String get takePhoto;

  /// No description provided for @takeAnotherPhoto.
  ///
  /// In en, this message translates to:
  /// **'Take another photo ({count} saved)'**
  String takeAnotherPhoto(int count);

  /// No description provided for @takingsUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Takings couldn’t load right now.'**
  String get takingsUnavailable;

  /// No description provided for @timeOff.
  ///
  /// In en, this message translates to:
  /// **'Time off'**
  String get timeOff;

  /// No description provided for @timeOffAnnual.
  ///
  /// In en, this message translates to:
  /// **'Annual'**
  String get timeOffAnnual;

  /// No description provided for @timeOffSick.
  ///
  /// In en, this message translates to:
  /// **'Sick'**
  String get timeOffSick;

  /// No description provided for @timeOffPersonal.
  ///
  /// In en, this message translates to:
  /// **'Personal'**
  String get timeOffPersonal;

  /// No description provided for @timeOffOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get timeOffOther;

  /// No description provided for @timeOffApproved.
  ///
  /// In en, this message translates to:
  /// **'Approved'**
  String get timeOffApproved;

  /// No description provided for @timeOffRejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get timeOffRejected;

  /// No description provided for @timeOffCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get timeOffCancelled;

  /// No description provided for @timeOffPending.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get timeOffPending;

  /// No description provided for @tipsAmount.
  ///
  /// In en, this message translates to:
  /// **'Tips {amount}'**
  String tipsAmount(String amount);

  /// No description provided for @toTheTill.
  ///
  /// In en, this message translates to:
  /// **'To the till'**
  String get toTheTill;

  /// No description provided for @total.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get total;

  /// No description provided for @visitHistory.
  ///
  /// In en, this message translates to:
  /// **'Visit history'**
  String get visitHistory;

  /// No description provided for @visitsCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =0{New customer} =1{1 visit} other{{count} visits}}'**
  String visitsCount(int count);

  /// No description provided for @walkIn.
  ///
  /// In en, this message translates to:
  /// **'Walk-in'**
  String get walkIn;

  /// No description provided for @captureTitle.
  ///
  /// In en, this message translates to:
  /// **'What did you do?'**
  String get captureTitle;

  /// No description provided for @queueBranch.
  ///
  /// In en, this message translates to:
  /// **'Branch'**
  String get queueBranch;

  /// No description provided for @queueAddWalkIn.
  ///
  /// In en, this message translates to:
  /// **'Add walk-in'**
  String get queueAddWalkIn;

  /// No description provided for @queueAdd.
  ///
  /// In en, this message translates to:
  /// **'Add to the queue'**
  String get queueAdd;

  /// No description provided for @queueAdded.
  ///
  /// In en, this message translates to:
  /// **'Added to the queue.'**
  String get queueAdded;

  /// No description provided for @queueNoBranchTitle.
  ///
  /// In en, this message translates to:
  /// **'No branch'**
  String get queueNoBranchTitle;

  /// No description provided for @queueNoBranchBody.
  ///
  /// In en, this message translates to:
  /// **'You aren’t assigned to a branch yet.'**
  String get queueNoBranchBody;

  /// No description provided for @queueBarbers.
  ///
  /// In en, this message translates to:
  /// **'Barbers'**
  String get queueBarbers;

  /// No description provided for @queueNoBarbers.
  ///
  /// In en, this message translates to:
  /// **'No barber is working for the rest of today.'**
  String get queueNoBarbers;

  /// No description provided for @queueFreeNow.
  ///
  /// In en, this message translates to:
  /// **'Free now'**
  String get queueFreeNow;

  /// No description provided for @queueInChairUntil.
  ///
  /// In en, this message translates to:
  /// **'In the chair until {time}'**
  String queueInChairUntil(String time);

  /// No description provided for @queueBookedUntil.
  ///
  /// In en, this message translates to:
  /// **'Booked until {time}'**
  String queueBookedUntil(String time);

  /// No description provided for @queueCallNext.
  ///
  /// In en, this message translates to:
  /// **'Call next'**
  String get queueCallNext;

  /// No description provided for @queueNobodyForYou.
  ///
  /// In en, this message translates to:
  /// **'Nobody in line can be served by this chair right now.'**
  String get queueNobodyForYou;

  /// No description provided for @queueLine.
  ///
  /// In en, this message translates to:
  /// **'The line'**
  String get queueLine;

  /// No description provided for @queueWaitingCount.
  ///
  /// In en, this message translates to:
  /// **'{count} waiting'**
  String queueWaitingCount(int count);

  /// No description provided for @queueEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'Nobody is waiting'**
  String get queueEmptyTitle;

  /// No description provided for @queueEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Walk-ins added here, or who join from the customer app, appear in order.'**
  String get queueEmptyBody;

  /// No description provided for @queueWith.
  ///
  /// In en, this message translates to:
  /// **'with {name}'**
  String queueWith(String name);

  /// No description provided for @queueAskedFor.
  ///
  /// In en, this message translates to:
  /// **'asked for {name}'**
  String queueAskedFor(String name);

  /// No description provided for @queueLikely.
  ///
  /// In en, this message translates to:
  /// **'likely {name}'**
  String queueLikely(String name);

  /// No description provided for @queueVip.
  ///
  /// In en, this message translates to:
  /// **'VIP'**
  String get queueVip;

  /// No description provided for @queueHasAppointment.
  ///
  /// In en, this message translates to:
  /// **'Has an appointment'**
  String get queueHasAppointment;

  /// No description provided for @queueNormal.
  ///
  /// In en, this message translates to:
  /// **'Normal'**
  String get queueNormal;

  /// No description provided for @queueInChair.
  ///
  /// In en, this message translates to:
  /// **'In the chair'**
  String get queueInChair;

  /// No description provided for @queueCalled.
  ///
  /// In en, this message translates to:
  /// **'Called'**
  String get queueCalled;

  /// No description provided for @queueEstimate.
  ///
  /// In en, this message translates to:
  /// **'About {time} ({minutes} min)'**
  String queueEstimate(String time, int minutes);

  /// No description provided for @queueNoEstimate.
  ///
  /// In en, this message translates to:
  /// **'No free time left today'**
  String get queueNoEstimate;

  /// No description provided for @queueMovedBecause.
  ///
  /// In en, this message translates to:
  /// **'Moved: {reason}'**
  String queueMovedBecause(String reason);

  /// No description provided for @queueCallTo.
  ///
  /// In en, this message translates to:
  /// **'Call to {name}'**
  String queueCallTo(String name);

  /// No description provided for @queueCallToMe.
  ///
  /// In en, this message translates to:
  /// **'Call to my chair'**
  String get queueCallToMe;

  /// No description provided for @queueStart.
  ///
  /// In en, this message translates to:
  /// **'Start'**
  String get queueStart;

  /// No description provided for @queueFinish.
  ///
  /// In en, this message translates to:
  /// **'Finish'**
  String get queueFinish;

  /// No description provided for @queueMove.
  ///
  /// In en, this message translates to:
  /// **'Move'**
  String get queueMove;

  /// No description provided for @queueLeft.
  ///
  /// In en, this message translates to:
  /// **'Left'**
  String get queueLeft;

  /// No description provided for @queueMoveTitle.
  ///
  /// In en, this message translates to:
  /// **'Move {name}'**
  String queueMoveTitle(String name);

  /// No description provided for @queueNewPlace.
  ///
  /// In en, this message translates to:
  /// **'New place in line'**
  String get queueNewPlace;

  /// No description provided for @queueReason.
  ///
  /// In en, this message translates to:
  /// **'Reason'**
  String get queueReason;

  /// No description provided for @queueReasonHint.
  ///
  /// In en, this message translates to:
  /// **'Required. Kept in the audit log.'**
  String get queueReasonHint;

  /// No description provided for @queueReasonRequired.
  ///
  /// In en, this message translates to:
  /// **'Please give a short reason.'**
  String get queueReasonRequired;

  /// No description provided for @queueName.
  ///
  /// In en, this message translates to:
  /// **'Name'**
  String get queueName;

  /// No description provided for @queuePhone.
  ///
  /// In en, this message translates to:
  /// **'Phone'**
  String get queuePhone;

  /// No description provided for @queueServices.
  ///
  /// In en, this message translates to:
  /// **'Services'**
  String get queueServices;

  /// No description provided for @queueBarber.
  ///
  /// In en, this message translates to:
  /// **'Barber'**
  String get queueBarber;

  /// No description provided for @queueAnyBarber.
  ///
  /// In en, this message translates to:
  /// **'Any barber'**
  String get queueAnyBarber;

  /// No description provided for @queuePriority.
  ///
  /// In en, this message translates to:
  /// **'Priority'**
  String get queuePriority;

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
  /// **'No notifications'**
  String get notificationsEmptyTitle;

  /// No description provided for @notificationsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'New bookings for you and time-off decisions will appear here.'**
  String get notificationsEmptyBody;

  /// No description provided for @stockTitle.
  ///
  /// In en, this message translates to:
  /// **'Stock check'**
  String get stockTitle;

  /// No description provided for @stockCode.
  ///
  /// In en, this message translates to:
  /// **'Barcode or SKU'**
  String get stockCode;

  /// No description provided for @stockCodeHint.
  ///
  /// In en, this message translates to:
  /// **'Scan or type a code'**
  String get stockCodeHint;

  /// No description provided for @stockScan.
  ///
  /// In en, this message translates to:
  /// **'Scan barcode'**
  String get stockScan;

  /// No description provided for @stockFind.
  ///
  /// In en, this message translates to:
  /// **'Look up'**
  String get stockFind;

  /// No description provided for @stockEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'Scan a product'**
  String get stockEmptyTitle;

  /// No description provided for @stockEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'See its price and how many are at your branch.'**
  String get stockEmptyBody;

  /// No description provided for @stockPrice.
  ///
  /// In en, this message translates to:
  /// **'Price'**
  String get stockPrice;

  /// No description provided for @stockOnHand.
  ///
  /// In en, this message translates to:
  /// **'At this branch'**
  String get stockOnHand;

  /// No description provided for @stockProfessional.
  ///
  /// In en, this message translates to:
  /// **'Professional use'**
  String get stockProfessional;

  /// No description provided for @stockUse.
  ///
  /// In en, this message translates to:
  /// **'Used in a service'**
  String get stockUse;

  /// No description provided for @stockUseTitle.
  ///
  /// In en, this message translates to:
  /// **'How many {name} did you use?'**
  String stockUseTitle(String name);

  /// No description provided for @stockUsed.
  ///
  /// In en, this message translates to:
  /// **'Recorded. Stock updated.'**
  String get stockUsed;

  /// No description provided for @stockLess.
  ///
  /// In en, this message translates to:
  /// **'Fewer'**
  String get stockLess;

  /// No description provided for @stockMore.
  ///
  /// In en, this message translates to:
  /// **'More'**
  String get stockMore;

  /// No description provided for @stockRecord.
  ///
  /// In en, this message translates to:
  /// **'Record'**
  String get stockRecord;

  /// No description provided for @cameraPermissionTitle.
  ///
  /// In en, this message translates to:
  /// **'Camera access is off'**
  String get cameraPermissionTitle;

  /// No description provided for @cameraPermissionBody.
  ///
  /// In en, this message translates to:
  /// **'Allow camera access in Settings, or type the code instead.'**
  String get cameraPermissionBody;

  /// No description provided for @cameraUnavailable.
  ///
  /// In en, this message translates to:
  /// **'The camera isn’t available'**
  String get cameraUnavailable;

  /// No description provided for @commissionsTitle.
  ///
  /// In en, this message translates to:
  /// **'My commissions'**
  String get commissionsTitle;

  /// No description provided for @commissionsThisMonth.
  ///
  /// In en, this message translates to:
  /// **'This month so far'**
  String get commissionsThisMonth;

  /// No description provided for @commissionsThisMonthHint.
  ///
  /// In en, this message translates to:
  /// **'Not yet on a statement. Refunds lower it.'**
  String get commissionsThisMonthHint;

  /// No description provided for @commissionsServices.
  ///
  /// In en, this message translates to:
  /// **'Services'**
  String get commissionsServices;

  /// No description provided for @commissionsProducts.
  ///
  /// In en, this message translates to:
  /// **'Products'**
  String get commissionsProducts;

  /// No description provided for @commissionsTips.
  ///
  /// In en, this message translates to:
  /// **'Tips'**
  String get commissionsTips;

  /// No description provided for @commissionsStatements.
  ///
  /// In en, this message translates to:
  /// **'Statements'**
  String get commissionsStatements;

  /// No description provided for @commissionsEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'No statements yet'**
  String get commissionsEmptyTitle;

  /// No description provided for @commissionsEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Your statements appear here when the salon prepares them.'**
  String get commissionsEmptyBody;

  /// No description provided for @commissionsApproved.
  ///
  /// In en, this message translates to:
  /// **'Approved'**
  String get commissionsApproved;

  /// No description provided for @commissionsDraft.
  ///
  /// In en, this message translates to:
  /// **'Draft — may still change'**
  String get commissionsDraft;

  /// No description provided for @commissionsStatement.
  ///
  /// In en, this message translates to:
  /// **'Statement'**
  String get commissionsStatement;

  /// No description provided for @commissionsDeductions.
  ///
  /// In en, this message translates to:
  /// **'Deductions'**
  String get commissionsDeductions;

  /// No description provided for @commissionsMinus.
  ///
  /// In en, this message translates to:
  /// **'−{amount}'**
  String commissionsMinus(String amount);

  /// No description provided for @commissionsNoLines.
  ///
  /// In en, this message translates to:
  /// **'Nothing earned in this period.'**
  String get commissionsNoLines;

  /// No description provided for @commissionsRefund.
  ///
  /// In en, this message translates to:
  /// **'refund'**
  String get commissionsRefund;

  /// No description provided for @commissionsLockedNote.
  ///
  /// In en, this message translates to:
  /// **'Approved and locked. Refunds after approval appear in your next statement.'**
  String get commissionsLockedNote;

  /// No description provided for @walletStampTitle.
  ///
  /// In en, this message translates to:
  /// **'Stamp a card'**
  String get walletStampTitle;

  /// No description provided for @walletStampSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Scan a customer’s digital stamp card'**
  String get walletStampSubtitle;

  /// No description provided for @walletCode.
  ///
  /// In en, this message translates to:
  /// **'Card code'**
  String get walletCode;

  /// No description provided for @walletCodeHint.
  ///
  /// In en, this message translates to:
  /// **'Scan the QR or type the desk code'**
  String get walletCodeHint;

  /// No description provided for @walletScan.
  ///
  /// In en, this message translates to:
  /// **'Scan card'**
  String get walletScan;

  /// No description provided for @walletFind.
  ///
  /// In en, this message translates to:
  /// **'Find card'**
  String get walletFind;

  /// No description provided for @walletEmptyTitle.
  ///
  /// In en, this message translates to:
  /// **'Scan the customer’s card'**
  String get walletEmptyTitle;

  /// No description provided for @walletEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Ask the customer to open their digital card, then scan its QR code.'**
  String get walletEmptyBody;

  /// No description provided for @walletStamps.
  ///
  /// In en, this message translates to:
  /// **'Stamps'**
  String get walletStamps;

  /// No description provided for @walletVisits.
  ///
  /// In en, this message translates to:
  /// **'Haircuts'**
  String get walletVisits;

  /// No description provided for @walletStampsOf.
  ///
  /// In en, this message translates to:
  /// **'{stamps} of {required} stamps'**
  String walletStampsOf(int stamps, int required);

  /// No description provided for @walletRewardReady.
  ///
  /// In en, this message translates to:
  /// **'Reward ready'**
  String get walletRewardReady;

  /// No description provided for @walletRewardIs.
  ///
  /// In en, this message translates to:
  /// **'Reward: {reward}'**
  String walletRewardIs(String reward);

  /// No description provided for @walletPaused.
  ///
  /// In en, this message translates to:
  /// **'Paused'**
  String get walletPaused;

  /// No description provided for @walletStampVisit.
  ///
  /// In en, this message translates to:
  /// **'Stamp today’s visit'**
  String get walletStampVisit;

  /// No description provided for @walletStamped.
  ///
  /// In en, this message translates to:
  /// **'Visit stamped'**
  String get walletStamped;

  /// No description provided for @walletStampedReward.
  ///
  /// In en, this message translates to:
  /// **'Visit stamped — the reward is ready'**
  String get walletStampedReward;

  /// No description provided for @walletAlreadyStamped.
  ///
  /// In en, this message translates to:
  /// **'This card was already stamped today.'**
  String get walletAlreadyStamped;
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
