<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Contacts\ContactController;
use App\Http\Controllers\Contacts\ContactNoteController;
use App\Http\Controllers\Search\GlobalSearchController;
use App\Http\Controllers\Contacts\ContactImportController;
use App\Http\Controllers\Contacts\ContactOrganizationController;
use App\Http\Controllers\Contacts\ContactStatusController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\ImageUploadController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\WhatsApp\ChatArchiveController;
use App\Http\Controllers\WhatsApp\ChatAvatarController;
use App\Http\Controllers\WhatsApp\ChatBulkController;
use App\Http\Controllers\WhatsApp\ChatInfoController;
use App\Http\Controllers\WhatsApp\ChatLabelController;
use App\Http\Controllers\WhatsApp\ChatPinController;
use App\Http\Controllers\WhatsApp\ChatReadAllController;
use App\Http\Controllers\WhatsApp\ChatStartController;
use App\Http\Controllers\WhatsApp\ChatUnreadController;
use App\Http\Controllers\WhatsApp\DeviceController;
use App\Http\Controllers\WhatsApp\LabelController;
use App\Http\Controllers\WhatsApp\LinkPreviewController;
use App\Http\Controllers\WhatsApp\MessageController;
use App\Http\Controllers\WhatsApp\MessageMediaController;
use App\Http\Controllers\WhatsApp\MessageStarController;
use App\Http\Controllers\WhatsApp\StarredMessageController;
use App\Http\Controllers\WhatsApp\TemplateController;
use App\Http\Controllers\WhatsApp\WebhookController;
use App\Http\Controllers\WhatsApp\WhatsAppController;
use App\Http\Middleware\VerifyGowaSignature;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'create'])->name('home');

