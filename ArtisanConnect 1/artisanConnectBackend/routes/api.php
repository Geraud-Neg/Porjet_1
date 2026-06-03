<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MessageController;

use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\NanonetsWebhookController;
use App\Http\Controllers\Api\KycSubmissionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard/stats', [App\Http\Controllers\Api\DashboardController::class, 'stats']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile/update', [ProfileController::class, 'update']);
    Route::get('/roles/me', [RoleController::class, 'me']);
    Route::post('/roles/switch', [RoleController::class, 'switch']);
    Route::post('/roles/enable-client', [RoleController::class, 'enableClient']);
    Route::post('/roles/enable-artisan', [RoleController::class, 'enableArtisan']);
});

// Reservations & Messagerie
Route::middleware('auth:sanctum')->group(function () {
    // Authentification pour le chat (Pusher)
    Broadcast::routes(['middleware' => ['auth:sanctum']]);

    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/reservations/{id}', [ReservationController::class, 'show']);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::patch('/reservations/{id}/status', [ReservationController::class, 'updateStatus']);
    Route::post('/reservations/{id}/mark-read', function (Request $request, $id) {
        $userId = $request->user()->id;
        \App\Models\Message::where('reservation_id', $id)
            ->where('destinataire_id', $userId)
            ->where('lu', false)
            ->update(['lu' => true]);
        return response()->json(['success' => true]);
    });
    
    // Messagerie liée à la réservation
    Route::get('/reservations/{reservation_id}/messages', [App\Http\Controllers\Api\MessageController::class, 'index']);
    Route::post('/messages', [App\Http\Controllers\Api\MessageController::class, 'store']);
    Route::get('/messages/unread-count', function (Request $request) {
    $userId = $request->user()->id;
    $count = \App\Models\Message::where('destinataire_id', $userId)
                ->where('lu', false)
                ->count();
    return response()->json(['count' => $count]);
});
});

// Contrats & Négociation
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/contracts', [ContractController::class, 'index']);
    Route::post('/contracts', [ContractController::class, 'store']);
    Route::post('/contracts/{id}/accept', [ContractController::class, 'accept']);
    Route::post('/contracts/{id}/reject', [ContractController::class, 'reject']);
    Route::post('/contracts/{id}/counter-propose', [ContractController::class, 'counterPropose']);
    Route::post('/contracts/{id}/finish', [ContractController::class, 'markAsFinished']);
    Route::post('/contracts/{id}/release-partial', [ContractController::class, 'releasePartialFunds']);
    Route::post('/contracts/{id}/start', [ContractController::class, 'startWork']);
    Route::post('/contracts/{id}/complete', [ContractController::class, 'completeWork']);
    Route::post('/contracts/{id}/dispute', [ContractController::class, 'reportDispute']);
    Route::get('/disputes/{ticketId}/proofs/{index}', [ContractController::class, 'serveDisputeProof']);
    
    // Avis
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::get('/artisans/{artisan_id}/reviews', [ReviewController::class, 'artisanReviews']);
});

// Paiements (FedaPay)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/payments/init', [App\Http\Controllers\Api\PaymentController::class, 'initPayment']);
    
    // Push Notifications
    Route::post('/push-subscribe', [App\Http\Controllers\Api\PushSubscriptionController::class, 'subscribe']);
    Route::post('/push-unsubscribe', [App\Http\Controllers\Api\PushSubscriptionController::class, 'unsubscribe']);
});
Route::get('/payments/callback', [App\Http\Controllers\Api\PaymentController::class, 'callback'])->name('payment.callback');

