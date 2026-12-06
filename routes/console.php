<?php

use App\Enums\Role;
use App\Models\Appointment;
use App\Models\QueueEntry;
use App\Models\User;
use App\Support\ClinicSchedule;
use App\Support\Notify;
use App\Support\Telegram;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/*
 * Make (or promote) a staff or admin account. Sign-up only ever makes patients,
 * so this is how the clinic gets its first admin, including on the live site:
 *
 *   php artisan clinicq:create-admin                 (local database)
 *   php artisan clinicq:create-admin --env=backup    (TiDB, from your laptop)
 *
 * The password is typed hidden and never printed.
 */
Artisan::command('clinicq:create-admin', function () {
    $role = Role::from(select('What kind of account?', [
        Role::Admin->value => 'Admin (everything)',
        Role::Staff->value => 'Staff (the line and bookings)',
    ], default: Role::Admin->value));

    $email = text('Email', required: true, validate: fn ($v) => Validator::make(['email' => $v], ['email' => 'email'])->fails() ? 'Please type a real email address.' : null);
    $existing = User::where('email', $email)->first();

    if ($existing) {
        $existing->forceFill(['role' => $role])->save();
        $this->info("{$existing->name} ({$email}) is now {$role->label()}. Their password did not change.");

        return 0;
    }

    $name = text('Full name', required: true);
    $plain = password('Password (at least 8 characters)', required: true, validate: fn ($v) => strlen($v) < 8 ? 'At least 8 characters, please.' : null);

    $user = new User(['name' => $name, 'email' => $email, 'password' => $plain]);
    $user->forceFill(['role' => $role, 'email_verified_at' => now()])->save();

    $this->info("Created {$role->label()} account for {$name} ({$email}). Log in with that email and password.");

    return 0;
})->purpose('Create a staff or admin account (or promote an existing one)');

/*
 * Demo data for the presentation. Run it on the morning of the demo:
 *
 *   php artisan clinicq:demo-data                    (local database)
 *   php artisan clinicq:demo-data --env=backup       (TiDB, from your laptop)
 *
 * It only ever touches accounts whose email ends in @demo.clinicq.test.
 * Each run deletes the old demo accounts (and their bookings and numbers)
 * and makes them again, so it is safe to run more than once.
 * --clear-line also empties TODAY's line (walk-ins left over from rehearsal).
 */
