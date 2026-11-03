<?php

// New in the Laravel port. Feature F5 (docs/proposed-lessons.md §3) -- the
// password-reset-by-email flow a real bank must have, built as the host for
// two deliberate lessons:
//
//   [VULN-93: Host-header injection -> reset-link poisoning] Intentional.
//   [VULN-28: Predictable reset token] Intentional.
//
// The table is deliberately minimal and permissive:
//
//   * no `expires_at`     -- tokens never expire
//   * no `used_at` flag   -- tokens are reusable
//   * token is uniqid()   -- derived from the clock, so it is guessable
//
// Each of those omissions is part of VULN-28. The reset URL that gets mailed
// to the victim is built from the request Host header in
// PasswordResetController::forgot(), which is VULN-93 and the reason this
// table exists at all. Do not add an expiry, a single-use flag, or a random
// token here without reading docs/vulnerabilities.md first.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_resets', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->string('token');
            // The poisoned URL exactly as it was mailed, kept so the lab can
            // show what link the victim received without reading the mail log.
            $table->string('reset_url')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_resets');
    }
};
