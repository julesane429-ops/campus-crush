<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SwipeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

// ── Public ──
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/install', fn() => view('install'))->name('install');
Route::get('/terms', fn() => view('legal.terms'))->name('legal.terms');
Route::get('/privacy', fn() => view('legal.privacy'))->name('legal.privacy');
Route::get('/safety', fn() => view('legal.safety'))->name('legal.safety');
Route::get('/dashboard', [HomeController::class, 'index'])->middleware('auth')->name('dashboard');
// Profil public partageable
Route::get('/u/{slug}', function (string $slug) {
    $user = \App\Models\User::where('slug', $slug)->with('profile.universityModel')->firstOrFail();
    $profile = $user->profile;
    if (!$profile) abort(404);
    $matchesCount = \App\Models\Matche::forUser($user->id)->count();
    $likesCount = \App\Models\Like::where('liked_user_id', $user->id)->count();
    return view('public-profile', compact('user', 'profile', 'matchesCount', 'likesCount'));
})->name('public.profile');

// ── Auth ──
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email')->middleware('throttle:password-reset');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store')->middleware('throttle:password-reset');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ── Double authentification ──
// Le challenge est hors du groupe 'auth' : à ce stade l'utilisateur est
// justement déconnecté, seul un identifiant en session atteste du 1er facteur.
Route::middleware('guest')->group(function () {
    Route::get('/two-factor', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor', [TwoFactorController::class, 'verify'])
        ->name('two-factor.verify')
        ->middleware('throttle:auth');
});

// Configuration : réservée aux admins déjà connectés.
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/settings/two-factor', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/settings/two-factor', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/settings/two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
});

// ── Webhook PayDunya (pas de middleware auth, appelé par PayDunya) ──
Route::post('/webhook/paydunya', [SubscriptionController::class, 'webhook'])->name('webhook.paydunya')->middleware('throttle:webhook');

