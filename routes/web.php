<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\MailTemplateController;
use App\Http\Controllers\IntakeController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\OfferPublicController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\TravelCostController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffPortalController;
use App\Http\Controllers\StaffHoursController;
use App\Http\Controllers\CanvaTemplateController;
use App\Http\Controllers\BriefingController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ChecklistStepController;
use App\Http\Controllers\SocialQueueController;
use App\Http\Controllers\SocialApprovalController;
use Illuminate\Support\Facades\Route;

// iCal feed (geen auth, token-beveiligd)
Route::get('/ical/{token}.ics', [BookingController::class, 'ical'])->name('bookings.ical');

// Medewerker planning (geen login, token-beveiligd)
Route::get('/medewerker/{token}', [StaffPortalController::class, 'show'])->name('staff.portal');
Route::post('/medewerker/{token}/uren', [StaffPortalController::class, 'submitHours'])->name('staff.portal.hours.submit');
Route::post('/medewerker/{token}/shift-uren', [StaffPortalController::class, 'submitShiftHours'])->name('staff.portal.shift-hours.submit');
Route::post('/medewerker/{token}/uren/combineer', [StaffPortalController::class, 'markCombined'])->name('staff.portal.hours.combine');
Route::post('/medewerker/{token}/uren/{hoursId}/combineer-terug', [StaffPortalController::class, 'unmarkCombined'])->name('staff.portal.hours.uncombine');
Route::post('/medewerker/{token}/aanmelden', [StaffPortalController::class, 'signup'])->name('staff.portal.signup');
Route::post('/medewerker/{token}/kan-niet', [StaffPortalController::class, 'decline'])->name('staff.portal.decline');
Route::post('/medewerker/{token}/afmelden', [StaffPortalController::class, 'withdraw'])->name('staff.portal.withdraw');
Route::post('/medewerker/{token}/storing', [StaffPortalController::class, 'reportIncident'])->name('staff.portal.incident');
Route::post('/medewerker/{token}/melding', [StaffPortalController::class, 'submitReport'])->name('staff.portal.report');
Route::post('/medewerker/{token}/shift-aanmelden', [StaffPortalController::class, 'shiftSignup'])->name('staff.portal.shift-signup');
Route::post('/medewerker/{token}/shift-afmelden', [StaffPortalController::class, 'shiftWithdraw'])->name('staff.portal.shift-withdraw');

// Bezorger-checklist per boeking (login-loos, token-beveiligd)
Route::get('/medewerker/{token}/checklist/{booking}', [ChecklistController::class, 'show'])->name('staff.checklist')->whereNumber('booking');
Route::post('/medewerker/{token}/checklist/{booking}/stap', [ChecklistController::class, 'toggleStep'])->name('staff.checklist.step')->whereNumber('booking');
Route::post('/medewerker/{token}/checklist/{booking}/notitie', [ChecklistController::class, 'saveNote'])->name('staff.checklist.note')->whereNumber('booking');
Route::post('/medewerker/{token}/checklist/{booking}/foto', [ChecklistController::class, 'uploadPhoto'])->name('staff.checklist.photo')->whereNumber('booking');
Route::post('/medewerker/{token}/checklist/{booking}/storing', [ChecklistController::class, 'reportStoring'])->name('staff.checklist.storing')->whereNumber('booking');
Route::post('/medewerker/{token}/checklist/{booking}/social-klaar', [ChecklistController::class, 'markSocialReady'])->name('staff.checklist.social-ready')->whereNumber('booking');
Route::post('/medewerker/{token}/checklist/{booking}/social-tekst', [ChecklistController::class, 'saveSocialCaption'])->name('staff.checklist.social-caption')->whereNumber('booking');

// Social-post akkoordpagina (login-loos, CSRF op de acties, eenmalig + 14 dagen geldig)
Route::get('/social/akkoord/{token}', [SocialApprovalController::class, 'show'])->name('social.approval');
Route::post('/social/akkoord/{token}/akkoord', [SocialApprovalController::class, 'approve'])->name('social.approval.approve');
Route::post('/social/akkoord/{token}/afwijzen', [SocialApprovalController::class, 'reject'])->name('social.approval.reject');
Route::post('/medewerker/{token}/checklist-foto/{photo}', [ChecklistController::class, 'updatePhoto'])->name('staff.checklist.photo.update')->whereNumber('photo');
Route::delete('/medewerker/{token}/checklist-foto/{photo}', [ChecklistController::class, 'deletePhoto'])->name('staff.checklist.photo.delete')->whereNumber('photo');