Artisan::command('clinicq:demo-data {--clear-line : Also empty today\'s line, walk-ins included} {--force : Do not ask first}', function () {
    $domain = '@demo.clinicq.test';
    $password = 'demo-patient';
    $connection = config('database.default');
    $database = config("database.connections.{$connection}.database");

    $this->line("This resets the demo accounts in the <comment>{$database}</comment> database.");
    if ($this->option('clear-line')) {
        $this->line('It also <comment>empties today\'s line</comment>, walk-ins included.');
    }
    if (! $this->option('force') && ! confirm('Go ahead?', default: false)) {
        $this->info('Nothing changed.');

        return 0;
    }

    $today = today();

    DB::transaction(function () use ($domain, $today) {
        $demoIds = User::where('email', 'like', '%'.$domain)->pluck('id');

        // Numbers first: their links to users and bookings would otherwise just be emptied.
        QueueEntry::whereIn('user_id', $demoIds)->delete();
        if ($this->option('clear-line')) {
            QueueEntry::where('queue_date', $today->toDateString())->delete();
        }
        User::whereIn('id', $demoIds)->delete(); // their bookings go with them (cascade)
    });

    $make = function (string $name, string $slug) use ($domain, $password): User {
        $user = new User([
            'name' => $name,
            'email' => $slug.$domain,
            'phone' => '0917'.str_pad((string) (abs(crc32($slug)) % 10000000), 7, '0', STR_PAD_LEFT),
            'password' => $password,
            'privacy_accepted_at' => now(),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save(); // role stays patient

        return $user;
    };

    $book = function (User $user, Carbon $day, string $time, string $reason): void {
        $appointment = new Appointment([
            'starts_at' => Carbon::createFromFormat('!Y-m-d H:i', $day->toDateString().' '.$time),
            'reason' => $reason,
        ]);
        $user->appointments()->save($appointment);
    };

    // ---------- Today: bookings the staff can check in during the demo ----------
    $todayPeople = [
        ['Juan dela Cruz', 'juan', 'Cough and colds for three days'],
        ['Maria Santos', 'maria', 'Blood pressure check'],
        ['Nena Reyes', 'nena', 'Follow-up for diabetes'],
        ['Pedro Garcia', 'pedro', 'Fever since last night'],
        ['Ana Villanueva', 'ana', 'Prenatal check-up'],
    ];
    $made = [];

    if (ClinicSchedule::isOpenOn($today)) {
        $free = ClinicSchedule::freeTimes($today);
        foreach ($todayPeople as $i => [$name, $slug, $reason]) {
            $user = $make($name, $slug);
            if (isset($free[$i])) {
                $book($user, $today, $free[$i], $reason);
                $made[] = [$name, $slug.$domain, 'today '.Carbon::createFromFormat('H:i', $free[$i])->format('g:i A')];
            } else {
                $made[] = [$name, $slug.$domain, 'no booking (today is full)'];
            }
        }
    } else {
        $this->warn('The clinic is closed today, so there are no bookings to check in. Run this again on an open day.');
        foreach ($todayPeople as [$name, $slug]) {
            $make($name, $slug);
            $made[] = [$name, $slug.$domain, 'no booking (closed today)'];
        }
    }

    // ---------- Coming days: make the calendar look used ----------
    // The first bookable day fills up completely (it shows "Full"), the next one about half.
    $filler = ['Rosa Mendoza', 'Carlos Bautista', 'Liza Aquino', 'Ramon Torres', 'Joy Ramos', 'Ben Castillo',
        'Grace Flores', 'Noel Navarro', 'Tess Domingo', 'Mark Pascual', 'Cora Valdez', 'Jun Salazar',
        'Elena Cruz', 'Dante Ocampo', 'Mila Garcia', 'Rey Soriano', 'Luz Manalo', 'Arnel Diaz',
        'Fe Morales', 'Toto Lim', 'Belen Tan', 'Rico Santiago', 'Nora Gomez', 'Jessa Rivera'];
    $reasons = ['Check-up', 'Cough', 'Blood pressure check', 'Follow-up', 'Headache', 'Vaccination', 'Skin rash', 'Stomach ache'];
    $days = ClinicSchedule::bookableDays()->take(2)->values();
    $n = 0;

    foreach ($days as $d => $day) {
        $times = ClinicSchedule::freeTimes($day);
        if ($d === 1) {
            $times = array_values(array_filter($times, fn ($t, $k) => $k % 2 === 0, ARRAY_FILTER_USE_BOTH));
        }
        foreach ($times as $time) {
            if (! isset($filler[$n])) {
                break 2;
            }
            $slug = 'patient'.($n + 1);
            $book($make($filler[$n], $slug), $day, $time, $reasons[$n % count($reasons)]);
            $n++;
        }
    }

    $this->newLine();
    $this->table(['Demo patient', 'Log in with', 'Booking'], $made);
    $this->line("Every demo patient's password is <comment>{$password}</comment>.");
    $this->line("Also made {$n} more patients with bookings on the next open days, so the calendar looks used.");
    $this->info('Demo data is ready.');

    return 0;
})->purpose('Reset the demo patients and bookings (only @demo.clinicq.test accounts)');

/*
 * Set a new password for any account (for example a patient who forgot theirs):
 *
 *   php artisan clinicq:reset-password                 (local database)
 *   php artisan clinicq:reset-password --env=backup    (TiDB, from your laptop)
 *
 * The new password is typed hidden and never printed. It also logs the account
 * out everywhere, so an old session cannot keep using the account.
 */
Artisan::command('clinicq:reset-password', function () {
    $email = text('Email of the account', required: true);
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("No account uses {$email}. Check the spelling.");

        return 1;
    }

    $plain = password('New password (at least 8 characters)', required: true, validate: fn ($v) => strlen($v) < 8 ? 'At least 8 characters, please.' : null);
    $again = password('Type it again', required: true);

    if ($plain !== $again) {
        $this->error('The two passwords did not match. Nothing changed.');

        return 1;
    }

    $user->forceFill(['password' => $plain, 'remember_token' => null])->save();
    DB::table('sessions')->where('user_id', $user->id)->delete();

    $this->info("New password set for {$user->name} ({$email}). They can log in with it now.");

    return 0;
})->purpose('Set a new password for an account');

/*
 * ---------- Telegram ----------
 *
 * clinicq:send-reminders     send tomorrow's reminders now (the live site uses /cron/reminders/<secret>)
 * clinicq:telegram-webhook   tell Telegram where the live site is (run once, with --env=backup)
 * clinicq:telegram-poll      on your laptop, fetch messages sent to the bot (localhost cannot get a webhook)
 */
Artisan::command('clinicq:send-reminders', function () {
    if (! Telegram::isConfigured()) {
        $this->warn('Telegram is not set up (TELEGRAM_BOT_TOKEN and TELEGRAM_BOT_USERNAME are empty). Nothing sent.');

        return 0;
    }

    $sent = Notify::sendReminders();
    $this->info("Sent {$sent} reminder".($sent === 1 ? '' : 's').' for tomorrow.');

    return 0;
})->purpose('Send the day-before reminders for tomorrow (each only once)');

Artisan::command('clinicq:telegram-webhook {--url= : The live site address (default: APP_URL)} {--remove : Remove the webhook instead}', function () {
    if (! filled(config('services.telegram.token'))) {
        $this->error('TELEGRAM_BOT_TOKEN is empty.');

        return 1;
    }

    if ($this->option('remove')) {
        $ok = Telegram::api('deleteWebhook', ['drop_pending_updates' => true])->json('ok');
        $ok ? $this->info('Webhook removed. You can use clinicq:telegram-poll now.') : $this->error('Telegram said no.');

        return $ok ? 0 : 1;
    }

    $secret = (string) config('services.telegram.webhook_secret');
    if (strlen($secret) < 16 || ! preg_match('/^[A-Za-z0-9_-]+$/', $secret)) {
        $this->error('TELEGRAM_WEBHOOK_SECRET must be at least 16 letters, numbers, - or _.');

        return 1;
    }

    $url = rtrim($this->option('url') ?: config('app.url'), '/').'/telegram/webhook';
    if (! str_starts_with($url, 'https://')) {
        $this->error("Telegram needs an https address. Got: {$url}. Pass --url=https://clinicq-qutt.onrender.com");

        return 1;
    }

    $response = Telegram::api('setWebhook', [
        'url' => $url,
        'secret_token' => $secret,
        'allowed_updates' => ['message'],
        'drop_pending_updates' => true,
    ]);

    if (! $response->json('ok')) {
        $this->error('Telegram said: '.$response->json('description', 'unknown error'));

        return 1;
    }

    $this->info("Done. Telegram will send bot messages to {$url}");

    return 0;
})->purpose('Point the Telegram bot at the live site');

Artisan::command('clinicq:telegram-poll {--once : Check one time and stop}', function () {
    if (! filled(config('services.telegram.token'))) {
        $this->error('TELEGRAM_BOT_TOKEN is empty.');

        return 1;
    }

    $this->info('Listening for messages to the bot. Press Ctrl+C to stop.');
    $offset = 0;

    do {
        $response = Telegram::api('getUpdates', ['offset' => $offset, 'timeout' => $this->option('once') ? 0 : 25], 35);

        if (! $response->json('ok')) {
            $this->error('Telegram said: '.$response->json('description', 'unknown error'));
            $this->line('If it mentions a webhook, the bot is pointed at the live site. Use a second bot for your laptop, or run clinicq:telegram-webhook --remove.');

            return 1;
        }

        foreach ($response->json('result', []) as $update) {
            $offset = $update['update_id'] + 1;
            Telegram::handleUpdate($update);
            $this->line('Handled: '.data_get($update, 'message.text', '(not a text message)'));
        }
    } while (! $this->option('once'));

    return 0;
})->purpose('On your laptop: receive messages sent to the bot');
