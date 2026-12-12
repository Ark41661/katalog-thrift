<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\UgcController;
use App\Http\Controllers\VipSubscriberController;
use App\Http\Controllers\OutfitShareController;
use App\Http\Controllers\AdminOutfitController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminPartnerController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminArticleController;
use App\Http\Controllers\AdminUgcController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\AdminBadgeController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\PublicPartnerController;
use App\Http\Controllers\Member\OutfitSaveController;
use App\Http\Controllers\Member\MemberAuthController;
use App\Http\Controllers\Member\ReviewController;
use App\Http\Controllers\Member\WishlistController;
use App\Http\Controllers\Member\ReportController;
use App\Http\Controllers\Member\FollowerController;
use App\Http\Controllers\Member\QuestionController;
use App\Http\Controllers\Member\NotificationController as MemberNotificationController;
use App\Http\Controllers\Member\AddressController;
use App\Http\Controllers\Member\ProfileController;
use App\Http\Controllers\Member\CartController;
use App\Http\Controllers\Member\CheckoutController;
use App\Http\Controllers\Member\OrderController;
use App\Http\Controllers\Partner\PartnerOutfitController;
use App\Http\Controllers\Partner\PartnerAuthController;
use App\Http\Controllers\Partner\PartnerDashboardController;
use App\Http\Controllers\Partner\PartnerProductController;
use App\Http\Controllers\Partner\PartnerProfileController;
use App\Http\Controllers\Partner\PartnerAnalyticsController;
use App\Http\Controllers\Partner\PartnerBulkController;
use App\Http\Controllers\Partner\PartnerQuestionController;
use App\Http\Controllers\WebReportController;
use App\Http\Controllers\Admin\AdminWebReportController;
use App\Http\Controllers\Admin\AdminTreasuryController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// ─── PUBLIC ROUTES ────────────────────────────────────────────────────────────
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/lookbook', [CatalogController::class, 'lookbook'])->name('catalog.lookbook');
Route::get('/tentang', [CatalogController::class, 'about'])->name('catalog.about');
Route::get('/produk/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/produk/{slug}/wa-click', [CatalogController::class, 'trackWaClick'])->name('catalog.wa-click');
Route::get('/outfit/s/{token}', [OutfitShareController::class, 'show'])->name('outfit.share');

// ─── SEARCH ────────────────────────────────────────────────────────────────────
Route::get('/cari', [SearchController::class, 'index'])->name('search.index');
Route::get('/cari/ajax', [SearchController::class, 'ajax'])->name('search.ajax');

// ─── AI ASSISTANT (TAHAP 1: STYLIST & FIT ADVISOR) ───────────────────────────
Route::post('/ai/stylist', [\App\Http\Controllers\AiAssistantController::class, 'stylist'])
    ->middleware('throttle:20,1')
    ->name('ai.stylist');
Route::post('/ai/visual-search', [\App\Http\Controllers\AiAssistantController::class, 'visualSearch'])
    ->middleware('throttle:20,1')
    ->name('ai.visual-search');
Route::post('/toko/{slug}/ai-review-summary', [\App\Http\Controllers\AiAssistantController::class, 'partnerReviewSummary'])
    ->middleware('throttle:20,1')
    ->name('ai.partner-reviews');
Route::post('/produk/{slug}/ai-fit', [\App\Http\Controllers\AiAssistantController::class, 'fitAdvisor'])
    ->middleware('throttle:30,1')
    ->name('ai.fit-advisor');
Route::post('/ai/asisten', [\App\Http\Controllers\AiAssistantController::class, 'faqAssistant'])
    ->middleware('throttle:30,1')
    ->name('ai.assistant');

