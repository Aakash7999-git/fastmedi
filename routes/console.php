<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('subscriptions:check-expiries')->hourly();
Schedule::command('subscriptions:send-renewal-reminders')->dailyAt('09:00');