// Publiek open-rittenbord (read-only, voor delen in WhatsApp-groep)
Route::get('/ritten/{account}', [\App\Http\Controllers\RidesBoardController::class, 'show'])->name('rides.board');
// Publiek shift-bord (read-only) — vervangt het ritten-bord
Route::get('/shifts-bord/{account}', [\App\Http\Controllers\ShiftsBoardController::class, 'show'])->name('shifts.board');

// Publiek productiebord (geen login) — vervangt Google Drive voor de photobooths
Route::get('/productie/{token}', [\App\Http\Controllers\ProductionController::class, 'board'])->name('production.board');
Route::get('/productie/{token}/download/{booking}', [\App\Http\Controllers\ProductionController::class, 'download'])->name('production.download');
Route::get('/productie/{token}/download/{booking}/extra/{index}', [\App\Http\Controllers\ProductionController::class, 'downloadExtra'])->name('production.download.extra');

// Webhook voor inkomende leads (bijv. Elementor) — geen auth, geen CSRF, token-beveiligd
Route::post('/webhook/lead/{token}', [WebhookController::class, 'lead'])->name('webhook.lead');

// Publieke klantportaal (geen auth) — max 60 requests/minuut per IP
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/boeking/{token}', [PortalController::class, 'show'])->name('portal.show');
    Route::post('/boeking/{token}/betalen', [PortalController::class, 'startPayment'])->name('portal.payment-start');
    Route::get('/boeking/{token}/betaling-return', [PortalController::class, 'paymentReturn'])->name('portal.payment-return');
    Route::get('/boeking/{token}/ontwerp', [PortalController::class, 'stripDesignView'])->name('portal.strip-design');
    Route::get('/boeking/{token}/ontwerp-tool', [PortalController::class, 'designTool'])->name('portal.design-tool');
    Route::post('/boeking/{token}/ontwerp-tool/state', [PortalController::class, 'designToolSaveState'])->name('portal.design-tool.state');
    Route::post('/boeking/{token}/ontwerp-tool/genereer', [PortalController::class, 'designToolGenerate'])->name('portal.design-tool.generate');
    Route::post('/boeking/{token}/ontwerp-tool/logo', [PortalController::class, 'designToolCutoutLogo'])->name('portal.design-tool.logo');
    Route::post('/boeking/{token}/ontwerp-tool/logo/upload', [PortalController::class, 'designToolUploadLogo'])->name('portal.design-tool.logo.upload');
    Route::post('/boeking/{token}/ontwerp-tool/element', [PortalController::class, 'designToolUseElement'])->name('portal.design-tool.element');
    Route::post('/boeking/{token}/ontwerp-tool/masker', [PortalController::class, 'designToolApplyMask'])->name('portal.design-tool.mask');
    Route::post('/boeking/{token}/ontwerp-tool/klaar', [PortalController::class, 'designToolFinish'])->name('portal.design-tool.finish');
    Route::post('/boeking/{token}/strip-review', [PortalController::class, 'stripReview'])->name('portal.strip-review');
    Route::post('/boeking/{token}/strip-input', [PortalController::class, 'submitStripInput'])->name('portal.strip-input');
    Route::post('/boeking/{token}/strip-choose-path', [PortalController::class, 'chooseDesignPath'])->name('portal.strip-choose-path');
    Route::post('/boeking/{token}/strip-reset', [PortalController::class, 'resetStripChoice'])->name('portal.strip-reset');
    Route::post('/boeking/{token}/return-time', [PortalController::class, 'requestReturnTime'])->name('portal.return-time');
    Route::post('/boeking/{token}/contactpersoon', [PortalController::class, 'saveLocationContact'])->name('portal.location-contact');
    Route::post('/boeking/{token}/wijziging-aanvragen', [PortalController::class, 'requestTimeChange'])->name('portal.request-time-change');
    Route::post('/boeking/{token}/upsell', [PortalController::class, 'addUpsell'])->name('portal.upsell.add');
    Route::post('/boeking/{token}/upsell/verwijderen', [PortalController::class, 'removeUpsell'])->name('portal.upsell.remove');
    Route::get('/boeking/{token}/factuur', [PortalController::class, 'factuurDownload'])->name('portal.factuur-download');

    // Intake flow (klant vult in na bevestiging)
    Route::get('/boeking/{token}/intake', [IntakeController::class, 'show'])->name('portal.intake');
    Route::post('/boeking/{token}/intake/{step}', [IntakeController::class, 'saveStep'])->name('portal.intake.save');
    Route::post('/boeking/{token}/approve-pickup', [IntakeController::class, 'approvePickup'])->name('portal.intake.approve-pickup');

    // Publieke 1-klik goedkeuring van een bezorg/ophaal-wijziging (uit admin-mail)
    Route::get('/boeking-wijziging/{token}', [\App\Http\Controllers\BookingChangeController::class, 'approve'])->name('booking.change.approve');

    // Publieke offertepagina
    Route::get('/offerte/{token}', [OfferPublicController::class, 'show'])->name('offer.show');
    Route::post('/offerte/{token}/accept', [OfferPublicController::class, 'accept'])->name('offer.accept');

    // Publieke galerij (branded wrapper met iframe)
    Route::get('/g/{token}', [\App\Http\Controllers\GalleryController::class, 'show'])->name('gallery.show');
    // Eigen galerij (foto's van de eigen booth-software): bestanden, zip en de pagina van één gast
    Route::get('/g/{token}/live', [\App\Http\Controllers\GalleryController::class, 'live'])->name('gallery.live');
    Route::get('/g/{token}/live.json', [\App\Http\Controllers\GalleryController::class, 'liveData'])->name('gallery.live-data');
    Route::get('/g/{token}/alles.zip', [\App\Http\Controllers\GalleryController::class, 'zip'])->name('gallery.zip');
    Route::get('/g/{token}/f/{session}/{name}', [\App\Http\Controllers\GalleryController::class, 'file'])->name('gallery.file')->where(['session' => '[A-Za-z0-9._\-]+', 'name' => '[A-Za-z0-9._\-]+']);
    Route::get('/s/{token}', [\App\Http\Controllers\BoothShareController::class, 'show'])->name('booth-share.show')->where('token', '[A-Za-z0-9]{16,40}');
    Route::get('/s/{token}/f/{name}', [\App\Http\Controllers\BoothShareController::class, 'file'])->name('booth-share.file')->where(['token' => '[A-Za-z0-9]{16,40}', 'name' => '[A-Za-z0-9._\-]+']);
});

