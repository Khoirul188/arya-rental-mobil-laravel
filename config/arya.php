<?php

return [
    /*
    | Reset password lewat email. Bawaan: aktif hanya bila email sungguhan sudah diatur (MAIL_MAILER bukan "log"),
    | karena dengan "log" email tidak pernah sampai ke pengguna. Paksa dengan PASSWORD_RESET_ENABLED=true/false di .env.
    */
    'password_reset' => filter_var(env('PASSWORD_RESET_ENABLED', env('MAIL_MAILER', 'log') !== 'log'), FILTER_VALIDATE_BOOLEAN),
];
