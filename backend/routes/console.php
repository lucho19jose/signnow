<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('documents:send-reminders')->daily();
Schedule::command('documents:expire-old')->daily();