// Auth Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-otp', [AuthController::class, 'verifyOTP']);
Route::post('/resend-otp', [AuthController::class, 'resendOTP']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Password Reset Routes
Route::post('/password/email', [App\Http\Controllers\Api\PasswordResetController::class, 'sendResetLink']);
Route::post('/password/reset', [App\Http\Controllers\Api\PasswordResetController::class, 'reset']);

// OCR webhook (Nanonets / Docsumo-style async callbacks)
Route::post('/webhooks/nanonets', [NanonetsWebhookController::class, 'handle']);

// Exemples d'utilisation du middleware de rôle (pour Phase 3)
Route::middleware(['auth:sanctum', 'role:client'])->group(function () {
    // Routes spécifiques au client (ex: payer, valider fin de travaux)
});

Route::middleware(['auth:sanctum', 'role:artisan'])->group(function () {
    // Routes spécifiques à l'artisan (ex: retirer fonds, valider début travaux)
    Route::get('/kyc/status', [KycSubmissionController::class, 'status']);
    Route::post('/kyc/identity', [KycSubmissionController::class, 'submitIdentity']);
    Route::post('/kyc/diploma', [KycSubmissionController::class, 'submitDiploma']);
    Route::post('/kyc/portfolio', [KycSubmissionController::class, 'submitPortfolio']);
    
    // Retraits
    Route::post('/withdraw', [App\Http\Controllers\Api\PaymentController::class, 'withdraw']);
    Route::get('/withdraw/history', [App\Http\Controllers\Api\PaymentController::class, 'withdrawHistory']);
});

// Routes pour consulter les fichiers KYC (artisan ou admin autorisé)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/kyc/files/{docId}/serve', [KycSubmissionController::class, 'serveFile'])->name('kyc.file.serve');
    Route::get('/kyc/files/{docId}/preview', [KycSubmissionController::class, 'getFilePreview'])->name('kyc.file.preview');
});

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    // Stats globales
    Route::get('/stats', [AdminController::class, 'stats']);

    // KYC
    Route::get('/kyc', [AdminController::class, 'kycList']);
    Route::post('/kyc/{artisanId}/decision', [AdminController::class, 'kycDecision']);
    Route::post('/kyc/{artisanId}/documents/{docId}/decision', [AdminController::class, 'kycDocumentDecision']);

    // Litiges
    Route::get('/disputes', [AdminController::class, 'disputeList']);
    Route::get('/disputes/{id}', [AdminController::class, 'disputeDetail']);
    Route::post('/disputes/{id}/resolve', [AdminController::class, 'disputeResolve']);

    // Commissions
    Route::get('/commissions', [AdminController::class, 'commissionsList']);

    // Utilisateurs
    Route::get('/users', [AdminController::class, 'usersList']);

    // Retraits
    Route::get('/withdrawals', [AdminController::class, 'withdrawalsList']);

    // Nouveaux : Contrats & Stats Artisans
    Route::get('/contracts', [AdminController::class, 'contractsList']);
    Route::get('/artisans-stats', [AdminController::class, 'artisansStatsList']);
});

// Artisan Routes
Route::get('/artisans/{id}', [App\Http\Controllers\Api\ArtisanController::class, 'show']);
Route::get('/artisans', [App\Http\Controllers\Api\ArtisanController::class, 'index']);
Route::middleware('auth:sanctum')->group(function () {
// Récupérer les notifications (requête directe DB pour éviter les problèmes de relation Eloquent)
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/notifications', function (Request $request) {
        $userId = $request->user()->id;
        $rows = \Illuminate\Support\Facades\DB::table('notifications')
            ->where('notifiable_id', $userId)
            ->where('notifiable_type', 'App\\Models\\User')
            ->latest('created_at')
            ->take(20)
            ->get()
            ->map(fn($n) => array_merge(
                json_decode($n->data, true) ?? [],
                ['id' => $n->id, 'read_at' => $n->read_at, 'created_at' => $n->created_at]
            ));
        return response()->json(['success' => true, 'notifications' => $rows]);
    });

    Route::post('/notifications/read-all', function (Request $request) {
        \Illuminate\Support\Facades\DB::table('notifications')
            ->where('notifiable_id', $request->user()->id)
            ->where('notifiable_type', 'App\\Models\\User')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        return response()->json(['success' => true]);
    });

    Route::get('/notifications/unread-count', function (Request $request) {
        $count = \Illuminate\Support\Facades\DB::table('notifications')
            ->where('notifiable_id', $request->user()->id)
            ->where('notifiable_type', 'App\\Models\\User')
            ->whereNull('read_at')
            ->count();
        return response()->json(['count' => $count]);
    });

    Route::post('/notifications/mark-read-by-reservation', function (Request $request) {
        $reservationId = (int) $request->reservation_id;
        \Illuminate\Support\Facades\DB::table('notifications')
            ->where('notifiable_id', $request->user()->id)
            ->where('notifiable_type', 'App\\Models\\User')
            ->whereNull('read_at')
            ->whereRaw("JSON_EXTRACT(data, '$.reservation_id') = ?", [$reservationId])
            ->update(['read_at' => now()]);
        return response()->json(['success' => true]);
    });

});
});