// ─── EDITORIAL / BLOG ─────────────────────────────────────────────────────────
Route::get('/editorial', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/editorial/{slug}', [ArticleController::class, 'show'])->name('articles.show');

// ─── KOMUNITAS & UGC ──────────────────────────────────────────────────────────
Route::get('/komunitas', [CommunityController::class, 'index'])->name('community.index');
Route::post('/komunitas/kirim-foto', [UgcController::class, 'submit'])->name('ugc.submit');

// ─── WEB REPORT ───────────────────────────────────────────────────────────────
Route::get('/laporan-web', [WebReportController::class, 'create'])->name('web-report.create');
Route::post('/laporan-web', [WebReportController::class, 'store'])->name('web-report.store');

// ─── VIP MEMBERSHIP ───────────────────────────────────────────────────────────
Route::post('/vip/subscribe', [VipSubscriberController::class, 'subscribe'])->name('vip.subscribe');
Route::get('/vip/unsubscribe/{token}', [VipSubscriberController::class, 'unsubscribe'])->name('vip.unsubscribe');

// ─── PUBLIC PARTNER PAGES ─────────────────────────────────────────────────────
Route::get('/toko', [PublicPartnerController::class, 'index'])->name('partners.index');
Route::get('/toko/{slug}', [PublicPartnerController::class, 'show'])->name('partners.show');
Route::get('/daftar-mitra', [PublicPartnerController::class, 'registerForm'])->name('partner.register');
Route::post('/daftar-mitra', [PublicPartnerController::class, 'register'])->name('partner.register.submit');
Route::get('/daftar-mitra/sukses', [PublicPartnerController::class, 'registerSuccess'])->name('partner.register.success');

// ─── MEMBER AUTH ──────────────────────────────────────────────────────────────
Route::get('/login', [MemberAuthController::class, 'showLogin'])->name('member.login');
Route::post('/login', [MemberAuthController::class, 'login'])->name('member.login.submit');
Route::get('/register', [MemberAuthController::class, 'showRegister'])->name('member.register');
Route::post('/register', [MemberAuthController::class, 'register'])->name('member.register.submit');
Route::post('/logout', [MemberAuthController::class, 'logout'])->name('member.logout');

// ─── FORGOT PASSWORD ──────────────────────────────────────────────────────────
Route::get('/lupa-password', [MemberAuthController::class, 'showForgotPassword'])->name('member.forgot');
Route::post('/lupa-password', [MemberAuthController::class, 'sendResetLink'])->name('member.forgot.submit');
Route::get('/reset-password/{token}', [MemberAuthController::class, 'showResetForm'])->name('member.reset');
Route::post('/reset-password', [MemberAuthController::class, 'resetPassword'])->name('member.reset.submit');

// ─── GOOGLE OAUTH ─────────────────────────────────────────────────────────────
Route::get('/auth/google/redirect', [MemberAuthController::class, 'redirectToGoogle'])->name('google.redirect');
Route::get('/auth/google/callback', [MemberAuthController::class, 'handleGoogleCallback'])->name('google.callback');

// ─── MEMBER ACTIONS (login required) ──────────────────────────────────────────
Route::middleware('member.auth')->group(function () {
    Route::post('/produk/{slug}/review', [ReviewController::class, 'store'])->name('review.store');
    Route::delete('/produk/{slug}/review', [ReviewController::class, 'destroy'])->name('review.destroy');
    Route::post('/produk/{slug}/report', [ReportController::class, 'store'])->name('report.store');
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{slug}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::get('/saved-outfits', [OutfitSaveController::class, 'index'])->name('outfit.saved');
    Route::post('/outfit/{outfit}/save', [OutfitSaveController::class, 'toggle'])->name('outfit.save.toggle');

    // Follow
    Route::post('/mitra/{partner}/follow', [FollowerController::class, 'toggle'])->name('partner.follow');
    Route::get('/following', [FollowerController::class, 'following'])->name('member.following');

    // Q&A
    Route::post('/produk/{slug}/question', [QuestionController::class, 'store'])->name('question.store');

    // Notifications
    Route::get('/notifikasi', [MemberNotificationController::class, 'index'])->name('member.notifications');
    Route::post('/notifikasi/{id}/read', [MemberNotificationController::class, 'markRead'])->name('member.notification.read');
    Route::post('/notifikasi/read-all', [MemberNotificationController::class, 'markAllRead'])->name('member.notifications.read-all');

    // Profile & Address Book
    Route::get('/profil', [ProfileController::class, 'edit'])->name('member.profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('member.profile.update');
    Route::post('/profil/alamat', [AddressController::class, 'store'])->name('member.addresses.store');
    Route::put('/profil/alamat/{address}', [AddressController::class, 'update'])->name('member.addresses.update');
    Route::delete('/profil/alamat/{address}', [AddressController::class, 'destroy'])->name('member.addresses.destroy');
    Route::put('/profil/alamat/{address}/default', [AddressController::class, 'setDefault'])->name('member.addresses.default');

    // Badges (merged into Profile -> Misi & Badges tab)
    Route::get('/badges', fn() => redirect()->route('member.profile', ['tab' => 'quests']))->name('member.badges');

    // Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/{slug}', [CartController::class, 'store'])->name('cart.store');
    Route::put('/cart/{cart}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cart}', [CartController::class, 'destroy'])->name('cart.destroy');

    // Checkout
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->name('checkout.quote');
    Route::post('/checkout/apply-voucher', [CheckoutController::class, 'applyVoucher'])->name('checkout.apply-voucher');
    Route::post('/checkout/cek-zona', [CheckoutController::class, 'checkZone'])->name('checkout.check-zone');
    Route::post('/checkout/cari-lokasi', [CheckoutController::class, 'searchLocation'])->name('checkout.search-location');
    Route::post('/checkout/reverse-geocode', [CheckoutController::class, 'reverseGeocode'])->name('checkout.reverse-geocode');
    Route::post('/checkout/cek-ongkir', [CheckoutController::class, 'checkShippingCost'])->name('checkout.check-shipping-cost');

    // Orders
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/payment-proof', [OrderController::class, 'uploadPaymentProof'])->name('orders.payment-proof');
    Route::post('/orders/{order}/pay-midtrans', [\App\Http\Controllers\Payment\MidtransWebhookController::class, 'pay'])->name('orders.pay-midtrans');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/confirm-received', [OrderController::class, 'confirmReceived'])->name('orders.confirm-received');
    Route::post('/orders/{order}/dispute', [OrderController::class, 'storeDispute'])->name('orders.dispute');

    // Review Helpfulness
    Route::post('/review/{review}/helpful', [\App\Http\Controllers\Member\ReviewHelpfulnessController::class, 'toggle'])->name('review.helpful');

    // Chat (Member)
    Route::get('/chat', [\App\Http\Controllers\Member\ChatController::class, 'index'])->name('member.chat.index');
    Route::get('/chat/{conversation}', [\App\Http\Controllers\Member\ChatController::class, 'show'])->name('member.chat.show');
    Route::get('/chat/start/{partner}', [\App\Http\Controllers\Member\ChatController::class, 'start'])->name('member.chat.start');
    Route::post('/chat/{conversation}/send', [\App\Http\Controllers\Member\ChatController::class, 'send'])->name('member.chat.send');
    Route::post('/chat/{conversation}/offer', [\App\Http\Controllers\Member\ChatController::class, 'makeOffer'])->name('member.chat.offer');
    Route::post('/chat/offer/{offer}/checkout', [\App\Http\Controllers\Member\ChatController::class, 'checkoutOffer'])->name('member.chat.offer.checkout');
});

// ─── PARTNER AUTH ─────────────────────────────────────────────────────────────
Route::prefix('mitra')->name('partner.')->group(function () {
    Route::get('/login', [PartnerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PartnerAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [PartnerAuthController::class, 'logout'])->name('logout');

    Route::middleware('partner.auth')->group(function () {
        Route::get('/dashboard', [PartnerDashboardController::class, 'index'])->name('dashboard');

        // Produk
        Route::get('/produk', [PartnerProductController::class, 'index'])->name('products.index');
        Route::get('/produk/tambah', [PartnerProductController::class, 'create'])->name('products.create');
        Route::post('/produk/ai-analyze', [\App\Http\Controllers\AiAssistantController::class, 'analyzePhoto'])
            ->middleware('throttle:20,1')
            ->name('products.ai-analyze');
        Route::post('/produk/{product}/ai-promo', [\App\Http\Controllers\AiAssistantController::class, 'partnerPromoCaption'])
            ->middleware('throttle:25,1')
            ->name('products.ai-promo');
        Route::post('/produk', [PartnerProductController::class, 'store'])->name('products.store');
        Route::get('/produk/{product}/edit', [PartnerProductController::class, 'edit'])->name('products.edit');
        Route::put('/produk/{product}', [PartnerProductController::class, 'update'])->name('products.update');
        Route::delete('/produk/{product}', [PartnerProductController::class, 'destroy'])->name('products.destroy');

        // Bulk Operations
        Route::post('/produk/bulk-update', [PartnerBulkController::class, 'bulkUpdate'])->name('products.bulk-update');
        Route::post('/produk/bulk-delete', [PartnerBulkController::class, 'bulkDelete'])->name('products.bulk-delete');
        Route::post('/produk/export', [PartnerBulkController::class, 'export'])->name('products.export');

        // Variants
        Route::post('/produk/{product}/variants', [PartnerProductController::class, 'saveVariants'])->name('products.variants');
        Route::delete('/produk/{product}/variants/{variant}', [PartnerProductController::class, 'destroyVariant'])->name('products.variants.destroy');

        // Profil toko
        Route::get('/profil', [PartnerProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [PartnerProfileController::class, 'update'])->name('profile.update');

        // Outfit mitra
        Route::get('/outfit', [PartnerOutfitController::class, 'index'])->name('outfits.index');
        Route::get('/outfit/buat', [PartnerOutfitController::class, 'create'])->name('outfits.create');
        Route::post('/outfit', [PartnerOutfitController::class, 'store'])->name('outfits.store');
        Route::delete('/outfit/{outfit}', [PartnerOutfitController::class, 'destroy'])->name('outfits.destroy');

        // Analytics
        Route::get('/analitik', [PartnerAnalyticsController::class, 'index'])->name('analytics');
        Route::get('/analitik/data', [PartnerAnalyticsController::class, 'data'])->name('analytics.data');
        Route::get('/analitik/export-csv', [PartnerAnalyticsController::class, 'exportCsv'])->name('analytics.export-csv');
        Route::post('/analitik/ai-insight', [\App\Http\Controllers\AiAssistantController::class, 'partnerSalesInsights'])
            ->middleware('throttle:20,1')
            ->name('analytics.ai-insight');

        // Pesanan
        Route::get('/pesanan', [\App\Http\Controllers\Partner\PartnerOrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{order}', [\App\Http\Controllers\Partner\PartnerOrderController::class, 'show'])->name('orders.show');
        Route::put('/pesanan/{order}/status', [\App\Http\Controllers\Partner\PartnerOrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::post('/pesanan/{order}/batal', [\App\Http\Controllers\Partner\PartnerOrderController::class, 'cancel'])->name('orders.cancel');

        // Questions from members
        Route::get('/pertanyaan', [PartnerQuestionController::class, 'index'])->name('questions.index');
        Route::put('/pertanyaan/{question}/jawab', [PartnerQuestionController::class, 'answer'])->name('questions.answer');

        // Notifications
        Route::get('/notifikasi', [\App\Http\Controllers\Partner\PartnerNotificationController::class, 'index'])->name('notifications');
        Route::post('/notifikasi/{id}/read', [\App\Http\Controllers\Partner\PartnerNotificationController::class, 'markRead'])->name('notification.read');
        Route::post('/notifikasi/read-all', [\App\Http\Controllers\Partner\PartnerNotificationController::class, 'markAllRead'])->name('notifications.read-all');

        // Chat (Partner)
        Route::get('/chat', [\App\Http\Controllers\Partner\PartnerChatController::class, 'index'])->name('chat.index');
        Route::get('/chat/{conversation}', [\App\Http\Controllers\Partner\PartnerChatController::class, 'show'])->name('chat.show');
        Route::post('/chat/{conversation}/send', [\App\Http\Controllers\Partner\PartnerChatController::class, 'send'])->name('chat.send');
        Route::put('/chat/offer/{offer}/accept', [\App\Http\Controllers\Partner\PartnerChatController::class, 'acceptOffer'])->name('chat.offer.accept');
        Route::put('/chat/offer/{offer}/reject', [\App\Http\Controllers\Partner\PartnerChatController::class, 'rejectOffer'])->name('chat.offer.reject');
        Route::post('/chat/offer/{offer}/ai-advice', [\App\Http\Controllers\AiAssistantController::class, 'offerAdvice'])
            ->middleware('throttle:30,1')
            ->name('chat.offer.ai-advice');

        // Sales Report + Export + Receipt
        Route::get('/laporan-penjualan', [\App\Http\Controllers\Partner\PartnerSalesController::class, 'index'])->name('sales.index');
        Route::get('/laporan-penjualan/export', [\App\Http\Controllers\Partner\PartnerSalesController::class, 'export'])->name('sales.export');
        Route::get('/laporan-penjualan/struk/{order}', [\App\Http\Controllers\Partner\PartnerSalesController::class, 'receipt'])->name('sales.receipt');

        // Payouts
        Route::get('/pencairan-dana', [\App\Http\Controllers\Partner\PartnerPayoutController::class, 'index'])->name('payouts.index');
        Route::get('/pencairan-dana/ajukan', [\App\Http\Controllers\Partner\PartnerPayoutController::class, 'create'])->name('payouts.create');
        Route::post('/pencairan-dana', [\App\Http\Controllers\Partner\PartnerPayoutController::class, 'store'])->name('payouts.store');
        Route::get('/pencairan-dana/{payout}', [\App\Http\Controllers\Partner\PartnerPayoutController::class, 'show'])->name('payouts.show');
    });
});

// ─── ADMIN AREA ───────────────────────────────────────────────────────────────
Route::prefix(config('admin.entry_path'))->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

        // Kelola Mitra
        Route::get('/mitra', [AdminPartnerController::class, 'index'])->name('admin.partners.index');
        Route::put('/mitra/{partner}/approve', [AdminPartnerController::class, 'approve'])->name('admin.partners.approve');
        Route::put('/mitra/{partner}/reject', [AdminPartnerController::class, 'reject'])->name('admin.partners.reject');
        Route::put('/mitra/{partner}/suspend', [AdminPartnerController::class, 'suspend'])->name('admin.partners.suspend');
        Route::put('/mitra/{partner}/verified', [AdminPartnerController::class, 'toggleVerified'])->name('admin.partners.verified');

        // Kelola Produk (semua mitra)
        Route::get('/produk', [AdminProductController::class, 'index'])->name('admin.products.index');
        Route::put('/produk/{product}/suspend', [AdminProductController::class, 'suspend'])->name('admin.products.suspend');
        Route::delete('/produk/{product}', [AdminProductController::class, 'destroy'])->name('admin.products.destroy');

        // Kelola Review
        Route::get('/review', [AdminReviewController::class, 'index'])->name('admin.reviews.index');
        Route::put('/review/{review}/approve', [AdminReviewController::class, 'approve'])->name('admin.reviews.approve');
        Route::put('/review/{review}/hide', [AdminReviewController::class, 'hide'])->name('admin.reviews.hide');
        Route::delete('/review/{review}', [AdminReviewController::class, 'destroy'])->name('admin.reviews.destroy');

        // Kelola Laporan
        Route::get('/laporan', [AdminReportController::class, 'index'])->name('admin.reports.index');
        Route::get('/laporan/{report}', [AdminReportController::class, 'show'])->name('admin.reports.show');
        Route::put('/laporan/{report}/resolve', [AdminReportController::class, 'resolve'])->name('admin.reports.resolve');
        Route::put('/laporan/{report}/ignore', [AdminReportController::class, 'ignore'])->name('admin.reports.ignore');

        // Kelola Outfit Kurasi
        Route::get('/outfit', [AdminOutfitController::class, 'index'])->name('admin.outfits.index');
        Route::get('/outfit/buat', [AdminOutfitController::class, 'create'])->name('admin.outfits.create');
        Route::post('/outfit', [AdminOutfitController::class, 'store'])->name('admin.outfits.store');
        Route::get('/outfit/{outfit}/edit', [AdminOutfitController::class, 'edit'])->name('admin.outfits.edit');
        Route::put('/outfit/{outfit}', [AdminOutfitController::class, 'update'])->name('admin.outfits.update');
        Route::delete('/outfit/{outfit}', [AdminOutfitController::class, 'destroy'])->name('admin.outfits.destroy');
        Route::put('/outfit/{outfit}/toggle', [AdminOutfitController::class, 'toggleActive'])->name('admin.outfits.toggle');

        // Kelola Artikel
        Route::get('/artikel', [AdminArticleController::class, 'index'])->name('admin.articles.index');
        Route::get('/artikel/tambah', [AdminArticleController::class, 'create'])->name('admin.articles.create');
        Route::post('/artikel', [AdminArticleController::class, 'store'])->name('admin.articles.store');
        Route::get('/artikel/{article}/edit', [AdminArticleController::class, 'edit'])->name('admin.articles.edit');
        Route::put('/artikel/{article}', [AdminArticleController::class, 'update'])->name('admin.articles.update');
        Route::delete('/artikel/{article}', [AdminArticleController::class, 'destroy'])->name('admin.articles.destroy');

        // Kelola UGC
        Route::get('/ugc', [AdminUgcController::class, 'index'])->name('admin.ugc.index');
        Route::put('/ugc/{ugcPhoto}/approve', [AdminUgcController::class, 'approve'])->name('admin.ugc.approve');
        Route::put('/ugc/{ugcPhoto}/reject', [AdminUgcController::class, 'reject'])->name('admin.ugc.reject');
        Route::put('/ugc/{ugcPhoto}/featured', [AdminUgcController::class, 'toggleFeatured'])->name('admin.ugc.featured');
        Route::delete('/ugc/{ugcPhoto}', [AdminUgcController::class, 'destroy'])->name('admin.ugc.destroy');
        Route::post('/ugc/{ugc}/ai-check', [\App\Http\Controllers\AiAssistantController::class, 'moderateUgc'])
            ->middleware('throttle:30,1')
            ->name('admin.ugc.ai-check');

        // Notifications
        Route::get('/notifikasi', [AdminNotificationController::class, 'index'])->name('admin.notifications');
        Route::post('/notifikasi/{id}/read', [AdminNotificationController::class, 'markRead'])->name('admin.notification.read');
        Route::post('/notifikasi/read-all', [AdminNotificationController::class, 'markAllRead'])->name('admin.notifications.read-all');

        // Store Settings
        Route::get('/pengaturan', [\App\Http\Controllers\Admin\AdminSettingController::class, 'edit'])->name('admin.settings.edit');
        Route::put('/pengaturan', [\App\Http\Controllers\Admin\AdminSettingController::class, 'update'])->name('admin.settings.update');

        // Voucher Promo
        Route::get('/voucher', [\App\Http\Controllers\Admin\AdminVoucherController::class, 'index'])->name('admin.vouchers.index');
        Route::post('/voucher', [\App\Http\Controllers\Admin\AdminVoucherController::class, 'store'])->name('admin.vouchers.store');
        Route::put('/voucher/{voucher}/toggle', [\App\Http\Controllers\Admin\AdminVoucherController::class, 'toggle'])->name('admin.vouchers.toggle');
        Route::delete('/voucher/{voucher}', [\App\Http\Controllers\Admin\AdminVoucherController::class, 'destroy'])->name('admin.vouchers.destroy');

        // Komplain & Retur (Disputes)
        Route::get('/komplain', [\App\Http\Controllers\Admin\AdminDisputeController::class, 'index'])->name('admin.disputes.index');
        Route::put('/komplain/{dispute}/resolve', [\App\Http\Controllers\Admin\AdminDisputeController::class, 'resolve'])->name('admin.disputes.resolve');
        Route::post('/komplain/{dispute}/ai-triage', [\App\Http\Controllers\AiAssistantController::class, 'triageDispute'])
            ->middleware('throttle:30,1')
            ->name('admin.disputes.ai-triage');

        // Log Aktivitas & Akses
        Route::get('/log-aktivitas', [\App\Http\Controllers\Admin\AdminAccessLogController::class, 'index'])->name('admin.logs.index');

        // Badges Management
        Route::get('/badges', [AdminBadgeController::class, 'index'])->name('admin.badges');
        Route::post('/badges', [AdminBadgeController::class, 'store'])->name('admin.badges.store');
        Route::post('/badges/assign', [AdminBadgeController::class, 'assign'])->name('admin.badges.assign');
        Route::delete('/badges/{badge}', [AdminBadgeController::class, 'destroy'])->name('admin.badges.destroy');

        // Laporan Web
        Route::get('/laporan-web', [AdminWebReportController::class, 'index'])->name('admin.web-reports.index');
        Route::get('/laporan-web/{webReport}', [AdminWebReportController::class, 'show'])->name('admin.web-reports.show');
        Route::put('/laporan-web/{webReport}/resolve', [AdminWebReportController::class, 'resolve'])->name('admin.web-reports.resolve');
        Route::put('/laporan-web/{webReport}/ignore', [AdminWebReportController::class, 'ignore'])->name('admin.web-reports.ignore');

        // Pesanan (semua)
        Route::get('/pesanan', [AdminDashboardController::class, 'orders'])->name('admin.orders.index');
        Route::get('/pesanan/{order}', [AdminDashboardController::class, 'showOrder'])->name('admin.orders.show');
        Route::put('/pesanan/{order}/status', [AdminDashboardController::class, 'updateOrderStatus'])->name('admin.orders.update-status');

        // Pencairan Dana
        Route::get('/treasury', [AdminTreasuryController::class, 'index'])->name('admin.treasury.index');
        Route::get('/pencairan-dana', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'index'])->name('admin.payouts.index');
        Route::get('/pencairan-dana/{payout}', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'show'])->name('admin.payouts.show');
        Route::put('/pencairan-dana/{payout}/setujui', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'approve'])->name('admin.payouts.approve');
        Route::put('/pencairan-dana/{payout}/tolak', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'reject'])
            ->name('admin.payouts.reject');
        Route::put('/pencairan-dana/{payout}/bayar', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'markPaid'])
            ->name('admin.payouts.mark-paid');
        // Laporan Penjualan & Struk
        Route::get('/laporan-penjualan', [\App\Http\Controllers\Admin\SalesReportController::class, 'index'])
            ->name('admin.sales.report');
        Route::get('/laporan-penjualan/export-csv', [\App\Http\Controllers\Admin\SalesReportController::class, 'exportCsv'])
            ->name('admin.sales.export-csv');
        Route::post('/laporan-penjualan/ai-insight', [\App\Http\Controllers\AiAssistantController::class, 'adminSalesInsights'])
            ->middleware('throttle:20,1')
            ->name('admin.sales.ai-insight');
        Route::get('/laporan-penjualan/struk/{order}', [\App\Http\Controllers\Admin\SalesReportController::class, 'pdf'])
            ->name('admin.sales.receipt');

        // System Analytics
        Route::get('/analitik', [AdminDashboardController::class, 'analytics'])->name('admin.analytics');
    });
});

// Payment Webhooks (CSRF-exempt in bootstrap/app.php, SHA-512 verified)
Route::post('/webhooks/midtrans', [\App\Http\Controllers\Payment\MidtransWebhookController::class, 'handle'])->name('webhooks.midtrans');

// SEO Sitemap
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