// ── Routes auth (sans abonnement requis) ──
Route::middleware('auth')->group(function () {
    Route::get('/verify-email', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store']);
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Profil
    Route::get('/profile/create', [ProfileController::class, 'create'])->name('profile.create');
    Route::post('/profile/store', [ProfileController::class, 'store'])->name('profile.store');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.index');
    Route::get('/me', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Abonnement
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/pay', [SubscriptionController::class, 'pay'])->name('subscription.pay');
    Route::get('/subscription/success', [SubscriptionController::class, 'success'])->name('subscription.success');
    Route::get('/subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');

    // Settings
    Route::get('/settings', fn() => view('settings.index'))->name('settings');
    Route::get('/settings/notifications', fn() => view('settings.notifications'))->name('settings.notifications');
    Route::get('/settings/privacy', fn() => view('settings.privacy'))->name('settings.privacy');

    // RGPD — droit d'accès et de portabilité (art. 15 & 20).
    // Throttlé : l'export lit toute l'activité du compte, ce n'est pas une
    // requête qu'on veut voir marteler.
    Route::get('/settings/data-export', [\App\Http\Controllers\PrivacyController::class, 'download'])
        ->name('settings.data-export')
        ->middleware('throttle:3,10');

    // Notifications API
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);

    Route::post('/push/subscribe', [App\Http\Controllers\PushController::class, 'subscribe']);
    Route::post('/push/unsubscribe', [App\Http\Controllers\PushController::class, 'unsubscribe']);

    Route::get('/user/{id}/status', function (int $id) {
        $user = \App\Models\User::with('profile')->find($id);
        if (!$user || !$user->profile) return response()->json(['online' => false]);
        $lastSeen = $user->profile->last_seen_at;
        $online = $lastSeen && now()->diffInMinutes($lastSeen) < 2;
        return response()->json([
            'online' => $online,
            'last_seen' => $lastSeen?->diffForHumans(),
        ]);
    })->name('user.status');

    // Avis
    Route::post('/review', [App\Http\Controllers\ReviewController::class, 'store'])->name('review.store');
    Route::delete('/review', [App\Http\Controllers\ReviewController::class, 'destroy'])->name('review.destroy');

    // Vérification paiement Softpay (polling)
    Route::get('/payment/check/{token}', function (string $token) {
        $paydunya = app(\App\Services\PayDunyaService::class);
        $result = $paydunya->checkPaymentStatus($token);

        if ($result['success'] && $result['status'] === 'completed') {
            $payment = \App\Models\Payment::where('transaction_id', $token)->first();
            if ($payment && $payment->status !== 'completed') {
                $payment->update(['status' => 'completed']);
                $userId = $payment->user_id;
                $notes = $payment->notes ?? '';

                if (str_contains($notes, 'ai_chat')) {
                    \App\Models\User::find($userId)?->update(['ai_chat_unlocked' => true, 'ai_chat_unlocked_at' => now()]);
                } elseif (str_contains($notes, 'boost')) {
                    $profile = \App\Models\Profile::where('user_id', $userId)->first();
                    if ($profile) {
                        $from = ($profile->boosted_until && $profile->boosted_until->isFuture()) ? $profile->boosted_until : now();
                        $profile->update(['boosted_until' => $from->addHours(24)]);
                    }
                } else {
                    $sub = \App\Models\Subscription::where('user_id', $userId)->latest()->first();
                    $sub?->activate($payment->payment_method, $token);
                }
            }
            return response()->json(['status' => 'completed']);
        }
        return response()->json(['status' => $result['status'] ?? 'pending']);
    })->name('payment.check');
});

// ── Routes avec abonnement requis ──
Route::middleware(['auth', 'subscription'])->group(function () {

    // Swipe
    Route::get('/swipe', [SwipeController::class, 'index'])->name('swipe');
    Route::post('/like/{id}',        [SwipeController::class, 'like'])->where('id', '[0-9]+')->middleware('throttle:60,1');
    Route::post('/pass/{id}',        [SwipeController::class, 'pass'])->where('id', '[0-9]+')->middleware('throttle:60,1');
    Route::delete('/swipe/undo/{id}',[SwipeController::class, 'undo'])->where('id', '[0-9]+')->name('swipe.undo');
    Route::get('/load-profiles', [SwipeController::class, 'loadMoreProfiles']);
    Route::get('/nav-counts', [SwipeController::class, 'navCounts']);

    // Matchs
    Route::get('/matches', [MatchController::class, 'index'])->name('matches');
    Route::get('/match/{id}', [MatchController::class, 'show'])->name('match.show')->where('id', '[0-9]+');

    // Messages
    Route::get('/messages/{match}', [MessageController::class, 'show'])->name('messages.chat')->where('match', '[0-9]+');
    Route::post('/messages/{match}', [MessageController::class, 'send'])->name('messages.send')->where('match', '[0-9]+')->middleware('throttle:30,1');
    Route::get('/messages/{match}/more', [MessageController::class, 'loadMore'])->name('messages.more')->where('match', '[0-9]+');
    Route::post('/messages/{match}/block', [MessageController::class, 'block'])->name('messages.block');
    Route::post('/messages/{match}/report', [MessageController::class, 'report'])->name('messages.report');
    Route::delete('/messages/{match}/delete', [MessageController::class, 'delete'])->name('messages.delete');
    Route::post('/typing/{match}', [MessageController::class, 'typing'])->where('match', '[0-9]+');

    // Qui t'a liké
    Route::get('/likes', [App\Http\Controllers\LikeController::class, 'whoLikedMe'])->name('likes.index');

    // Boost de profil
    Route::get('/boost', [App\Http\Controllers\BoostController::class, 'index'])->name('boost.index');
    Route::post('/boost/pay', [App\Http\Controllers\BoostController::class, 'pay'])->name('boost.pay');
    Route::get('/boost/success', [App\Http\Controllers\BoostController::class, 'success'])->name('boost.success');

    Route::get('/referral', [App\Http\Controllers\ReferralController::class, 'index'])->name('referral.index');

    // Crush anonyme
    Route::get('/crush', [App\Http\Controllers\AnonymousCrushController::class, 'index'])->name('crush.index');
    Route::post('/crush/send', [App\Http\Controllers\AnonymousCrushController::class, 'send'])->name('crush.send')->middleware('throttle:10,1');
    Route::post('/crush/{id}/reveal', [App\Http\Controllers\AnonymousCrushController::class, 'reveal'])->name('crush.reveal');

    // IA Campus Crush
    Route::get('/ai', [App\Http\Controllers\AiChatController::class, 'index'])->name('ai.index');
    Route::get('/ai/unlock', [App\Http\Controllers\AiChatController::class, 'unlock'])->name('ai.unlock');
    Route::post('/ai/pay', [App\Http\Controllers\AiChatController::class, 'pay'])->name('ai.pay');
    Route::get('/ai/pay/success', [App\Http\Controllers\AiChatController::class, 'paySuccess'])->name('ai.pay.success');
    Route::get('/ai/chat/{botType}', [App\Http\Controllers\AiChatController::class, 'session'])->name('ai.session');
    Route::post('/ai/chat/{sessionId}/send', [App\Http\Controllers\AiChatController::class, 'send'])->name('ai.send');
    Route::post('/ai/chat/{sessionId}/reset', [App\Http\Controllers\AiChatController::class, 'reset'])->name('ai.reset');
});

// ── Panel Admin ──
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users/{id}/ban', [AdminController::class, 'banUser'])->name('users.ban');
    Route::post('/users/{id}/unban', [AdminController::class, 'unbanUser'])->name('users.unban');
    Route::delete('/users/{id}', [AdminController::class, 'deleteUser'])->name('users.delete');
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::post('/reports/{id}/resolve', [AdminController::class, 'resolveReport'])->name('reports.resolve');
    Route::get('/payments', [AdminController::class, 'payments'])->name('payments');
    Route::get('/analytics', [AdminController::class, 'analytics'])->name('analytics');

    Route::get('/reviews', [AdminController::class, 'reviews'])->name('reviews');
    Route::post('/reviews/{id}/approve', [AdminController::class, 'approveReview'])->name('reviews.approve');
    Route::post('/reviews/{id}/reject', [AdminController::class, 'rejectReview'])->name('reviews.reject');
    Route::post('/reviews/{id}/feature', [AdminController::class, 'featureReview'])->name('reviews.feature');
    Route::delete('/reviews/{id}', [AdminController::class, 'deleteReview'])->name('reviews.delete');
});