Route::get('/login', [LoginController::class, 'create'])->name('login');

Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::get('/register', [RegisterController::class, 'create'])->name('register');

Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('forgot-password');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/app/dashboard', [DashboardController::class, 'index'])->name('app.dashboard');

    Route::get('/app/search', GlobalSearchController::class)->name('app.search');
    Route::get('/app/contacts', [ContactController::class, 'index'])->name('app.contacts');
    Route::get('/app/contacts/import/template', [ContactImportController::class, 'template'])->name('app.contacts.import.template');
    Route::post('/app/contacts/import', [ContactImportController::class, 'store'])->name('app.contacts.import.store');
    Route::post('/app/contacts', [ContactController::class, 'store'])->name('app.contacts.store');
    Route::post('/app/contacts/bulk-delete', [ContactController::class, 'bulkDestroy'])->name('app.contacts.bulk-destroy');
    Route::patch('/app/contacts/{contact}', [ContactController::class, 'update'])->name('app.contacts.update');
    Route::delete('/app/contacts/{contact}', [ContactController::class, 'destroy'])->name('app.contacts.destroy');
    Route::post('/app/contacts/{contact}/notes', [ContactNoteController::class, 'store'])->name('app.contacts.notes.store');
    Route::patch('/app/contacts/{contact}/notes/{note}', [ContactNoteController::class, 'update'])->name('app.contacts.notes.update');
    Route::delete('/app/contacts/{contact}/notes/{note}', [ContactNoteController::class, 'destroy'])->name('app.contacts.notes.destroy');
    Route::post('/app/contacts/statuses', [ContactStatusController::class, 'store'])->name('app.contacts.statuses.store');
    Route::patch('/app/contacts/statuses/{status}', [ContactStatusController::class, 'update'])->name('app.contacts.statuses.update');
    Route::delete('/app/contacts/statuses/{status}', [ContactStatusController::class, 'destroy'])->name('app.contacts.statuses.destroy');
    Route::post('/app/contacts/organizations', [ContactOrganizationController::class, 'store'])->name('app.contacts.organizations.store');
    Route::patch('/app/contacts/organizations/{organization}', [ContactOrganizationController::class, 'update'])->name('app.contacts.organizations.update');
    Route::delete('/app/contacts/organizations/{organization}', [ContactOrganizationController::class, 'destroy'])->name('app.contacts.organizations.destroy');

    Route::get('/app/settings', [SettingsController::class, 'index'])->name('app.settings');

    Route::get('/app/settings/quick-replies', [TemplateController::class, 'index'])->name('app.settings.quick-replies');

    Route::get('/app/settings/appearance', [SettingsController::class, 'appearance'])->name('app.settings.appearance');

    Route::get('/app/settings/notifications', [SettingsController::class, 'notifications'])->name('app.settings.notifications');

    Route::get('/app/settings/profile', [ProfileController::class, 'edit'])->name('app.settings.profile');

    Route::patch('/app/settings/profile', [ProfileController::class, 'update'])->name('app.settings.profile.update');

    Route::get('/app/settings/password', [PasswordController::class, 'edit'])->name('app.settings.password');

    Route::put('/app/settings/password', [PasswordController::class, 'update'])->name('app.settings.password.update');

    Route::post('/app/uploads/image', [ImageUploadController::class, 'store'])->name('app.uploads.image');
    Route::get('/app/whatsapp/devices', [DeviceController::class, 'index'])->name('app.whatsapp.devices.index');

    Route::post('/app/whatsapp/devices', [DeviceController::class, 'store'])->name('app.whatsapp.devices.store');

    Route::patch('/app/whatsapp/devices/{device}', [DeviceController::class, 'update'])->name('app.whatsapp.devices.update');

    Route::delete('/app/whatsapp/devices/{device}', [DeviceController::class, 'destroy'])->name('app.whatsapp.devices.destroy');

    Route::post('/app/whatsapp/devices/{device}/qr', [DeviceController::class, 'qr'])->name('app.whatsapp.devices.qr');

    Route::post('/app/whatsapp/devices/{device}/pair', [DeviceController::class, 'pair'])->name('app.whatsapp.devices.pair');

    Route::get('/app/whatsapp/devices/{device}/status', [DeviceController::class, 'status'])->name('app.whatsapp.devices.status');

    Route::post('/app/whatsapp/devices/{device}/logout', [DeviceController::class, 'logout'])->name('app.whatsapp.devices.logout');

    Route::get('/app/whatsapp/{device}/avatar', ChatAvatarController::class)->name('app.whatsapp.avatar');

    Route::get('/app/templates', [TemplateController::class, 'index'])->name('app.templates');

    Route::post('/app/templates', [TemplateController::class, 'store'])->name('app.templates.store');

    Route::patch('/app/templates/{template}', [TemplateController::class, 'update'])->name('app.templates.update');

    Route::delete('/app/templates/bulk', [TemplateController::class, 'bulkDestroy'])->name('app.templates.bulk-destroy');

    Route::delete('/app/templates/{template}', [TemplateController::class, 'destroy'])->name('app.templates.destroy');

    Route::post('/app/whatsapp/labels', [LabelController::class, 'store'])->name('app.whatsapp.labels.store');

    Route::patch('/app/whatsapp/labels/{label}', [LabelController::class, 'update'])->name('app.whatsapp.labels.update');

    Route::delete('/app/whatsapp/labels/{label}', [LabelController::class, 'destroy'])->name('app.whatsapp.labels.destroy');

    Route::post('/app/whatsapp/{device}/{chat}/unread', ChatUnreadController::class)->name('app.whatsapp.chat.unread');

    Route::put('/app/whatsapp/{device}/{chat}/archive', ChatArchiveController::class)->name('app.whatsapp.chat.archive');

    Route::put('/app/whatsapp/{device}/{chat}/pin', ChatPinController::class)->name('app.whatsapp.chat.pin');

    Route::post('/app/whatsapp/{device}/read-all', ChatReadAllController::class)->name('app.whatsapp.device.read-all');

    Route::post('/app/whatsapp/{device}/chats/bulk', ChatBulkController::class)->name('app.whatsapp.chats.bulk');
    Route::post('/app/whatsapp/{device}/chats', ChatStartController::class)->name('app.whatsapp.chats.start');

    Route::put('/app/whatsapp/{device}/{chat}/labels', [ChatLabelController::class, 'update'])->name('app.whatsapp.chat.labels');

    Route::get('/app/whatsapp/{device}/sync', [WhatsAppController::class, 'deviceSync'])->name('app.whatsapp.device.sync');

    Route::get('/app/whatsapp/{device}/starred', StarredMessageController::class)->name('app.whatsapp.device.starred');

    Route::delete('/app/whatsapp/{device}/starred', [StarredMessageController::class, 'destroy'])->name('app.whatsapp.device.starred.clear');

    Route::get('/app/whatsapp/{device}/{chat}/sync', [WhatsAppController::class, 'sync'])->name('app.whatsapp.sync');

    Route::put('/app/whatsapp/{device}/{chat}/{message}/star', MessageStarController::class)
        ->whereNumber('message')
        ->name('app.whatsapp.messages.star');

    Route::get('/app/whatsapp/{device}/{chat}/info', ChatInfoController::class)->name('app.whatsapp.chat.info');

    Route::get('/app/whatsapp/{device}/{chat}/{message}/media', MessageMediaController::class)
        ->whereNumber('message')
        ->name('app.whatsapp.messages.media');

    Route::post('/app/whatsapp/{device}/{chat}/messages', [MessageController::class, 'store'])->name('app.whatsapp.messages.store');

    Route::get('/app/whatsapp/link-preview', LinkPreviewController::class)
        ->middleware('throttle:60,1')
        ->name('app.whatsapp.link-preview');

    Route::get('/app/whatsapp', [WhatsAppController::class, 'index'])->name('app.whatsapp');

    Route::get('/app/whatsapp/notifications', [WhatsAppController::class, 'notifications'])->name('app.whatsapp.notifications');

    Route::get('/app/whatsapp/{device}', [WhatsAppController::class, 'device'])->name('app.whatsapp.device');

    Route::get('/app/whatsapp/{device}/{chat}', [WhatsAppController::class, 'chat'])->name('app.whatsapp.chat');
});

Route::post('/webhooks/gowa', WebhookController::class)
    ->middleware(VerifyGowaSignature::class)
    ->name('webhooks.gowa');