// Betaling webhook — geen CSRF, geen throttle (Mollie server-to-server)
Route::post('/boeking/{token}/betaling-webhook', [PortalController::class, 'paymentWebhook'])->name('portal.payment-webhook');

// Inloggen — max 5 pogingen per minuut per IP
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Beveiligde routes
Route::middleware('auth')->group(function () {
    Route::get('/', fn() => redirect()->route('bookings.index'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Reiskosten berekening (AJAX)
    Route::get('/reiskosten', [TravelCostController::class, 'calculate'])->name('reiskosten.calculate');
    Route::get('/api/analytics/trends', [DashboardController::class, 'trends'])->name('analytics.trends');

    // Leads
    Route::get('bellijst', [LeadController::class, 'callList'])->name('leads.call-list');
    Route::resource('leads', LeadController::class);
    Route::post('leads/{lead}/notitie', [LeadController::class, 'addNote'])->name('leads.add-note');
    Route::get('leads/{lead}/contact-log', [LeadController::class, 'contactLog'])->name('leads.contact-log');
    Route::post('leads/{lead}/contact', [LeadController::class, 'logContact'])->name('leads.log-contact');
    Route::post('leads/{lead}/afwijzen', [LeadController::class, 'afwijzen'])->name('leads.afwijzen');
    Route::post('leads/{lead}/geen-beschikbaarheid', [LeadController::class, 'geenBeschikbaarheid'])->name('leads.geen-beschikbaarheid');
    Route::post('leads/{lead}/akkoord', [LeadController::class, 'akkoord'])->name('leads.akkoord');
    Route::patch('leads/{lead}/follow-up', [LeadController::class, 'updateFollowUp'])->name('leads.follow-up');
    Route::patch('leads/{lead}/kans', [LeadController::class, 'updateChance'])->name('leads.kans');

    // Boekingen
    // Routes MUST come before resource route to avoid {booking} catching them
    Route::get('bookings/calendar', [BookingController::class, 'calendar'])->name('bookings.calendar');
    Route::get('bookings/follow-up', [BookingController::class, 'followUp'])->name('bookings.follow-up');
    Route::get('bookings/planning', [BookingController::class, 'planning'])->name('bookings.planning');
    Route::get('bookings/staff-planning', [BookingController::class, 'staffPlanning'])->name('bookings.staff-planning');
    Route::post('bookings/staff-planning/open-all', [BookingController::class, 'openAllUnassigned'])->name('bookings.open-all-rides');

    // Shifts — medewerkers plannen op shifts met meerdere klussen + route
    Route::get('shifts', [\App\Http\Controllers\ShiftController::class, 'index'])->name('shifts.index');
    Route::post('shifts', [\App\Http\Controllers\ShiftController::class, 'store'])->name('shifts.store');
    Route::patch('shifts/{shift}', [\App\Http\Controllers\ShiftController::class, 'update'])->name('shifts.update');
    Route::delete('shifts/{shift}', [\App\Http\Controllers\ShiftController::class, 'destroy'])->name('shifts.destroy');
    Route::post('shifts/{shift}/jobs', [\App\Http\Controllers\ShiftController::class, 'attachJob'])->name('shifts.jobs.attach');
    Route::post('shifts/{shift}/reorder', [\App\Http\Controllers\ShiftController::class, 'reorder'])->name('shifts.reorder');
    Route::post('shifts/{shift}/recompute', [\App\Http\Controllers\ShiftController::class, 'recompute'])->name('shifts.recompute');
    Route::post('shifts/{shift}/toggle-open', [\App\Http\Controllers\ShiftController::class, 'toggleOpen'])->name('shifts.toggle-open');
    Route::post('shifts/{shift}/assign-signup', [\App\Http\Controllers\ShiftController::class, 'assignSignup'])->name('shifts.assign-signup');
    Route::delete('shift-jobs/{job}', [\App\Http\Controllers\ShiftController::class, 'detachJob'])->name('shifts.jobs.detach');
    Route::patch('shift-jobs/{job}', [\App\Http\Controllers\ShiftController::class, 'updateJob'])->name('shifts.jobs.update');
    Route::post('bookings/{booking}/assign-staff', [BookingController::class, 'assignStaff'])->name('bookings.assign-staff');
    Route::post('bookings/{booking}/toggle-ride-open', [BookingController::class, 'toggleRideOpen'])->name('bookings.toggle-ride-open');
    Route::get('bookings/archive', [BookingController::class, 'archive'])->name('bookings.archive');
    Route::get('bookings/unit-availability', [BookingController::class, 'unitAvailability'])->name('bookings.unit-availability');
    Route::get('bookings/day-logistics', [BookingController::class, 'dayLogistics'])->name('bookings.day-logistics');
    Route::get('bookings/{booking}/design-modal', [BookingController::class, 'designModal'])->name('bookings.design-modal');
    Route::post('bookings/{booking}/gallery', [BookingController::class, 'saveGallery'])->name('bookings.save-gallery');
    Route::post('bookings/{booking}/booth-instellingen', [\App\Http\Controllers\BoothSettingsController::class, 'updateBooking'])->name('bookings.booth-settings');
    Route::get('bookings/{booking}/booth-gegevens.csv', [\App\Http\Controllers\BoothSettingsController::class, 'exportLeads'])->name('bookings.booth-leads');
    Route::post('bookings/{booking}/booth-galerij-vrijgeven', [\App\Http\Controllers\BoothGalleryController::class, 'release'])->name('bookings.release-booth-gallery');
    Route::post('bookings/{booking}/gallery-overslaan', [BookingController::class, 'skipGallery'])->name('bookings.skip-gallery');
    Route::post('bookings/{booking}/create-invoice', [BookingController::class, 'createInvoice'])->name('bookings.create-invoice');
    Route::post('bookings/{booking}/sync-invoice', [BookingController::class, 'syncInvoiceStatus'])->name('bookings.sync-invoice');
    Route::post('bookings/sync-all-payments', [BookingController::class, 'syncAllPayments'])->name('bookings.sync-all-payments');
    Route::post('bookings/{booking}/manual-invoice', [BookingController::class, 'saveManualInvoiceNumber'])->name('bookings.manual-invoice');
    Route::post('bookings/{booking}/moneymonk-invoice', [BookingController::class, 'saveMoneymonkInvoiceNumber'])->name('bookings.moneymonk-invoice');
    Route::post('bookings/{booking}/extra-invoice', [BookingController::class, 'addExtraInvoice'])->name('bookings.extra-invoice.add');
    Route::delete('bookings/{booking}/extra-invoice/{index}', [BookingController::class, 'removeExtraInvoice'])->name('bookings.extra-invoice.remove');
    Route::post('bookings/{booking}/skip-invoice', [BookingController::class, 'toggleSkipInvoice'])->name('bookings.skip-invoice');
    Route::post('bookings/{booking}/payment-status', [BookingController::class, 'updatePaymentStatus'])->name('bookings.payment-status');
    Route::post('bookings/{booking}/resend-confirmation', [BookingController::class, 'resendConfirmation'])->name('bookings.resend-confirmation');
    Route::post('bookings/{booking}/resend-gallery-mail', [BookingController::class, 'resendGalleryMail'])->name('bookings.resend-gallery-mail');
    Route::post('bookings/{booking}/return-time-request', [BookingController::class, 'handleReturnTimeRequest'])->name('bookings.return-time-request');
    Route::post('bookings/{booking}/verstuur-tijden-mail', [BookingController::class, 'sendTimesMail'])->name('bookings.send-times-mail');
    Route::post('bookings/{booking}/verstuur-factuur-mail', [BookingController::class, 'sendInvoiceReadyMail'])->name('bookings.send-invoice-mail');
    Route::post('bookings/{booking}/verstuur-strip-herinnering', [BookingController::class, 'sendStripReminderMail'])->name('bookings.send-strip-reminder');
    Route::post('bookings/{booking}/verstuur-strip-aanlever-herinnering', [BookingController::class, 'sendStripDeliveryReminderMail'])->name('bookings.send-strip-delivery-reminder');
    Route::post('bookings/{booking}/strip-design', [BookingController::class, 'uploadStripDesign'])->name('bookings.strip-design');
    Route::delete('bookings/{booking}/strip-design', [BookingController::class, 'deleteStripDesign'])->name('bookings.strip-design-delete');
    Route::delete('bookings/{booking}/delivery-image', [BookingController::class, 'deleteDeliveryImage'])->name('bookings.delivery-image-delete');
    Route::post('bookings/{booking}/strip-status', [BookingController::class, 'updateStripStatus'])->name('bookings.strip-status');
    Route::get('bookings/{booking}/dupliceren', [BookingController::class, 'duplicate'])->name('bookings.duplicate');
    Route::resource('bookings', BookingController::class);

    // Offertes
    Route::resource('offers', OfferController::class)->except(['index']);
    Route::post('offers/{offer}/send', [OfferController::class, 'send'])->name('offers.send');

    // Assets (voorraad)
    Route::resource('assets', AssetController::class);

    // Photobooth-storingen (log per booth)
    Route::post('assets/{asset}/storingen', [\App\Http\Controllers\PhotoboothIncidentController::class, 'store'])->name('assets.incidents.store');
    Route::post('photobooth-storingen/{incident}/oplossen', [\App\Http\Controllers\PhotoboothIncidentController::class, 'resolve'])->name('incidents.resolve');
    Route::delete('photobooth-storingen/{incident}', [\App\Http\Controllers\PhotoboothIncidentController::class, 'destroy'])->name('incidents.destroy');
    Route::resource('staff', StaffController::class)->except(['show']);

    // Canva templates galerij (admin beheert)
    Route::resource('canva-templates', CanvaTemplateController::class)
         ->parameters(['canva-templates' => 'canvaTemplate'])
         ->except(['show']);

    // Fotostrip-templatebibliotheek (goedkeuringswachtrij + beheer)
    Route::get('design-templates', [\App\Http\Controllers\DesignTemplateController::class, 'index'])->name('design-templates.index');
    Route::post('design-templates/upload', [\App\Http\Controllers\DesignTemplateController::class, 'upload'])->name('design-templates.upload');
    Route::post('design-templates/{designTemplate}/approve', [\App\Http\Controllers\DesignTemplateController::class, 'approve'])->name('design-templates.approve');
    Route::post('design-templates/{designTemplate}/reject', [\App\Http\Controllers\DesignTemplateController::class, 'reject'])->name('design-templates.reject');
    Route::post('design-templates/bulk-approve', [\App\Http\Controllers\DesignTemplateController::class, 'bulkApprove'])->name('design-templates.bulk-approve');
    Route::post('design-templates/bulk-reject', [\App\Http\Controllers\DesignTemplateController::class, 'bulkReject'])->name('design-templates.bulk-reject');
    Route::post('design-templates/bulk-recategorize', [\App\Http\Controllers\DesignTemplateController::class, 'bulkRecategorize'])->name('design-templates.bulk-recategorize');
    Route::post('design-templates/{designTemplate}/recategorize', [\App\Http\Controllers\DesignTemplateController::class, 'recategorize'])->name('design-templates.recategorize');
    Route::delete('design-templates/{designTemplate}', [\App\Http\Controllers\DesignTemplateController::class, 'destroy'])->name('design-templates.destroy');
    Route::post('design-template-categories', [\App\Http\Controllers\DesignTemplateController::class, 'storeCategory'])->name('design-templates.categories.store');
    Route::patch('design-template-categories/{category}', [\App\Http\Controllers\DesignTemplateController::class, 'updateCategory'])->name('design-templates.categories.update');
    Route::delete('design-template-categories/{category}', [\App\Http\Controllers\DesignTemplateController::class, 'destroyCategory'])->name('design-templates.categories.destroy');

    // Elementenbibliotheek (vrijgestelde elementen) — parallel aan de templatebibliotheek
    Route::post('design-elements/upload', [\App\Http\Controllers\DesignElementController::class, 'upload'])->name('design-elements.upload');
    Route::post('design-elements/{designElement}/approve', [\App\Http\Controllers\DesignElementController::class, 'approve'])->name('design-elements.approve');
    Route::post('design-elements/{designElement}/reject', [\App\Http\Controllers\DesignElementController::class, 'reject'])->name('design-elements.reject');
    Route::post('design-elements/bulk-approve', [\App\Http\Controllers\DesignElementController::class, 'bulkApprove'])->name('design-elements.bulk-approve');
    Route::post('design-elements/bulk-reject', [\App\Http\Controllers\DesignElementController::class, 'bulkReject'])->name('design-elements.bulk-reject');
    Route::post('design-elements/bulk-recategorize', [\App\Http\Controllers\DesignElementController::class, 'bulkRecategorize'])->name('design-elements.bulk-recategorize');
    Route::post('design-elements/{designElement}/recategorize', [\App\Http\Controllers\DesignElementController::class, 'recategorize'])->name('design-elements.recategorize');
    Route::delete('design-elements/{designElement}', [\App\Http\Controllers\DesignElementController::class, 'destroy'])->name('design-elements.destroy');
    Route::post('design-element-categories', [\App\Http\Controllers\DesignElementController::class, 'storeCategory'])->name('design-elements.categories.store');
    Route::patch('design-element-categories/{category}', [\App\Http\Controllers\DesignElementController::class, 'updateCategory'])->name('design-elements.categories.update');
    Route::delete('design-element-categories/{category}', [\App\Http\Controllers\DesignElementController::class, 'destroyCategory'])->name('design-elements.categories.destroy');

    // AI Ontwerp-generator (fotostrips genereren) — ingang toont een boekingoverzicht;
    // ontwerpen kan uitsluitend gekoppeld aan een boeking (design.booking.*).
    Route::get('ontwerp-generator', [\App\Http\Controllers\DesignGeneratorController::class, 'index'])->name('design.index');
    Route::post('ontwerp-generator/prompt', [\App\Http\Controllers\DesignGeneratorController::class, 'updatePrompt'])->name('design.prompt.update');
    Route::post('ontwerp-generator/masks', [\App\Http\Controllers\DesignGeneratorController::class, 'uploadMask'])->name('design.masks.upload');
    Route::post('ontwerp-generator/masks/apply', [\App\Http\Controllers\DesignGeneratorController::class, 'applyMask'])->name('design.masks.apply');
    Route::delete('ontwerp-generator/masks/{mask}', [\App\Http\Controllers\DesignGeneratorController::class, 'destroyMask'])->name('design.masks.destroy');

    // Ontwerp-generator gekoppeld aan een boeking
    Route::get('ontwerp-generator/boeking/{booking}', [\App\Http\Controllers\DesignGeneratorController::class, 'bookingIndex'])->name('design.booking');
    Route::post('ontwerp-generator/boeking/{booking}/state', [\App\Http\Controllers\DesignGeneratorController::class, 'bookingSaveState'])->name('design.booking.state');
    Route::post('ontwerp-generator/boeking/{booking}/genereer', [\App\Http\Controllers\DesignGeneratorController::class, 'bookingGenerate'])->name('design.booking.generate');
    Route::post('ontwerp-generator/boeking/{booking}/logo', [\App\Http\Controllers\DesignGeneratorController::class, 'bookingCutoutLogo'])->name('design.booking.logo');
    Route::post('ontwerp-generator/boeking/{booking}/logo/upload', [\App\Http\Controllers\DesignGeneratorController::class, 'bookingUploadLogo'])->name('design.booking.logo.upload');
    Route::post('ontwerp-generator/boeking/{booking}/element', [\App\Http\Controllers\DesignGeneratorController::class, 'bookingUseElement'])->name('design.booking.element');
    Route::post('ontwerp-generator/boeking/{booking}/stuur', [\App\Http\Controllers\DesignGeneratorController::class, 'bookingSendToCustomer'])->name('design.booking.send');
    Route::post('ontwerp-generator/boeking/{booking}/productie', [\App\Http\Controllers\DesignGeneratorController::class, 'bookingSetProduction'])->name('design.booking.production');

    // Productie-bestanden (admin-beheer van de publieke productielijst)
    Route::get('productie-bestanden', [\App\Http\Controllers\ProductionController::class, 'index'])->name('production.index');
    Route::post('productie-bestanden/{booking}', [\App\Http\Controllers\ProductionController::class, 'upload'])->name('production.upload');
    Route::delete('productie-bestanden/{booking}', [\App\Http\Controllers\ProductionController::class, 'destroy'])->name('production.destroy');
    Route::post('productie-bestanden/{booking}/extra', [\App\Http\Controllers\ProductionController::class, 'uploadExtra'])->name('production.extra.upload');
    Route::delete('productie-bestanden/{booking}/extra/{index}', [\App\Http\Controllers\ProductionController::class, 'destroyExtra'])->name('production.extra.destroy');

    // Briefings (PDF voor medewerker)
    Route::resource('briefings', BriefingController::class)->except(['show']);
    Route::get('briefings/{briefing}/pdf', [BriefingController::class, 'pdf'])->name('briefings.pdf');

    // Medewerker uren
    Route::get('staff-uren', [StaffHoursController::class, 'index'])->name('staff-hours.index');
    Route::get('staff-uren/{staffHours}/goedkeuren', [StaffHoursController::class, 'show'])->name('staff-hours.show');
    Route::post('staff-uren/{staffHours}/goedkeuren', [StaffHoursController::class, 'approve'])->name('staff-hours.approve');
    Route::post('staff-uren/{staffHours}/betaald', [StaffHoursController::class, 'markPaid'])->name('staff-hours.mark-paid');
    Route::post('staff-uren/{staffHours}/terugdraaien', [StaffHoursController::class, 'revert'])->name('staff-hours.revert');
    Route::delete('staff-uren/{staffHours}', [StaffHoursController::class, 'destroy'])->name('staff-hours.destroy');

    // Taken wonen nu in de takenapp — oude links en bladwijzers gaan daarheen
    Route::get('taken', fn () => redirect()->away(\App\Helpers\TodoHelper::url()))->name('tasks.index');

    // Mailtemplates
    Route::get('mail-templates', [MailTemplateController::class, 'index'])->name('mail-templates.index');
    Route::get('mail-templates/{mailTemplate}/edit', [MailTemplateController::class, 'edit'])->name('mail-templates.edit');
    Route::put('mail-templates/{mailTemplate}', [MailTemplateController::class, 'update'])->name('mail-templates.update');
    Route::post('mail-templates/{mailTemplate}/test', [MailTemplateController::class, 'sendTest'])->name('mail-templates.test');

    // Admin
    Route::get('admin/gebruikers', [AdminController::class, 'users'])->name('admin.users');
    // Bezorger-checklist: stappen beheren per fase
    Route::get('admin/checklist', [ChecklistStepController::class, 'index'])->name('admin.checklist');
    Route::post('admin/checklist', [ChecklistStepController::class, 'store'])->name('admin.checklist.store');
    Route::put('admin/checklist/{step}', [ChecklistStepController::class, 'update'])->name('admin.checklist.update')->whereNumber('step');
    Route::delete('admin/checklist/{step}', [ChecklistStepController::class, 'destroy'])->name('admin.checklist.destroy')->whereNumber('step');
    // Social-media queue (Insta-waardige foto's uit de checklist)
    Route::get('social-media', [SocialQueueController::class, 'index'])->name('social.index');
    Route::post('social-media/boeking/{booking}/geplaatst', [SocialQueueController::class, 'togglePostedBooking'])->name('social.posted')->whereNumber('booking');
    Route::post('social-media/testwebhook', [SocialQueueController::class, 'testWebhook'])->name('social.test-webhook');
    Route::post('social-media/token', [SocialQueueController::class, 'createToken'])->name('social.token.create');
    Route::delete('social-media/token/{token}', [SocialQueueController::class, 'revokeToken'])->name('social.token.revoke')->whereNumber('token');
    Route::post('bookings/{booking}/social-reset', [SocialQueueController::class, 'resetSocialReady'])->name('social.reset')->whereNumber('booking');
    Route::post('bookings/{booking}/social', [BookingController::class, 'updateSocial'])->name('bookings.social')->whereNumber('booking');
    Route::get('admin/gebruikers/nieuw', [AdminController::class, 'createUser'])->name('admin.users.create');
    Route::post('admin/gebruikers', [AdminController::class, 'storeUser'])->name('admin.users.store');
    Route::get('admin/gebruikers/{user}/bewerken', [AdminController::class, 'editUser'])->name('admin.users.edit');
    Route::put('admin/gebruikers/{user}', [AdminController::class, 'updateUser'])->name('admin.users.update');
    // Booths (eigen photobooth-software: koppelen, updatekanaal, functies, status)
    Route::get('admin/booths', [\App\Http\Controllers\BoothController::class, 'index'])->name('booths.index');
    Route::post('admin/booths', [\App\Http\Controllers\BoothController::class, 'store'])->name('booths.store');
    Route::put('admin/booths/{booth}', [\App\Http\Controllers\BoothController::class, 'update'])->name('booths.update')->whereNumber('booth');
    Route::post('admin/booths/{booth}/intrekken', [\App\Http\Controllers\BoothController::class, 'revoke'])->name('booths.revoke')->whereNumber('booth');
    Route::post('admin/booth-standaard', [\App\Http\Controllers\BoothSettingsController::class, 'updateAccount'])->name('booths.defaults');
    Route::post('admin/booth-versies/{release}/kanaal', [\App\Http\Controllers\BoothController::class, 'releaseChannel'])->name('booths.release-channel');
    Route::get('admin/instellingen', [AdminController::class, 'settings'])->name('admin.settings');
    Route::put('admin/instellingen/{account}', [AdminController::class, 'updateSettings'])->name('admin.settings.update');
});

/*
|--------------------------------------------------------------------------
| Takenapp — todo.flitsmoment.nl
|--------------------------------------------------------------------------
|
| Zelfde codebase, eigen adres. Staat TODO_DOMAIN in .env, dan draait de app
| in de root van dat domein. Staat het er niet (lokaal), dan hangt hij onder
| /todo op het CRM-domein, zodat je 'm kunt testen zonder extra vhost.
|
| De CRM-routes hierboven zitten niet in deze groep en zijn dus niet
| bereikbaar op het takendomein.
|
*/
$todoRoutes = function () {
    Route::get('/',              [TodoController::class, 'vandaag'])->name('vandaag');
    Route::get('binnenkort',     [TodoController::class, 'binnenkort'])->name('binnenkort');
    Route::get('kopen',          [TodoController::class, 'kopen'])->name('kopen');
    Route::get('leren',          [TodoController::class, 'leren'])->name('leren');
    Route::get('crm',            [TodoController::class, 'crm'])->name('crm');
    Route::get('klaar',          [TodoController::class, 'klaar'])->name('klaar');
    Route::get('zoeken',         [TodoController::class, 'zoeken'])->name('zoeken');
    Route::get('lijst/{taskList}', [TodoController::class, 'lijst'])->name('lijst');

    Route::get('manifest.webmanifest', function () {
        return response()->json([
            'name'             => 'Taken — Flitsmoment',
            'short_name'       => 'Taken',
            'start_url'        => '/',
            'scope'            => '/',
            'display'          => 'standalone',
            'background_color' => '#fdfdfc',
            'theme_color'      => '#fdfdfc',
            'icons'            => [
                ['src' => '/favicon-app.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ],
        ]);
    })->name('manifest');

    Route::get('opvolgen',       [TodoController::class, 'opvolgen'])->name('opvolgen');
    Route::post('leads/{lead}/notitie', [TodoController::class, 'leadNotitie'])->name('leads.notitie');
    Route::post('leads/{lead}/contact', [TodoController::class, 'leadContact'])->name('leads.contact');
    Route::patch('leads/{lead}/datum',  [TodoController::class, 'leadDatum'])->name('leads.datum');

    Route::post('lijsten',              [TodoController::class, 'lijstOpslaan'])->name('lijsten.store');
    Route::patch('lijsten/{taskList}',  [TodoController::class, 'lijstBijwerken'])->name('lijsten.update');
    Route::delete('lijsten/{taskList}', [TodoController::class, 'lijstVerwijderen'])->name('lijsten.destroy');

    Route::get('instellingen',   [TodoController::class, 'instellingen'])->name('instellingen');
    Route::post('instellingen',  [TodoController::class, 'instellingenOpslaan'])->name('instellingen.opslaan');

    Route::post('items',                 [TodoController::class, 'store'])->name('items.store');
    Route::post('items/reorder',         [TodoController::class, 'reorder'])->name('items.reorder');
    Route::patch('items/{task}',         [TodoController::class, 'update'])->name('items.update');
    Route::delete('items/{task}',        [TodoController::class, 'destroy'])->name('items.destroy');
    Route::post('items/{task}/toggle',   [TodoController::class, 'toggle'])->name('items.toggle');
    Route::post('items/{task}/flag',     [TodoController::class, 'flag'])->name('items.flag');
    Route::post('items/{task}/snooze',   [TodoController::class, 'snooze'])->name('items.snooze');
    Route::post('items/{task}/plan',     [TodoController::class, 'plan'])->name('items.plan');
};

if ($todoDomain = config('todo.domain')) {
    Route::domain($todoDomain)->middleware('auth')->name('todo.')->group($todoRoutes);
} else {
    Route::prefix('todo')->middleware('auth')->name('todo.')->group($todoRoutes);
}
